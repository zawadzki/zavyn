<?php
declare(strict_types=1);

namespace Zavyn\Security\Audit;

use JetBrains\PhpStorm\NoReturn;
use Zavyn\Security\Package as SecurityPackage;

final class AuditAdminActions
{
    public static function register(): void
    {
        add_action('admin_post_zavyn_security_audit_clear', [self::class, 'clear']);
    }

    #[NoReturn]
    public static function clear(): void
    {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('You do not have permission to do this.', 'zavyn-security'));
        }

        check_admin_referer('zavyn_security_audit_clear');

        $opt = get_option(SecurityPackage::OPTION, SecurityPackage::DEFAULTS);
        $opt = is_array($opt) ? $opt : (array) SecurityPackage::DEFAULTS;

        $now = time();

        AuditLog::suspend(true);

        $opt['audit_events']   = [];
        $opt['audit_clear_at'] = $now;

        update_option(SecurityPackage::OPTION, $opt, false);

        AuditLog::suspend(false);

        $back = wp_get_referer();
        if (!$back) {
            $back = admin_url('tools.php?page=zavyn-debug');
        }

        wp_safe_redirect(add_query_arg('zavyn_audit_cleared', '1', $back));
        exit;
    }
}
