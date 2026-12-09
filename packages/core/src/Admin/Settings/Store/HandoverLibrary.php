<?php
declare(strict_types=1);

namespace Zavyn\Core\Admin\Settings\Store;

use Zavyn\Core\Package;
use Zavyn\Core\Services\License;

/**
 * Agency: a library of named handover profiles kept on the agency's own site. Save the current branding and
 * security settings (or an exported profile file) under a name, then apply, download or delete any saved profile.
 * The library is per site. A profile moves to another site as a downloaded file: a normal handover profile file,
 * applied there with Apply handover profile (Pro). On a multisite network, the network handover lists the main site's
 * library and applies a saved profile to many sites (NetworkHandover::library()).
 * Applying goes through HandoverProfile::applyProfile(), so the client site's sanitizers, the hardening preset and
 * the handover_applied audit event (with the profile name) are the same as for a single profile file.
 * Gated by License::allows('agency').
 */
final class HandoverLibrary
{
    public const OPTION = 'zavyn_handover_library';
    public const MAX = 50;
    private const NAME_MAX = 80;
    private const SAVE = 'zavyn_library_save';
    private const APPLY = 'zavyn_library_apply';
    private const DELETE = 'zavyn_library_delete';
    private const DOWNLOAD = 'zavyn_library_download';
    private const FILE = 'zavyn_library_file';

    public static function register(): void
    {
        add_filter('zavyn/features/defaults', static fn(array $d): array => $d + [
            License::AGENCY => ['default' => true, 'requires_pro' => true],
        ]);
        foreach ([self::SAVE, self::APPLY, self::DOWNLOAD, self::DELETE] as $action) {
            add_action('admin_post_' . $action, [self::class, 'handle']);
        }
    }

    /** Sanitizes every write of the option, also from WP-CLI or another plugin (hooked on init). */
    public static function registerOption(): void
    {
        register_setting('zavyn_handover_library', self::OPTION, [
            'type'              => 'array',
            'sanitize_callback' => [self::class, 'sanitize'],
            'default'           => [],
        ]);
    }

    /** @return array<string, array{name:string, created:int, profile:array<string,mixed>}> id => entry, newest first */
    public static function all(): array
    {
        $raw = get_option(self::OPTION, []);
        return self::sanitize(is_array($raw) ? $raw : []);
    }

    /**
     * Keeps at most MAX entries with a non-empty name and a profile holding only the handover sections as arrays.
     * The values inside those sections are checked by the providers when the profile is applied.
     *
     * @return array<string, array{name:string, created:int, profile:array<string,mixed>}>
     */
    public static function sanitize(mixed $value): array
    {
        $out = [];
        foreach (is_array($value) ? $value : [] as $id => $entry) {
            $id = sanitize_key((string) $id);
            $name = is_array($entry) ? self::cleanName($entry['name'] ?? '') : '';
            if ($id === '' || $name === '' || !is_array($entry['profile'] ?? null)) {
                continue;
            }
            $options = array_intersect_key((array) ($entry['profile']['options'] ?? []), array_flip(HandoverProfile::OPTIONS));
            $out[$id] = [
                'name'    => $name,
                'created' => max(0, (int) ($entry['created'] ?? 0)),
                'profile' => [
                    'zavyn_export' => 1,
                    'profile'      => 'handover',
                    'hardening'    => ($entry['profile']['hardening'] ?? '') === 'recommended' ? 'recommended' : 'none',
                    'options'      => array_filter($options, 'is_array'),
                ],
            ];
            if (count($out) >= self::MAX) {
                break;
            }
        }
        return $out;
    }

    /**
     * Saves $profile (a handover profile) under $name, as the newest entry.
     *
     * @param array<string,mixed> $profile
     * @return string|null the new ID, or null when the name is empty or the library is full
     */
    public static function save(string $name, array $profile): ?string
    {
        $name = self::cleanName($name);
        $all = self::all();
        if ($name === '' || count($all) >= self::MAX) {
            return null;
        }
        $id = sanitize_key(substr(md5($name . microtime() . count($all)), 0, 12));
        update_option(self::OPTION, [$id => ['name' => $name, 'created' => time(), 'profile' => $profile]] + $all, false);
        return $id;
    }

    /**
     * Applies a saved profile to this site (the caller checks the licence).
     *
     * @return list<string>|null sections skipped (see HandoverProfile::applyProfile()), or null for an unknown ID
     */
    public static function apply(string $id): ?array
    {
        $entry = self::all()[$id] ?? null;
        return $entry === null ? null : HandoverProfile::applyProfile($entry['profile'], $entry['name']);
    }

    public static function delete(string $id): bool
    {
        $all = self::all();
        if (!isset($all[$id])) {
            return false;
        }
        unset($all[$id]);
        update_option(self::OPTION, $all, false);
        return true;
    }

