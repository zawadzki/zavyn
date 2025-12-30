<?php
if (!defined('ABSPATH')) exit;

/** @var array $block */
$data = $block['data'] ?? [];
$items = $data['items'] ?? [];
$multi = !empty($data['multi']);

if (!is_array($items) || $items === []) return;
?>
<div class="l-article__photo <?= $multi ? 'l-article__photo--multi' : ''; ?> js-gallery" data-ui="lightbox-gallery" data-ui-lightbox-gallery>
    <?php foreach ($items as $it):
        if (!is_array($it)) continue;
        $href = (string)($it['href'] ?? '');
        $src  = (string)($it['src'] ?? '');
        if ($href === '' || $src === '') continue;

        $w = (int)($it['w'] ?? 0);
        $h = (int)($it['h'] ?? 0);
        $alt = (string)($it['alt'] ?? '');
        $caption = (string)($it['caption'] ?? '');
        ?>
        <figure>
            <a class="js-gallery-item"
               href="<?= esc_url($href); ?>"
               data-pswp-src="<?= esc_url($href); ?>"
                <?php if ($w > 0 && $h > 0): ?>
                    data-pswp-w="<?= esc_attr((string)$w); ?>"
                    data-pswp-h="<?= esc_attr((string)$h); ?>"
                <?php endif; ?>
               <?php if ($caption !== ''): ?>
                    data-pswp-caption="<?= esc_attr($caption); ?>"
               <?php endif; ?>
               data-cropped="true"
               target="_blank" rel="noopener">
                <img src="<?= esc_url($src); ?>" alt="<?= esc_attr($alt); ?>">
            </a>

            <?php if ($caption !== ''): ?>
                <figcaption><?= esc_html($caption); ?></figcaption>
            <?php endif; ?>
        </figure>
    <?php endforeach; ?>
</div>
