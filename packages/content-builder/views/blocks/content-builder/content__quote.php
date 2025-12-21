<?php
if (!defined('ABSPATH')) exit;

/** @var array $block */
$data = $block['data'] ?? [];
$text = isset($data['text']) ? (string) $data['text'] : '';
$sign = isset($data['sign']) ? (string) $data['sign'] : '';

if ($text === '') return;
?>
<blockquote>
    <p><?= esc_html($text); ?></p>
    <?php if ($sign !== ''): ?>
        <cite><?= esc_html($sign); ?></cite>
    <?php endif; ?>
</blockquote>
