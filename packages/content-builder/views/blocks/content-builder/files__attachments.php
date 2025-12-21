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
        $ext = (string)($item['ext'] ?? '');
        $size = (string)($item['size'] ?? '');
        if ($url === '' || $title === '') continue;

        $label = $title . ($ext !== '' ? '.' . $ext : '');
        ?>
        <div class="l-article__links__item">
            <a href="<?= esc_url($url); ?>" tabindex="-1" download>
                <?= esc_html($label); ?>
            </a>

            <?php if ($ext !== ''): ?>
                <i class="icon icon-file-type icon-file-type-<?= esc_attr(strtolower($ext)); ?>"></i>
            <?php endif; ?>

            <?php if ($size !== ''): ?>
                <span>[<?= esc_html($size); ?>]</span>
            <?php endif; ?>

            <a href="<?= esc_url($url); ?>" class="c-button" download>
                <i class="icon icon-download"></i>
            </a>
        </div>
    <?php endforeach; ?>
</div>
