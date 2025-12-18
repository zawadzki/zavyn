<?php
declare(strict_types=1);

namespace Zavyn\Core\Wp\Security;

use Zavyn\Core\Services\Features;

final class Hardening
{
    public static function register(): void
    {
        add_filter('xmlrpc_enabled', [self::class, 'xmlrpcEnabled']);
    }

    public static function xmlrpcEnabled(bool $enabled): bool
    {
        if (!Features::enabled('disable_xmlrpc')) {
            return $enabled;
        }
        return false;
    }
}
