<?php
declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit;
}

/** @var array $content_builder */
/** @var int|string $post_id */
if (empty($content_builder) || !is_array($content_builder)) {
    return;
}

foreach ($content_builder as $block) {
    if (!is_array($block) || empty($block['acf_fc_layout'])) {
        continue;
    }

    $layout = sanitize_file_name((string) $block['acf_fc_layout']);

    $view = 'blocks/content-builder/' . $layout . '.php';

    if (!\Zavyn\ContentBuilder\Admin\Views::locate($view)) {
        if (defined('WP_DEBUG') && WP_DEBUG) {
            echo '<!-- Zavyn Content Builder: missing view ' . esc_html($view) . ' -->';
        }
        continue;
    }

    // Render each block layout: views/blocks/content-builder/{layout}.php
    \Zavyn\ContentBuilder\Admin\Views::render(
        'blocks/content-builder/' . $layout . '.php',
        [
            'block'  => $block,
            'layout' => $layout,
            'post_id' => isset($post_id) ? (int) $post_id : 0,
        ]
    );
}
