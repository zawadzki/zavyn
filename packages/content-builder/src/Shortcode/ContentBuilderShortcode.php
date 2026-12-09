<?php
declare(strict_types=1);

namespace Zavyn\ContentBuilder\Shortcode;

use Zavyn\ContentBuilder\Package as ContentBuilderPackage;
use Zavyn\ContentBuilder\Admin\Views;
use Zavyn\ContentBuilder\Admin\Settings\ContentBuilderOptions;
use Zavyn\ContentBuilder\Support\Assets;
use Zavyn\Core\Support\Hooks;

final class ContentBuilderShortcode
{
    public static function register(Hooks $hooks): void
    {
        $hooks->action(ContentBuilderPackage::ID, 'init', [self::class, 'registerShortcode'], 10, 0);
    }

    public static function registerShortcode(): void
    {
        add_shortcode('content_builder', [self::class, 'render']);
    }

    public static function render(array|string $atts = [], string $content = '', string $tag = ''): string
    {
        $atts = is_array($atts) ? array_change_key_case($atts, CASE_LOWER) : [];
        $atts = shortcode_atts(['id' => 0], $atts, $tag);

        $id = (int) ($atts['id'] ?? 0);
        if ($id <= 0) $id = (int) (get_the_ID() ?: 0);
        if ($id <= 0) return '';

        $pt = (string) (get_post_type($id) ?: '');
        if ($pt !== '' && !ContentBuilderOptions::isEnabledForPostType($pt)) {
            return '';
        }

        self::enqueueFront();

        // Cache key
        $modified = (string) get_post_modified_time('U', true, $id);
        $attsHash = md5(wp_json_encode($atts) ?: '');

        $settings = get_option(ContentBuilderPackage::OPTION, []);
        $settingsSlim = is_array($settings)
            ? [
                'pts'    => $settings['cb_enabled_post_types'] ?? null,
                'layouts'=> $settings['cb_layouts_by_post_type'] ?? null,
                'fields' => $settings['cb_fields_by_post_type'] ?? null,
            ]
            : null;

        $settingsHash = md5(wp_json_encode($settingsSlim) ?: '');
        $cacheKey = "cb:{$id}:{$modified}:{$attsHash}:{$pt}:{$settingsHash}";
        $cacheGrp = 'zavyn_content_builder';

        $cached = wp_cache_get($cacheKey, $cacheGrp);
        if (is_string($cached)) return $cached;

        ob_start();

        Views::render('shortcodes/content-builder.php', [
            'id'      => $id,
            'atts'    => $atts,
            'content' => $content,
            'tag'     => $tag,
        ]);

        $html = (string) ob_get_clean();

        wp_cache_set($cacheKey, $html, $cacheGrp, HOUR_IN_SECONDS);
        return $html;
    }

    /**
     * Base styles, the FAQ script and the UI script for galleries, sliders, embeds and accordions, only on pages that render the builder (printed in the footer,
     * since the shortcode runs inside the content). A theme with its own styles for these blocks returns false from
     * zavyn/content_builder/front_assets.
     */
    private static function enqueueFront(): void
    {
        if (!apply_filters('zavyn/content_builder/front_assets', true)) {
            return;
        }
        Assets::enqueueStyle('zavyn-content-builder', 'assets/dist/css/content-builder.css');
        Assets::enqueueScript('zavyn-content-builder', 'assets/dist/js/content-builder.js');
        // Galleries, sliders, video embeds and accordions (ovee.js components).
        Assets::enqueueScript('zavyn-content-builder-ui', 'assets/dist/js/content-builder-ui.js');
        if (is_file(ContentBuilderPackage::dir() . '/assets/dist/js/content-builder-ui.css')) {
            Assets::enqueueStyle('zavyn-content-builder-ui', 'assets/dist/js/content-builder-ui.css');
        }
    }
}
