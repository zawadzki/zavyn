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
        SettingsTransfer::download('zavyn-handover', [
            'zavyn_export' => 1,
            'profile'      => 'handover',
            'hardening'    => 'recommended',
            'options'      => SettingsTransfer::exportOptions(self::OPTIONS),
        ]);
    }

    public static function apply(): void
    {
        self::guard(self::APPLY);

        $result = 'ok';

        if (!License::allows(self::PRO_FEATURE)) {
            $result = 'pro';
        } elseif (($data = SettingsTransfer::readUpload('zavyn_handover')) === null || ($data['profile'] ?? '') !== 'handover') {
            $result = 'invalid';
        } else {
            $written = SettingsTransfer::importOptions($data['options'], self::OPTIONS);
            $hardening = ($data['hardening'] ?? '') === 'recommended';
            if ($hardening) {
                do_action('zavyn/setup/apply_recommended');
            }
            update_option(SetupNotice::OPTION, 1, false); // the site is set up; no first-run notice for the client
            /** Security logs this to the audit log. */
            do_action('zavyn/handover/applied', $written, $hardening);
        }

        $back = wp_get_referer() ?: admin_url('admin.php?page=' . Package::PARENT_SLUG);
        wp_safe_redirect(add_query_arg('zavyn_handover', $result, $back));
        exit;
    }

    public static function render(): void
    {
        if (!current_user_can('manage_options')) {
            return;
        }

        $messages = [
            'ok'      => ['success', __('Handover profile applied.', Package::TD)],
            'invalid' => ['error', __('The file is not a Zavyn handover profile.', Package::TD)],
            'pro'     => ['error', __('Applying a handover profile requires Zavyn Pro.', Package::TD)],
        ];
        $status = isset($_GET['zavyn_handover']) && is_string($_GET['zavyn_handover']) ? $_GET['zavyn_handover'] : '';

        echo '<section class="z-panel z-handover">';
        echo '<h2>' . esc_html__('Handover profile', Package::TD) . '</h2>';
        if (isset($messages[$status])) {
            echo '<div class="notice notice-' . esc_attr($messages[$status][0]) . ' inline"><p>' . esc_html($messages[$status][1]) . '</p></div>';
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
            echo '<input type="file" name="zavyn_handover" accept="application/json,.json" required /> ';
            submit_button(__('Apply handover profile', Package::TD), 'primary', 'submit', false);
            echo '</form>';
        }
        echo '</section>';
    }

    private static function guard(string $action): void
    {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('You do not have permission to do this.', Package::TD), 403);
        }
        check_admin_referer($action);
    }
}
