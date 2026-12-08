<?php
declare(strict_types=1);

namespace Zavyn\Core\Admin\Notices;

use Zavyn\Core\Admin\Branding;
use Zavyn\Core\Package;
use Zavyn\Core\Services\Capabilities;

final class IntegrityNotices
{
    public static function register(): void
    {
        add_action('admin_notices', [self::class, 'render']);
    }

    public static function render(): void
    {
        if (!Capabilities::canManageZavyn()) {
            return;
        }

        // WP outdated
        $updates = get_core_updates();
        $hasUpdate = is_array($updates) && isset($updates[0]) && !empty($updates[0]->response) && $updates[0]->response === 'upgrade';

        if ($hasUpdate) {
            echo '<div class="notice notice-warning"><p>';
            echo '<strong>' . (Branding::whiteLabel() ? esc_html(Branding::name() . ':') : esc_html__('Zavyn Core:', Package::TD)) . '</strong> ';
            echo esc_html__('WordPress core update is available.', Package::TD);
            echo '</p></div>';
        }

        // Debug on in production
        $env = defined('WP_ENV') ? (string) WP_ENV : '';
        $dbg = defined('WP_DEBUG') && WP_DEBUG;

        if ($env === 'production' && $dbg) {
            echo '<div class="notice notice-error"><p>';
            echo '<strong>' . (Branding::whiteLabel() ? esc_html(Branding::name() . ':') : esc_html__('Zavyn Core:', Package::TD)) . '</strong> ';
            echo esc_html__('WP_DEBUG is enabled in production.', Package::TD);
            echo '</p></div>';
        }
    }
}
