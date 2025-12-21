<?php
if (!defined('ABSPATH')) exit;

/** @var array $block */
$data = $block['data'] ?? [];
$html = isset($data['html']) ? (string) $data['html'] : '';

if ($html === '') return;
?>
<div class="l-article__block">
    <?= wp_kses_post($html); ?>
</div>
