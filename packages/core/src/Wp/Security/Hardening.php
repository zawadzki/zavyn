<?php
namespace Zavyn\Core\Wp\Security;

final class Hardening {
    public static function register(): void
    {
        // XML-RPC
        add_filter('xmlrpc_enabled', [self::class, 'xmlrpcEnabled']);
    }

    public static function xmlrpcEnabled(bool $enabled): bool
    {
        if (!Settings::enabled('disable_xmlrpc', true)) {
            return $enabled;
        }
        return false;
    }
}
