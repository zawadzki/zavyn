<?php
if (!defined('ABSPATH')) exit;

/** @var array $block */

use Zavyn\Core\Support\Image;

$photos = $block['media__photos'] ?? [];
if (empty($photos) || !is_array($photos)) return;

$multi = count($photos) >= 2;
?>
<div class="l-article__photo <?= $multi ? 'l-article__photo--multi' : ''; ?> js-gallery" data-ui-pswp>
    <?php foreach ($photos as $row):
        $photo = $row['media__photos__photo'] ?? null;
        if (!$photo || !is_array($photo)) continue;

        $href = Image::src($photo, ['photo', 'large', 'medium_large', 'medium']);
        $src  = Image::src($photo, ['photo-md', 'medium_large', 'medium', 'thumbnail', 'large']);

        if ($href === '' || $src === '') continue;

        [$w, $h] = Image::dims($photo, ['photo', 'large', 'medium_large', 'medium']);
        ?>
        <figure>
            <a class="js-gallery-item"
               href="<?= esc_url($href); ?>"
                    <?php if ($w > 0 && $h > 0): ?>
                        data-pswp-width="<?= esc_attr((string)$w); ?>"
                        data-pswp-height="<?= esc_attr((string)$h); ?>"
                    <?php endif; ?>
               data-cropped="true"
               target="_blank" rel="noopener">
                <img src="<?= esc_url($src); ?>" alt="<?= esc_attr($photo['alt'] ?? ''); ?>">
            </a>

            <?php if (!empty($photo['caption'])): ?>
                <figcaption><?= esc_html($photo['caption']); ?></figcaption>
            <?php endif; ?>
        </figure>
    <?php endforeach; ?>
</div>
