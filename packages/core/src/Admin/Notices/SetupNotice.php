<?php
declare(strict_types=1);

namespace Zavyn\Core\Admin\Notices;

use Zavyn\Core\Admin\Branding;
use Zavyn\Core\Package;
use Zavyn\Core\Services\Capabilities;

/**
 * First-run notice: shown to Zavyn managers until it is dismissed or the recommended setup is applied.
 * Modules apply their part on the `zavyn/setup/apply_recommended` action.
 */
final class SetupNotice
{
    public const OPTION = 'zavyn_setup_done';
    private const ACTION = 'zavyn_setup';

    public static function register(): void
    {
        add_action('admin_notices', [self::class, 'render']);
        add_action('admin_post_' . self::ACTION, [self::class, 'handle']);
    }

    public static function render(): void
    {
        // White-labelled sites are set up by the agency: no Zavyn-branded first-run notice.
        if (!Capabilities::canManageZavyn() || Branding::whiteLabel()) {
            return;
        }

        if (isset($_GET['zavyn_setup']) && $_GET['zavyn_setup'] === 'applied') {
            echo '<div class="notice notice-success is-dismissible"><p>';
            echo esc_html__('Zavyn: recommended hardening applied.', Package::TD);
            echo '</p></div>';
            return;
        }

        if (get_option(self::OPTION)) {
            return;
        }

        $url = static fn(string $do): string => wp_nonce_url(
            admin_url('admin-post.php?action=' . self::ACTION . '&do=' . $do),
            self::ACTION
        );

        echo '<div class="notice notice-info z-setup-notice"><p>';
        echo '<strong>' . esc_html__('Welcome to Zavyn.', Package::TD) . '</strong> ';
        echo esc_html__('Apply the recommended hardening now, or review each option in the settings.', Package::TD);
        echo '</p>';
        // Modules that hook apply_recommended describe what it changes.
        foreach ((array) apply_filters('zavyn/setup/apply_description', []) as $line) {
            echo '<p>' . esc_html((string) $line) . '</p>';
        }
        echo '<p>';
        if (has_action('zavyn/setup/apply_recommended')) {
            echo '<a class="button button-primary" href="' . esc_url($url('apply')) . '">'
                . esc_html__('Apply recommended hardening', Package::TD) . '</a> ';
        }
        echo '<a class="button" href="' . esc_url(admin_url('admin.php?page=' . Package::PARENT_SLUG)) . '">'
            . esc_html__('Open settings', Package::TD) . '</a> ';
        echo '<a class="button-link" href="' . esc_url($url('dismiss')) . '">'
            . esc_html__('Dismiss', Package::TD) . '</a>';
        echo '</p></div>';
    }

    public static function handle(): void
    {
        if (!Capabilities::canManageZavyn()) {
            wp_die(esc_html__('You do not have permission to do this.', Package::TD), 403);
        }

        check_admin_referer(self::ACTION);

        $applied = isset($_GET['do']) && $_GET['do'] === 'apply';
        if ($applied) {
            do_action('zavyn/setup/apply_recommended');
        }

        update_option(self::OPTION, 1, false);

        $back = wp_get_referer() ?: admin_url('admin.php?page=' . Package::PARENT_SLUG);
        wp_safe_redirect($applied ? add_query_arg('zavyn_setup', 'applied', $back) : $back);
        exit;
    }
}
