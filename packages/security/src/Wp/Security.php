<?php
declare(strict_types=1);

namespace Zavyn\Security\Wp;

use Zavyn\Core\Support\Hooks;
use Zavyn\Security\Admin\Settings\SecurityOptions;

final class Security
{
    public static function register(Hooks $hooks): void
    {
        do_action('zavyn/security/init');

        Gutenberg::register($hooks);

        if (
            SecurityOptions::enabled('xmlrpc_harden') ||
            SecurityOptions::enabled('xmlrpc_block_pingbacks') ||
            SecurityOptions::enabled('xmlrpc_limited_mode')
        ) {
            XmlRpcProtection::register($hooks);
        }

        if (SecurityOptions::enabled('disable_email_login')) {
            AuthPolicy::register($hooks);
        }

        if (SecurityOptions::enabled('login_throttle')) {
            LoginThrottle::register($hooks);
        }

        if (SecurityOptions::enabled('user_enumeration')) {
            UserEnumeration::register($hooks);
        }

        if (SecurityOptions::enabled('headers')) {
            Headers::register($hooks);
        }

        if (SecurityOptions::enabled('csp_report')) {
            CspReport::register($hooks);
        }

        if (!SecurityOptions::enabled('svg_uploads')) {
            return;
        }
        UploadMimes::register($hooks);
        SvgUploads::register($hooks);
    }
}
