<?php
if (!defined('ABSPATH')) exit;

/** @var array $block */
$data = $block['data'] ?? [];
$items = $data['items'] ?? [];
if (!is_array($items) || $items === []) return;
?>
<div class="l-article__gallery">
    <?php foreach ($items as $it):
        if (!is_array($it)) continue;
        $src = (string)($it['src'] ?? '');
        if ($src === '') continue;

        $alt = (string)($it['alt'] ?? '');
        $caption = (string)($it['caption'] ?? '');
        ?>
        <figure>
            <img src="<?= esc_url($src); ?>" alt="<?= esc_attr($alt); ?>">
            <?php if ($caption !== ''): ?>
                <figcaption><?= esc_html($caption); ?></figcaption>
            <?php endif; ?>
        </figure>
    <?php endforeach; ?>
</div>
