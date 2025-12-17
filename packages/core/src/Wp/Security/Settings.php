<?php
declare(strict_types=1);

namespace Zavyn\Core\Wp\Security;

final class Settings
{
    private const OPTION = 'zavyn_security';

    public static function get(string $key, mixed $default = null): mixed
    {
        $opt = get_option(self::OPTION, []);
        $opt = is_array($opt) ? $opt : [];
        return array_key_exists($key, $opt) ? $opt[$key] : $default;
    }

    public static function enabled(string $key, bool $default = true): bool
    {
        return (bool) self::get($key, $default ? 1 : 0);
    }
}
