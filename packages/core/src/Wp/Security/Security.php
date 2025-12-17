<?php
declare(strict_types=1);

namespace Zavyn\Core\Wp\Security;

use Zavyn\Core\Admin\Settings\SecuritySettings;

final class Security
{
    public static function boot(): void
    {
        do_action('zavyn/security/init');

        if (SecuritySettings::enabled('login_throttle')) {
            LoginThrottle::register();
        }

        if (SecuritySettings::enabled('user_enumeration')) {
            UserEnumeration::register();
        }

        if (SecuritySettings::enabled('headers')) {
            Headers::register();
        }

        if (SecuritySettings::enabled('csp_report')) {
            CspReport::register();
        }
    }
}
