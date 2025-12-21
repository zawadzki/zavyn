<?php
if (!defined('ABSPATH')) exit;

/** @var array $block */
$data = $block['data'] ?? [];
$items = $data['items'] ?? [];

if (!is_array($items) || $items === []) return;
?>
<div class="l-article__links">
    <?php foreach ($items as $item):
        if (!is_array($item)) continue;
        $url = (string)($item['url'] ?? '');
        $title = (string)($item['title'] ?? '');
        $target = (string)($item['target'] ?? '_self');
        $rel = (string)($item['rel'] ?? 'noopener');
        if ($url === '' || $title === '') continue;
        ?>
        <div class="l-article__links__item">
            <a href="<?= esc_url($url); ?>" tabindex="-1" target="<?= esc_attr($target); ?>" rel="<?= esc_attr($rel); ?>">
                <?= esc_html($title); ?>
            </a>
            <a href="<?= esc_url($url); ?>" target="<?= esc_attr($target); ?>" rel="<?= esc_attr($rel); ?>" class="c-button c-button--outlined">
                <i class="icon icon-chevron-right"></i>
            </a>
        </div>
    <?php endforeach; ?>
</div>
