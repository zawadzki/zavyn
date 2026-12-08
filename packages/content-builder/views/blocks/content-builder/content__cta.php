<?php
if (!defined('ABSPATH')) exit;

/** @var array $block */
$data = $block['data'] ?? [];
$link = $data['link'] ?? null;
if (!is_array($link) || (string) ($data['heading'] ?? '') === '') return;
?>
<div class="l-cta">
    <h2 class="l-cta__heading"><?= esc_html((string) $data['heading']); ?></h2>
    <?php if ((string) ($data['text'] ?? '') !== ''): ?>
        <p class="l-cta__text"><?= nl2br(esc_html((string) $data['text'])); ?></p>
    <?php endif; ?>
    <a class="l-cta__button button" href="<?= esc_url($link['url']); ?>" target="<?= esc_attr($link['target']); ?>"<?= $link['target'] === '_blank' ? ' rel="noopener"' : ''; ?>><?= esc_html($link['title']); ?></a>
</div>
