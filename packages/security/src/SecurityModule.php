<?php
declare(strict_types=1);

namespace Zavyn\Security;

use Zavyn\Core\Admin\Settings\SettingSpec;
use Zavyn\Core\Admin\Settings\SettingsRegistry;
use Zavyn\Core\Contracts\ZavynModule;
use Zavyn\Core\Kernel;
use Zavyn\Core\Services\Features;
use Zavyn\Core\Support\Hooks;
use Zavyn\Security\Admin\Ajax\UserSearch;
use Zavyn\Security\Install\Defaults;
use Zavyn\Security\Settings\SecuritySettings;
use Zavyn\Security\Settings\SecuritySettingsFields;
use Zavyn\Security\Wp\Security;

final class SecurityModule implements ZavynModule
{
    public static function register(): void
    {
        $kernel = Kernel::instance();
        $hooks  = new Hooks($kernel);

        $hooks->filter(Package::ID, 'zavyn/features/defaults', [self::class, 'registerFeatureDefaults'], 10, 1);

        if (!Features::enabled('security_enabled', true)) {
            return;
        }

        SettingsRegistry::register(new SettingSpec(
            key: 'security',
            option: Package::OPTION,
            group: Package::GROUP_SLUG,
            page: Package::PAGE_SLUG,
            section: Package::SECTION_ID,
            capability: 'manage_options',
            defaults: Package::DEFAULTS,
            sanitize: [SecuritySettingsFields::class, 'sanitize'],
            autoload: false,
            type: 'array',
        ));

        Setup::register($hooks);

        Defaults::register();
        SecuritySettings::register($hooks);

        Security::register($hooks);
        UserSearch::register($hooks);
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
