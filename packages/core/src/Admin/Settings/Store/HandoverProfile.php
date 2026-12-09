<?php
declare(strict_types=1);

namespace Zavyn\Core\Admin\Settings\Store;

use Zavyn\Core\Admin\Notices\SetupNotice;
use Zavyn\Core\Package;
use Zavyn\Core\Services\License;

/**
 * Agency handover: export branding and hardening as a profile file (free), then apply it on a client site in
 * one step (Pro). Same file format and sanitizer path as SettingsTransfer, limited to OPTIONS, plus the
 * recommended hardening preset (zavyn/setup/apply_recommended) on top.
 */
final class HandoverProfile
{
    public const PRO_FEATURE = 'handover_profile';
    /** Branding (admin theme) and hardening (security). Other modules' settings are not part of a handover. */
    public const OPTIONS = ['zavyn_admin_theme', 'zavyn_security'];
    /** The plugin that owns each section, for notices about skipped sections. */
    public const PLUGINS = ['zavyn_admin_theme' => 'Zavyn Admin Theme', 'zavyn_security' => 'Zavyn Security'];
    /** Query argument with the skipped sections after an apply (comma-separated OPTIONS). */
    public const SKIPPED_ARG = 'zavyn_skipped';
    /** Result arguments of both panels (file apply and library), dropped from the referer so an old result never shows. */
    public const STATUS_ARGS = ['zavyn_handover', 'zavyn_library', self::SKIPPED_ARG];
    private const EXPORT = 'zavyn_handover_export';
    private const APPLY = 'zavyn_handover_apply';

    public static function register(): void
    {
        add_filter('zavyn/features/defaults', static fn(array $d): array => $d + [
            self::PRO_FEATURE => ['default' => true, 'requires_pro' => true],
        ]);
        add_action('admin_post_' . self::EXPORT, [self::class, 'export']);
        add_action('admin_post_' . self::APPLY, [self::class, 'apply']);
    }

    public static function export(): void
    {
        self::guard(self::EXPORT);
        SettingsTransfer::download('zavyn-handover', self::current());
    }

    /** This site's branding and security settings as a handover profile. @return array<string,mixed> */
    public static function current(): array
    {
        return [
            'zavyn_export' => 1,
            'profile'      => 'handover',
            'hardening'    => 'recommended',
            'options'      => SettingsTransfer::exportOptions(self::OPTIONS),
        ];
    }

    public static function apply(): void
    {
        self::guard(self::APPLY);

        $args = ['zavyn_handover' => 'ok'];

        if (!License::allows(self::PRO_FEATURE)) {
            $args['zavyn_handover'] = 'pro';
        } elseif (($data = self::readUpload()) === null) {
            $args['zavyn_handover'] = 'invalid';
        } else {
            $args = self::resultArgs('zavyn_handover', self::applyProfile($data), 'ok');
        }

        $back = wp_get_referer() ?: admin_url('admin.php?page=' . Package::PARENT_SLUG);
        wp_safe_redirect(add_query_arg($args, remove_query_arg(self::STATUS_ARGS, $back)));
        exit;
    }

    /**
     * Redirect arguments after an apply: $key => $full, or $key => 'partial' plus the skipped sections.
     *
     * @param list<string> $skipped
     * @return array<string,string>
     */
    public static function resultArgs(string $key, array $skipped, string $full): array
    {
        return $skipped === [] ? [$key => $full] : [$key => 'partial', self::SKIPPED_ARG => implode(',', $skipped)];
    }

    /** The plugin names of the skipped sections in this request's SKIPPED_ARG, comma-separated; unknown values are dropped. */
    public static function skippedFromQuery(): string
    {
        $raw = isset($_GET[self::SKIPPED_ARG]) && is_string($_GET[self::SKIPPED_ARG]) ? $_GET[self::SKIPPED_ARG] : '';
        return self::pluginNames(explode(',', $raw));
    }

    /** @param list<string> $sections @return string plugin names of the known sections, comma-separated */
    public static function pluginNames(array $sections): string
    {
        return implode(', ', array_values(array_intersect_key(self::PLUGINS, array_flip($sections))));
    }

    /**
     * The notice for an apply result: [type, text], or null for an unknown status.
     *
     * @return array{0:string, 1:string}|null
     */
    public static function message(string $status, string $skippedPlugins = ''): ?array
    {
        return [
            'ok'      => ['success', __('Handover profile applied.', Package::TD)],
            'partial' => ['warning', sprintf(
                /* translators: %s: comma-separated plugin names */
                __('Handover profile partly applied. These settings were skipped because their plugin is not active on this site: %s', Package::TD),
                $skippedPlugins
            )],
            'invalid' => ['error', __('The file is not a handover profile.', Package::TD)],
            'pro'     => ['error', __('Applying a handover profile requires Zavyn Pro.', Package::TD)],
        ][$status] ?? null;
    }

