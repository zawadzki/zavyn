<?php
declare(strict_types=1);

namespace Zavyn\Security\Wp;

use Zavyn\Core\Support\Hooks;
use Zavyn\Core\Services\Features;
use Zavyn\Security\Package;

final class Hardening
{
    public static function register(Hooks $hooks): void
    {
        $hooks->filter(
            Package::ID,
            'xmlrpc_enabled',
            [self::class, 'xmlrpcEnabled'],
            10,
            1
        );
    }

    public static function xmlrpcEnabled(bool $enabled): bool
    {
        return Features::enabled('disable_xmlrpc')
            ? false
            : $enabled;
    }
}
