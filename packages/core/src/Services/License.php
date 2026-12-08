<?php
declare(strict_types=1);

namespace Zavyn\Core\Services;

final class License
{
    public const OPTION = 'zavyn_license_key';

    public static function key(): string
    {
        $key = get_option(self::OPTION, '');
        return is_string($key) ? trim($key) : '';
    }

    public static function isPro(): bool
    {
        // shortcut: local key format check only, no activation server; upgrade when Milestone 2 adds remote activation.
        $local = preg_match('/^[A-Z0-9]{4}(?:-[A-Z0-9]{4}){3,7}$/i', self::key()) === 1;

        return (bool) apply_filters('zavyn/license/is_pro', $local, self::key());
    }

    /**
     * A feature is Pro when its default is declared as ['default' => ..., 'requires_pro' => true]
     * in zavyn/features/defaults. Unknown and free features are always allowed.
     */
    public static function allows(string $feature): bool
    {
        $def = Features::defaults()[$feature] ?? null;
        $requiresPro = is_array($def) && !empty($def['requires_pro']);

        return !$requiresPro || self::isPro();
    }
}