    public static function render(): void
    {
        if (!current_user_can('manage_options')) {
            return;
        }

        $status = isset($_GET['zavyn_handover']) && is_string($_GET['zavyn_handover']) ? $_GET['zavyn_handover'] : '';
        $message = self::message($status, self::skippedFromQuery());

        echo '<section class="z-panel z-handover">';
        echo '<h2>' . esc_html__('Handover profile', Package::TD) . '</h2>';
        if ($message !== null) {
            echo '<div class="notice notice-' . esc_attr($message[0]) . ' inline"><p>' . esc_html($message[1]) . '</p></div>';
        }
        echo '<p class="description">' . esc_html__('Set up client sites in one step. The profile holds this site\'s admin branding and security settings. Applying it saves them and turns on the recommended hardening. Images, SVG upload users, the licence key and the audit log are not included.', Package::TD) . '</p>';
        echo '<p><a class="button" href="' . esc_url(wp_nonce_url(admin_url('admin-post.php?action=' . self::EXPORT), self::EXPORT)) . '">'
            . esc_html__('Export handover profile', Package::TD) . '</a></p>';

        if (!License::allows(self::PRO_FEATURE)) {
            echo '<p class="description">' . esc_html__('Applying a handover profile is a Zavyn Pro feature.', Package::TD) . '</p>';
        } else {
            // Applying runs the recommended hardening: say what it changes, as the first-run notice does.
            foreach ((array) apply_filters('zavyn/setup/apply_description', []) as $line) {
                echo '<p class="description">' . esc_html((string) $line) . '</p>';
            }
            echo '<form method="post" enctype="multipart/form-data" action="' . esc_url(admin_url('admin-post.php')) . '">';
            echo '<input type="hidden" name="action" value="' . esc_attr(self::APPLY) . '" />';
            wp_nonce_field(self::APPLY);
            echo '<label for="zavyn-handover-file">' . esc_html__('Handover profile file', Package::TD) . '</label> ';
            echo '<input type="file" id="zavyn-handover-file" name="zavyn_handover" accept="application/json,.json" required /> ';
            submit_button(__('Apply handover profile', Package::TD), 'primary', 'submit', false);
            echo '</form>';
        }
        HandoverLibrary::render();
        echo '</section>';
    }

    /** The uploaded handover profile, or null when the file is missing or not a handover profile. @return array<string,mixed>|null */
    public static function readUpload(string $field = 'zavyn_handover'): ?array
    {
        $data = SettingsTransfer::readUpload($field);
        return $data !== null && ($data['profile'] ?? '') === 'handover' ? $data : null;
    }

    /**
     * Applies a profile to the current site (on multisite: the site switched to). Each value goes through this
     * site's provider sanitizers; the caller checks the licence.
     *
     * @param array<string,mixed> $data a profile from readUpload()
     * @param string $name the saved profile's name (HandoverLibrary), for the audit event; '' for a file
     * @return list<string> sections (options) of the profile not applied: their plugin does not run in this request.
     *         The hardening counts as the zavyn_security section: with no Security running, it is skipped too.
     */
    public static function applyProfile(array $data, string $name = ''): array
    {
        $written = SettingsTransfer::importOptions((array) ($data['options'] ?? []), self::OPTIONS);
        $skipped = array_values(array_diff(self::sections($data), $written));
        $hardening = ($data['hardening'] ?? '') === 'recommended';
        if ($hardening && has_action('zavyn/setup/apply_recommended')) {
            do_action('zavyn/setup/apply_recommended');
        } elseif ($hardening && !in_array('zavyn_security', $skipped, true)) {
            $skipped[] = 'zavyn_security'; // only Security hardens
        }
        if ($skipped === []) {
            update_option(SetupNotice::OPTION, 1, false); // fully set up; no first-run notice for the client
        }
        /** Security logs this to the audit log. */
        do_action('zavyn/handover/applied', $written, $hardening, $skipped, $name);
        return $skipped;
    }

    /** The sections a profile carries: the OPTIONS it has values for. @param array<string,mixed> $data @return list<string> */
    public static function sections(array $data): array
    {
        $options = (array) ($data['options'] ?? []);
        return array_values(array_filter(self::OPTIONS, static fn(string $name): bool => is_array($options[$name] ?? null)));
    }

    private static function guard(string $action): void
    {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('You do not have permission to do this.', Package::TD), 403);
        }
        check_admin_referer($action);
    }
}
