<?php
declare(strict_types=1);

namespace Zavyn\Core;

final class Environment
{
    public static function current(): string
    {
        // Bedrock standard
        if (defined('WP_ENV')) {
            return (string) WP_ENV;
        }

        // Fallbacks
        if (defined('WP_DEBUG') && WP_DEBUG) {
            return 'development';
        }

        return 'production';
    }

    public static function isDevelopment(): bool
    {
        return in_array(self::current(), [
            'development',
            'dev',
            'local',
        ], true);
    }

    public static function isProduction(): bool
    {
        return self::current() === 'production';
    }
}
