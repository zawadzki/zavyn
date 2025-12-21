<?php
if (!defined('ABSPATH')) exit;

/** @var array $block */
$data = $block['data'] ?? [];
$embedUrl = isset($data['embed_url']) ? (string) $data['embed_url'] : '';
if ($embedUrl === '') return;

$loading = isset($data['loading']) ? (string) $data['loading'] : 'lazy';
?>
<div class="l-article__media">
    <figure>
        <iframe
            src="<?= esc_url($embedUrl); ?>"
            frameborder="0"
            allow="accelerometer; autoplay; encrypted-media; gyroscope; picture-in-picture"
            referrerpolicy="strict-origin-when-cross-origin"
            allowfullscreen
            loading="<?= esc_attr($loading); ?>">
        </iframe>
    </figure>
</div>
