<?php
declare(strict_types=1);

namespace Zavyn\Security;

use Zavyn\Security\Audit\AuditAdminActions;
use Zavyn\Security\Audit\AuditHooks;
use Zavyn\Security\Audit\AuditLog;
use Zavyn\Security\Package as SecurityPackage;
use Zavyn\Core\Admin\Settings\Kernel\ProvidersRegistry;
use Zavyn\Core\Contracts\ZavynModule;
use Zavyn\Core\Kernel;
use Zavyn\Core\Services\Features;
use Zavyn\Core\Support\Hooks;
use Zavyn\Security\Admin\AuditPage;
use Zavyn\Security\Admin\SiteCare;
use Zavyn\Security\Admin\Ajax\UserSearch;
use Zavyn\Security\Admin\Settings\SecurityOptions;
use Zavyn\Security\Admin\Settings\SecurityProvider;
use Zavyn\Security\Install\Defaults;
use Zavyn\Security\Wp\Security;

final class SecurityModule implements ZavynModule
{
    public static function register(): void
    {
        $kernel = Kernel::instance();
        $hooks  = new Hooks($kernel);

        $hooks->filter(SecurityPackage::ID, 'zavyn/features/defaults', [self::class, 'registerFeatureDefaults'], 10, 1);

        add_action('zavyn/settings/register_providers', static function (ProvidersRegistry $r): void {
            $r->addProvider(SecurityProvider::class);
        }, 10);

        if (!Features::enabled('security_enabled', true)) {
            return;
        }

        Setup::register($hooks);

        $hooks->action(SecurityPackage::ID, 'zavyn/setup/apply_recommended', [SecurityOptions::class, 'applyRecommended'], 10, 0);
        $hooks->filter(SecurityPackage::ID, 'zavyn/setup/apply_description', static fn(array $lines): array => [
            ...$lines,
            __('Apply turns on XML-RPC hardening and pingback blocking, login throttling, user enumeration protection, security headers, CSP reports and the audit log. It also disables login with an email address, so users must log in with their username. Options that are already on stay on; SVG uploads are not changed.', SecurityPackage::TD),
        ], 10, 1);

        Defaults::register();

        Security::register($hooks);
        UserSearch::register($hooks);

        AuditHooks::register();
        // Read-only rows for the site-care widget and the report email, which WP-Cron sends outside wp-admin.
        $hooks->filter(SecurityPackage::ID, 'zavyn/site_care/hardening', [SiteCare::class, 'hardening'], 10, 1);
        $hooks->filter(SecurityPackage::ID, 'zavyn/site_care/events', [SiteCare::class, 'events'], 10, 1);

        if (is_admin()) {
            AuditPage::register(); // read-only audit log on every environment
            add_action('plugins_loaded', static function (): void {
                AuditAdminActions::register();
            });
        }
    }

    public static function boot(): void {}

    /** @param array<string,mixed> $defaults @return array<string,mixed> */
    public static function registerFeatureDefaults(array $defaults): array
    {
        return $defaults + [
                'security_enabled'    => true,
                'svg_uploads'         => false,
                'disable_email_login' => true,
                'login_throttle'      => true,
                'headers'             => true,
                'csp_report'          => false,
                'user_enumeration'    => true,
                AuditLog::PRO_FEATURE => ['default' => true, 'requires_pro' => true],
            ];
    }
}
