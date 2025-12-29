<?php
declare(strict_types=1);

namespace Zavyn\ContentBuilder\Render\Layouts;

use Zavyn\ContentBuilder\Render\Util\ImageItem;

final class MediaSlider
{
    public static function normalize(array $base, array $raw): ?array
    {
        $slider = $raw['media__slider'] ?? null;
        if (!is_array($slider) || $slider === []) {
            return null;
        }

        $items = [];
        foreach ($slider as $img) {
            if (!is_array($img)) continue;

            $item = ImageItem::normalize(
                $img,
                hrefSizes: ['photo-md', 'large', 'medium_large', 'medium', 'thumbnail'],
                srcSizes:  ['photo-md', 'large', 'medium_large', 'medium', 'thumbnail'],
                dimSizes:  ['photo-md', 'large', 'medium_large', 'medium'],
            );

            if (!$item) continue;

            $items[] = [
                'src'     => $item['src'],
                'alt'     => $item['alt'],
                'caption' => $item['caption'],
            ];
        }

        if ($items === []) {
            return null;
        }

        $base['data'] = [
            'items'   => $items,
            'arrows'  => !empty($raw['media__slider__arrows']),
            'bullets' => !empty($raw['media__slider__bullets']),
            'speed'   => 900,
            'loop'    => true,
            'peek'    => true,
        ];

        return $base;
    }
}
