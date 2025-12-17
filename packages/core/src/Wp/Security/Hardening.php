<?php
declare(strict_types=1);

namespace Zavyn\Core\Wp\Security;

use Zavyn\Core\Admin\Settings\SecuritySettings;

final class Hardening
{
    public static function register(): void
    {
        add_filter('xmlrpc_enabled', [self::class, 'xmlrpcEnabled']);
    }

    public static function xmlrpcEnabled(bool $enabled): bool
    {
        if (!SecuritySettings::enabled('disable_xmlrpc')) {
            return $enabled;
        }
        return false;
    }
}
