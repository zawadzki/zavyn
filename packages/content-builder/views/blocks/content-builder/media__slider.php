<?php
if (!defined('ABSPATH')) exit;

/** @var array $block */
$data = $block['data'] ?? [];
$items = $data['items'] ?? [];
$arrows = !empty($data['arrows']);
$bullets = !empty($data['bullets']);

if (!is_array($items) || $items === []) return;
?>
<div class="c-news__slider js-slider is-peek"
     data-ui="slider"
     data-ui-slider
     data-slider="<?= !empty($data['loop']) ? 'loop' : ''; ?>"
     data-loop="<?= !empty($data['loop']) ? 'true' : 'false'; ?>"
     data-speed="<?= esc_attr((string)($data['speed'] ?? 900)); ?>">
    <div class="swiper">

        <?php if ($arrows): ?>
            <div class="swiper__header">
                <nav class="swiper__navigation">
                    <button class="swiper__button swiper__button--prev" type="button" data-swiper-prev>
                        <span class="visually-hidden"><?= esc_html__('Previous slide', 'zavyn-content-builder'); ?></span>
                        <i class="icon icon-arrow-left"></i>
                    </button>
                    <button class="swiper__button swiper__button--next" type="button" data-swiper-next>
                        <span class="visually-hidden"><?= esc_html__('Next slide', 'zavyn-content-builder'); ?></span>
                        <i class="icon icon-arrow-right"></i>
                    </button>
                </nav>
            </div>
        <?php endif; ?>

        <div class="swiper-wrapper">
            <?php foreach ($items as $it):
                if (!is_array($it)) continue;
                $src = (string)($it['src'] ?? '');
                if ($src === '') continue;
                $alt = (string)($it['alt'] ?? '');
                $caption = (string)($it['caption'] ?? '');
                ?>
                <div class="swiper-slide">
                    <div class="c-news__slider__item">
                        <figure>
                            <img src="<?= esc_url($src); ?>" alt="<?= esc_attr($alt); ?>">
                            <?php if ($caption !== ''): ?>
                                <figcaption><?= esc_html($caption); ?></figcaption>
                            <?php endif; ?>
                        </figure>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <?php if ($bullets): ?>
            <div class="swiper-footer">
                <div class="swiper-pagination" data-swiper-pagination></div>
            </div>
        <?php endif; ?>

    </div>
</div>
