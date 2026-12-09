<?php
declare(strict_types=1);

namespace Zavyn\Core\Admin\Settings\Store;

use Zavyn\Core\Package;
use Zavyn\Core\Services\Features;
use Zavyn\Core\Services\License;
use Zavyn\Core\Services\Updates;

/**
 * Multisite: the network admin applies one handover profile to chosen sites (or all) from Network Admin →
 * Settings → Handover profile. Each site is switched to in turn, so its own licence is checked (the licence is
 * stored per site), its own provider sanitizers clean the values, and its own audit log gets the event.
 * Single sites never see this. The Zavyn plugins must be network-activated, so their hooks run here.
 * Agency: the profile can also come from the main site's saved profile library (HandoverLibrary), when the main
 * site's own licence allows Agency. Each site's audit event then names the profile.
 */
final class NetworkHandover
{
    public const SLUG = 'zavyn-network-handover';
    private const ACTION = 'zavyn_network_handover';
    private const LIBRARY_FIELD = 'library_profile';
    private const MAX_SITES = 10000;
    private const RESULT = 'zavyn_network_handover_'; // + user ID: site transient with the last result
    /** Live sites only: archived, spam and deleted sites are neither listed nor changed by "All sites". */
    private const LIVE = ['archived' => 0, 'spam' => 0, 'deleted' => 0];

    public static function register(): void
    {
        if (!is_multisite()) {
            return;
        }
        add_action('network_admin_menu', [self::class, 'addPage']);
        add_action('network_admin_edit_' . self::ACTION, [self::class, 'handle']);
    }

    public static function addPage(): void
    {
        add_submenu_page('settings.php', __('Handover profile', Package::TD), __('Handover profile', Package::TD), 'manage_network_options', self::SLUG, [self::class, 'render']);
    }

    /**
     * Zavyn plugins loaded in this request without being network-activated. The network admin also loads the
     * main site's own plugins, so a profile applied from here would reach sites where Zavyn does not run:
     * settings saved but no hardening. The screen refuses until this list is empty. Must-use copies always run.
     *
     * @return list<string> plugin names
     */
    public static function notNetworkActive(): array
    {
        $names = [];
        foreach (Updates::plugins() as $file => $data) {
            if (is_plugin_active($file) && !is_plugin_active_for_network($file)) {
                $names[] = (string) $data['Name'];
            }
        }
        return $names;
    }

    /**
     * Applies $data to each site in $siteIds that is Pro on its own licence.
     *
     * @param array<string,mixed> $data a profile from HandoverProfile::readUpload()
     * @param list<int> $siteIds
     * @param string $name the saved profile's name (main site library), for each site's audit event; '' for a file
     * @return array{applied:list<int>, partial:array<int,list<string>>, skipped:list<int>} applied: every section of the
     *         profile; partial: site ID => sections not applied (their plugin is not network-activated, so it does not
     *         run here); skipped: no Pro licence on that site
     */
    public static function applyToSites(array $data, array $siteIds, string $name = ''): array
    {
        $out = ['applied' => [], 'partial' => [], 'skipped' => []];
        foreach ($siteIds as $id) {
            switch_to_blog($id);
            Features::resetCache(); // flags are per site
            try {
                if (License::allows(HandoverProfile::PRO_FEATURE)) {
                    $missing = HandoverProfile::applyProfile($data, $name);
                    if ($missing === []) {
                        $out['applied'][] = $id;
                    } else {
                        $out['partial'][$id] = $missing;
                    }
                } else {
                    $out['skipped'][] = $id;
                }
            } finally {
                restore_current_blog();
                Features::resetCache();
            }
        }
        return $out;
    }

    /**
     * The main site's saved profile library, or [] when the main site's own licence does not allow Agency.
     *
     * @return array<string, array{name:string, created:int, profile:array<string,mixed>}>
     */
    public static function library(): array
    {
        switch_to_blog(get_main_site_id());
        Features::resetCache();
        try {
            return License::allows(License::AGENCY) ? HandoverLibrary::all() : [];
        } finally {
            restore_current_blog();
            Features::resetCache();
        }
    }

