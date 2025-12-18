<?php
declare(strict_types=1);

namespace Zavyn\Core\Install;

use Zavyn\Core\Services\Features;
use Zavyn\Core\Admin\Settings\SecuritySettings;

final class Defaults
{
    public static function register(): void
    {
        // Fresh single-site install
        add_action('wp_install_defaults', [self::class, 'ensureDefaults']);

        // Fresh multisite
        add_action('wpmu_new_blog', [self::class, 'ensureDefaultsForNewBlog'], 10, 6);
    }

    public static function ensureDefaults(): void
    {
        self::ensureOption(Features::OPTION, SecuritySettings::DEFAULTS);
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
        // Only set on truly fresh installs / missing option; never overwrite user choices.
        if (get_option($option, null) !== null) {
            return;
        }

        add_option($option, $defaults, '', true);
    }
}
