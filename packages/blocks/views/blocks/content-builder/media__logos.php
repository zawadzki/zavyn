<?php
if (! defined('ABSPATH')) {
    exit;
}

/** @var array $block */

use Zavyn\Core\Support\Image;

$logotypes = $block['media__logos'] ?? [];
if (empty($logotypes) || ! is_array($logotypes)) {
    return;
}
?>
<div class="l-article__gallery">
    <?php foreach ($logotypes as $image) {
        if (empty($image) || !is_array($image)) {
            continue;
        }

        $src = Image::src($image, ['gallery-sm', 'medium', 'thumbnail', 'large']);

        if ($src === '') {
            continue;
        }
        ?>
        <figure>
            <img src="<?= esc_url($src); ?>" alt="<?= esc_attr($image['alt'] ?? ''); ?>">
            <?php if (!empty($image['caption'])): ?>
                <figcaption><?= esc_html($image['caption']); ?></figcaption>
            <?php endif; ?>
        </figure>
    <?php } ?>
</div>
