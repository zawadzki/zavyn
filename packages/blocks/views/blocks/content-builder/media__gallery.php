<?php
if (! defined('ABSPATH')) {
    exit;
}

/** @var array $block */

use Zavyn\Core\Support\Image;

$gallery = $block['media__gallery'] ?? [];
if (empty($gallery) || ! is_array($gallery)) {
    return;
}
?>
<div class="l-article__gallery js-gallery" data-ui-pswp>
    <?php foreach ($gallery as $image) {
        if (empty($image) || !is_array($image)) {
            continue;
        }

        $href = Image::src($image, ['gallery-md', 'large', 'medium_large', 'medium']);
        $src  = Image::src($image, ['gallery-sm', 'medium', 'thumbnail', 'large']);

        if ($href === '' || $src === '') {
            continue;
        }

        [$w, $h] = Image::dims($image, ['gallery-md', 'large', 'medium_large', 'medium']);
        ?>
        <figure>
            <a class="js-gallery-item"
               href="<?= esc_url($href); ?>"
                    <?php if ($w > 0 && $h > 0): ?>
                        data-pswp-width="<?= esc_attr((string) $w); ?>"
                        data-pswp-height="<?= esc_attr((string) $h); ?>"
                    <?php endif; ?>
               data-cropped="true"
               target="_blank" rel="noopener">
                <img src="<?= esc_url($src); ?>" alt="<?= esc_attr($image['alt'] ?? ''); ?>">
            </a>

            <?php if (!empty($image['caption'])): ?>
                <figcaption><?= esc_html($image['caption']); ?></figcaption>
            <?php endif; ?>
        </figure>
    <?php } ?>
</div>