    public static function handle(): void
    {
        $action = (string) ($_REQUEST['action'] ?? '');
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('You do not have permission to do this.', Package::TD), 403);
        }
        check_admin_referer($action);

        $id = sanitize_key((string) wp_unslash($_POST['profile_id'] ?? ''));
        if (!License::allows(License::AGENCY)) {
            $result = 'agency';
        } elseif ($action === self::SAVE) {
            // An uploaded profile file when one is sent, otherwise this site's current settings.
            $profile = !empty($_FILES[self::FILE]['tmp_name']) ? HandoverProfile::readUpload(self::FILE) : HandoverProfile::current();
            $name = (string) wp_unslash($_POST['profile_name'] ?? '');
            $result = $profile === null ? 'invalid' : (self::save($name, $profile) !== null ? 'saved' : 'not_saved');
        } elseif ($action === self::DOWNLOAD && ($entry = self::all()[$id] ?? null) !== null) {
            SettingsTransfer::download('zavyn-handover-' . sanitize_title($entry['name']), $entry['profile']); // exits
            return;
        } elseif ($action === self::DOWNLOAD) {
            $result = 'missing';
        } elseif ($action === self::APPLY) {
            $skipped = self::apply($id);
            $result = $skipped === null ? 'missing' : 'applied';
        } else {
            $result = self::delete($id) ? 'deleted' : 'missing';
        }

        $back = wp_get_referer() ?: admin_url('admin.php?page=' . Package::PARENT_SLUG);
        wp_safe_redirect(add_query_arg(HandoverProfile::resultArgs('zavyn_library', $skipped ?? [], $result), remove_query_arg(HandoverProfile::STATUS_ARGS, $back)));
        exit;
    }

    /** The library panel inside the handover section of the settings page. */
    public static function render(): void
    {
        if (!current_user_can('manage_options')) {
            return;
        }
        echo '<h3>' . esc_html__('Saved handover profiles', Package::TD) . '</h3>';
        if (!License::allows(License::AGENCY)) {
            echo '<p class="description">' . esc_html__('A library of saved handover profiles is part of the Agency licence.', Package::TD) . '</p>';
            return;
        }

        $messages = [
            'saved'     => ['success', __('Profile saved.', Package::TD)],
            'not_saved' => ['error', sprintf(/* translators: %d: maximum number of saved profiles */ __('Not saved: give the profile a name. The library holds up to %d profiles.', Package::TD), self::MAX)],
            'invalid'   => ['error', __('The file is not a handover profile.', Package::TD)],
            'applied'   => ['success', __('Saved profile applied.', Package::TD)],
            'partial'   => ['warning', sprintf(/* translators: %s: comma-separated plugin names */ __('Saved profile partly applied. These settings were skipped because their plugin is not active on this site: %s', Package::TD), HandoverProfile::skippedFromQuery())],
            'deleted'   => ['success', __('Profile deleted.', Package::TD)],
            'missing'   => ['error', __('That profile no longer exists.', Package::TD)],
            'agency'    => ['error', __('Saved handover profiles need the Agency licence.', Package::TD)],
        ];
        $status = isset($_GET['zavyn_library']) && is_string($_GET['zavyn_library']) ? $_GET['zavyn_library'] : '';
        if (isset($messages[$status])) {
            echo '<div class="notice notice-' . esc_attr($messages[$status][0]) . ' inline"><p>' . esc_html($messages[$status][1]) . '</p></div>';
        }

        $post = esc_url(admin_url('admin-post.php'));
        $all = self::all();
        if ($all === []) {
            echo '<p class="description">' . esc_html__('No saved profiles yet.', Package::TD) . '</p>';
        } else {
            echo '<table class="widefat striped z-handover-library"><thead><tr><th scope="col">' . esc_html__('Profile', Package::TD)
                . '</th><th scope="col">' . esc_html__('Saved', Package::TD) . '</th><th scope="col">' . esc_html__('Actions', Package::TD) . '</th></tr></thead><tbody>';
            foreach ($all as $id => $entry) {
                echo '<tr><td>' . esc_html($entry['name']) . '</td><td>' . esc_html(wp_date((string) get_option('date_format'), $entry['created']) ?: '') . '</td><td>';
                foreach ([self::APPLY => __('Apply', Package::TD), self::DOWNLOAD => __('Download', Package::TD), self::DELETE => __('Delete', Package::TD)] as $action => $label) {
                    echo '<form method="post" action="' . $post . '" style="display:inline">';
                    echo '<input type="hidden" name="action" value="' . esc_attr($action) . '" />';
                    echo '<input type="hidden" name="profile_id" value="' . esc_attr($id) . '" />';
                    wp_nonce_field($action);
                    /* translators: 1: Apply, Download or Delete, 2: profile name */
                    echo '<button type="submit" class="button' . ($action === self::APPLY ? ' button-primary' : '') . '" aria-label="' . esc_attr(sprintf(__('%1$s %2$s', Package::TD), $label, $entry['name'])) . '">' . esc_html($label) . '</button> ';
                    echo '</form>';
                }
                echo '</td></tr>';
            }
            echo '</tbody></table>';
        }

        echo '<form method="post" enctype="multipart/form-data" action="' . $post . '">';
        echo '<input type="hidden" name="action" value="' . esc_attr(self::SAVE) . '" />';
        wp_nonce_field(self::SAVE);
        echo '<p><label for="zavyn-library-name">' . esc_html__('Profile name', Package::TD) . '</label><br />';
        echo '<input type="text" id="zavyn-library-name" name="profile_name" maxlength="' . esc_attr((string) self::NAME_MAX) . '" required class="regular-text" /></p>';
        echo '<p><label for="zavyn-library-file">' . esc_html__('Profile file (optional; without one, this site\'s current settings are saved)', Package::TD) . '</label><br />';
        echo '<input type="file" id="zavyn-library-file" name="' . self::FILE . '" accept="application/json,.json" /></p>';
        submit_button(__('Save to library', Package::TD), 'secondary', 'submit', false);
        echo '</form>';
    }

    private static function cleanName(mixed $name): string
    {
        return mb_substr(trim(sanitize_text_field(is_string($name) ? $name : '')), 0, self::NAME_MAX);
    }
}
