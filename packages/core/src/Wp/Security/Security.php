<?php
declare(strict_types=1);

namespace Zavyn\Core\Wp\Security;

use Zavyn\Core\Services\Features;

final class Security
{
    public static function boot(): void
    {
        do_action('zavyn/security/init');

        if (Features::enabled('login_throttle')) {
            LoginThrottle::register();
        }

        if (Features::enabled('user_enumeration')) {
            UserEnumeration::register();
        }

        if (Features::enabled('headers')) {
            Headers::register();
        }

        if (Features::enabled('csp_report')) {
            CspReport::register();
        }
    }
}