    public static function handle(): void
    {
        if (!current_user_can('manage_network_options')) {
            wp_die(esc_html__('You do not have permission to do this.', Package::TD), 403);
        }
        check_admin_referer(self::ACTION);

        $all = self::siteIds();
        $chosen = !empty($_POST['all_sites'])
            ? $all
            : array_values(array_intersect($all, array_map('intval', (array) ($_POST['sites'] ?? []))));

        // A saved profile from the main site's library when one is chosen, otherwise the uploaded file.
        $saved = sanitize_key((string) wp_unslash($_POST[self::LIBRARY_FIELD] ?? ''));
        $entry = $saved !== '' ? (self::library()[$saved] ?? null) : null;
        $data = $saved !== '' ? $entry['profile'] ?? null : HandoverProfile::readUpload();

        $args = ['zavyn_network_handover' => $saved !== '' ? 'missing' : 'invalid'];
        if (self::notNetworkActive() !== []) {
            $args['zavyn_network_handover'] = 'network';
        } elseif ($data !== null) {
            if ($chosen === []) {
                $args['zavyn_network_handover'] = 'none';
            } else {
                // The result goes to a short-lived transient: thousands of skipped IDs would not fit in a URL.
                set_site_transient(self::RESULT . get_current_user_id(), self::applyToSites($data, $chosen, $entry['name'] ?? ''), 600);
                $args['zavyn_network_handover'] = 'done';
            }
        }

        wp_safe_redirect(add_query_arg($args, network_admin_url('settings.php?page=' . self::SLUG)));
        exit;
    }

    public static function render(): void
    {
        if (!current_user_can('manage_network_options')) {
            return;
        }

        echo '<div class="wrap"><h1>' . esc_html__('Handover profile', Package::TD) . '</h1>';
        self::notice();

        $notNetwork = self::notNetworkActive();
        if ($notNetwork !== []) {
            echo '<div class="notice notice-error"><p>' . esc_html(sprintf(
                /* translators: %s: comma-separated plugin names */
                __('Network-activate these plugins first: %s. They are active only on the main site, so the client sites would get the settings without the plugins that use them.', Package::TD),
                implode(', ', $notNetwork)
            )) . '</p></div></div>';
            return;
        }

        $export = wp_nonce_url(get_admin_url(get_main_site_id(), 'admin-post.php?action=zavyn_handover_export'), 'zavyn_handover_export');
        echo '<p>' . esc_html__('Apply one handover profile (admin branding and security settings, plus the recommended hardening) to several sites at once. Each site needs its own active Pro licence; sites without one are skipped. Values are checked by each site\'s own settings rules, and each site records the handover in its audit log.', Package::TD) . '</p>';
        echo '<p><a class="button" href="' . esc_url($export) . '">' . esc_html__('Export the main site\'s handover profile', Package::TD) . '</a></p>';

        echo '<form method="post" enctype="multipart/form-data" action="' . esc_url(network_admin_url('edit.php?action=' . self::ACTION)) . '">';
        wp_nonce_field(self::ACTION);
        $library = self::library();
        if ($library !== []) {
            echo '<p><label for="zavyn-network-handover-saved">' . esc_html__('Saved profile (main site library)', Package::TD) . '</label><br />';
            echo '<select id="zavyn-network-handover-saved" name="' . self::LIBRARY_FIELD . '">';
            echo '<option value="">' . esc_html__('None: use the profile file below', Package::TD) . '</option>';
            foreach ($library as $id => $entry) {
                echo '<option value="' . esc_attr($id) . '">' . esc_html($entry['name']) . '</option>';
            }
            echo '</select></p>';
        }
        // With a library the file is optional: a saved profile can be chosen instead.
        echo '<p><label for="zavyn-network-handover-file">' . esc_html__('Handover profile file', Package::TD) . '</label><br />';
        echo '<input type="file" id="zavyn-network-handover-file" name="zavyn_handover" accept="application/json,.json"' . ($library === [] ? ' required' : '') . ' /></p>';
        echo '<fieldset><legend>' . esc_html__('Sites', Package::TD) . '</legend>';
        echo '<p><label><input type="checkbox" name="all_sites" value="1" /> ' . esc_html__('All sites', Package::TD) . '</label></p>';
        foreach (get_sites(['number' => self::MAX_SITES] + self::LIVE) as $site) {
            $label = self::siteLabel($site);
            echo '<p><label><input type="checkbox" name="sites[]" value="' . esc_attr((string) $site->blog_id) . '" /> ' . esc_html($label) . '</label></p>';
        }
        echo '</fieldset>';
        submit_button(__('Apply to the selected sites', Package::TD), 'primary', 'submit', false);
        echo '</form></div>';
    }

