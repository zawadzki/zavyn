<?php
declare(strict_types=1);

namespace Zavyn\Security\Install;

use Zavyn\Security\Package as SecurityPackage;

final class Defaults
{
    public static function register(): void
    {
        add_action('wp_install_defaults', [self::class, 'ensureDefaults']);
        add_action('wpmu_new_blog', [self::class, 'ensureDefaultsForNewBlog'], 10, 6);
    }

    public static function ensureDefaults(): void
    {
        self::ensureOption(SecurityPackage::OPTION, SecurityPackage::DEFAULTS);
    }

    public static function ensureDefaultsForNewBlog(int $blog_id): void
    {
        if (!is_multisite()) {
            return;
        }

        switch_to_blog($blog_id);
        self::ensureDefaults();
        restore_current_blog();
    }

    private static function ensureOption(string $option, array $defaults): void
    {
        if (get_option($option, null) !== null) {
            return;
        }

        add_option($option, $defaults, '', true);
    }
}
