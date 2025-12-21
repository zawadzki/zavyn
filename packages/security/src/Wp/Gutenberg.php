<?php
declare(strict_types=1);

namespace Zavyn\Security\Wp;

use Zavyn\Core\Support\Hooks;
use Zavyn\Security\Package as SecurityPackage;

final class Gutenberg
{
    public static function register(Hooks $hooks): void
    {
        // Disable block widgets editor
        $hooks->filter(SecurityPackage::ID, 'use_widgets_block_editor', '__return_false', 10, 0);

        // Disable block editor for posts
        $hooks->filter(SecurityPackage::ID, 'use_block_editor_for_post', '__return_false', 10, 2);

        // Disable full-site editing when WP checks it
        $hooks->filter(SecurityPackage::ID, 'gutenberg_can_edit_post_type', '__return_false', 10, 2);
        $hooks->filter(SecurityPackage::ID, 'block_editor_settings_all', [self::class, 'blockEditorSettingsAll'], 10, 2);

        // Frontend: remove block styles
        $hooks->action(SecurityPackage::ID, 'wp_enqueue_scripts', [self::class, 'dequeueFrontendBlockStyles'], 100, 0);
    }

    /**
     * Some WP versions/plugins consult editor settings rather than the old filters.
     * @param array<string,mixed> $settings
     * @param array<string,mixed> $context
     * @return array<string,mixed>
     */
    public static function blockEditorSettingsAll(array $settings, array $context): array
    {
        // Hard-disable in settings layer
        $settings['disableCustomColors'] = true;
        $settings['disableCustomFontSizes'] = true;

        return $settings;
    }

    public static function dequeueFrontendBlockStyles(): void
    {
        wp_dequeue_style('wp-block-library');
        wp_dequeue_style('wp-block-library-theme');
    }
}
