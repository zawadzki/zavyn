<?php
declare(strict_types=1);

use Zavyn\ContentBuilder\Admin\Views;
use Zavyn\ContentBuilder\Render\LayoutRegistry;
use Zavyn\ContentBuilder\Render\Normalizer;

if (!defined('ABSPATH')) exit;

/** @var array $content_builder */
/** @var int|string $post_id */
if (empty($content_builder) || !is_array($content_builder)) {
    return;
}

$postId = isset($post_id) ? (int) $post_id : 0;

foreach ($content_builder as $i => $raw) {
    if (!is_array($raw) || empty($raw['acf_fc_layout'])) {
        continue;
    }

    $layout = sanitize_key((string) $raw['acf_fc_layout']);
    if ($layout === '') {
        continue;
    }

    // Only render known layouts
    $entry = LayoutRegistry::get($layout);
    if (!$entry) {
        if (defined('WP_DEBUG') && WP_DEBUG) {
            echo '<!-- Zavyn Content Builder: unknown layout ' . esc_html($layout) . ' -->';
        }
        continue;
    }

    $relative = LayoutRegistry::template($layout);
    if ($relative === '') {
        if (defined('WP_DEBUG') && WP_DEBUG) {
            echo '<!-- Zavyn Content Builder: missing template mapping for ' . esc_html($layout) . ' -->';
        }
        continue;
    }

    $file = Views::locate($relative);
    if ($file === '') {
        if (defined('WP_DEBUG') && WP_DEBUG) {
            echo '<!-- Zavyn Content Builder: missing view ' . esc_html($relative) . ' -->';
        }
        continue;
    }

    $block = Normalizer::normalizeBlock($raw, (int) $i);
    if (!$block) {
        continue;
    }

    Views::renderFile($file, [
        'block'   => $block,
        'layout'  => $layout,
        'post_id' => $postId,
    ]);
}