    private static function notice(): void
    {
        $status = isset($_GET['zavyn_network_handover']) && is_string($_GET['zavyn_network_handover']) ? $_GET['zavyn_network_handover'] : '';
        if ($status === 'invalid') {
            echo '<div class="notice notice-error"><p>' . esc_html__('The file is not a handover profile.', Package::TD) . '</p></div>';
        } elseif ($status === 'missing') {
            echo '<div class="notice notice-error"><p>' . esc_html__('Nothing was applied: that saved profile no longer exists, or the main site has no Agency licence.', Package::TD) . '</p></div>';
        } elseif ($status === 'none') {
            echo '<div class="notice notice-error"><p>' . esc_html__('Choose at least one site.', Package::TD) . '</p></div>';
        } elseif ($status === 'network') {
            echo '<div class="notice notice-error"><p>' . esc_html__('Nothing was applied: the Zavyn plugins are not network-activated.', Package::TD) . '</p></div>';
        } elseif ($status === 'done') {
            $result = get_site_transient(self::RESULT . get_current_user_id());
            if (!is_array($result)) {
                return;
            }
            delete_site_transient(self::RESULT . get_current_user_id());
            $applied = count((array) ($result['applied'] ?? []));
            /* translators: %d: number of sites */
            echo '<div class="notice notice-success"><p>' . esc_html(sprintf(_n('Handover profile applied to %d site.', 'Handover profile applied to %d sites.', $applied, Package::TD), $applied)) . '</p></div>';
            $partial = array_filter((array) ($result['partial'] ?? []), 'is_array');
            if ($partial !== []) {
                $rows = [];
                foreach ($partial as $id => $sections) {
                    $rows[] = self::siteLabel(get_site((int) $id)) . ' (' . HandoverProfile::pluginNames($sections) . ')';
                }
                echo '<div class="notice notice-warning"><p>' . esc_html(sprintf(
                    /* translators: %s: comma-separated list of sites, each with the plugins whose settings were skipped */
                    __('Partly applied, these settings were skipped because their plugin is not network-activated: %s', Package::TD),
                    implode('; ', $rows)
                )) . '</p></div>';
            }
            $skipped = array_map('intval', (array) ($result['skipped'] ?? []));
            if ($skipped !== []) {
                $names = array_map(static fn(int $id): string => self::siteLabel(get_site($id)), $skipped);
                echo '<div class="notice notice-warning"><p>' . esc_html(sprintf(
                    /* translators: %s: comma-separated list of sites */
                    __('Skipped, no active Pro licence on the site: %s', Package::TD),
                    implode(', ', $names)
                )) . '</p></div>';
            }
        }
    }

    /** @return list<int> */
    /** "Client A (example.com/client-a/)": the site title first, the address to tell same-named sites apart. */
    private static function siteLabel(?\WP_Site $site): string
    {
        if ($site === null) {
            return '';
        }
        $address = $site->domain . $site->path;
        $name = trim((string) $site->blogname);
        return $name === '' ? $address : $name . ' (' . $address . ')';
    }

    private static function siteIds(): array
    {
        return array_map('intval', get_sites(['number' => self::MAX_SITES, 'fields' => 'ids'] + self::LIVE));
    }
}
