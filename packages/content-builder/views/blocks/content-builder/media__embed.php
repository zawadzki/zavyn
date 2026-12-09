<?php
if (!defined('ABSPATH')) exit;

/** @var array $block */
$data = $block['data'] ?? [];
$provider = isset($data['provider']) ? (string) $data['provider'] : '';
$id = isset($data['id']) ? (string) $data['id'] : '';
if ($provider === '' || $id === '') return;
?>
<div class="l-article__media">
    <figure>
        <div
            data-ui="media-embed"
            data-ui-media-embed
            data-provider="<?= esc_attr($provider); ?>"
            data-id="<?= esc_attr($id); ?>">
            <button type="button" class="c-button" data-embed-trigger>
                <i class="icon icon-play"></i>
                <span><?= esc_html__('Play video', 'zavyn-content-builder'); ?></span>
            </button>
        </div>
    </figure>
</div>
