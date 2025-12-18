<?php
declare(strict_types=1);

namespace Zavyn\Security\Wp;

use Zavyn\Security\Support\SecurityOptions;

final class Security
{
    public static function register(): void
    {
        do_action('zavyn/security/init');

        Gutenberg::register();

        if (SecurityOptions::enabled('disable_xmlrpc')) {
            Hardening::register();
        }

        if (SecurityOptions::enabled('disable_email_login')) {
            AuthPolicy::register();
        }

        if (SecurityOptions::enabled('login_throttle')) {
            LoginThrottle::register();
        }

        if (SecurityOptions::enabled('user_enumeration')) {
            UserEnumeration::register();
        }

        if (SecurityOptions::enabled('headers')) {
            Headers::register();
        }

        if (SecurityOptions::enabled('csp_report')) {
            CspReport::register();
        }

        if (SecurityOptions::enabled('svg_uploads')) {
            UploadMimes::register();
            SvgUploads::register();
        }
    }
}
