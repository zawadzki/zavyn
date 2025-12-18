<?php
declare(strict_types=1);

namespace Zavyn\Security;

use Zavyn\Core\Contracts\ZavynModule;
use Zavyn\Core\Services\Features;
use Zavyn\Security\Settings\SecuritySettings;
use Zavyn\Security\Admin\Ajax\UserSearch;
use Zavyn\Security\Wp\Security;
use Zavyn\Security\Install\Defaults;

final class SecurityModule implements ZavynModule
{
    public static function register(): void
    {
        // Expose feature defaults to Core
        add_filter('zavyn/features/defaults', [self::class, 'registerFeatureDefaults'], 10, 1);

        if (!Features::enabled('security_enabled', true)) {
            return;
        }

        Setup::register();
        Defaults::register();
        SecuritySettings::register();
        Security::register();
        UserSearch::register();
    }

    public static function boot(): void
    {
        // reserved
    }

    /** @param array<string,mixed> $defaults @return array<string,mixed> */
    public static function registerFeatureDefaults(array $defaults): array
    {
        $mine = [
            'security_enabled'    => true,
            'svg_uploads'         => false,
            'disable_xmlrpc'      => true,
            'disable_email_login' => false,
            'login_throttle'      => true,
            'headers'             => true,
            'csp_report'          => false,
            'user_enumeration'    => true,
        ];

        return $defaults + $mine;
    }
}
