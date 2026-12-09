<?php
declare(strict_types=1);

namespace Zavyn\ContentBuilder\Render\Layouts;

use Zavyn\ContentBuilder\Render\Util\ImageItem;

final class MediaSlider
{
    /**
     * @param array{layout:string,id:string,index:int,v:int,data:array<string,mixed>} $base
     * @param array<string,mixed> $raw
     * @return array{layout:string,id:string,index:int,v:int,data:array<string,mixed>}|null
     */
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

    /**
     * @param array<string,mixed> $data
     * @param array<string,mixed> $block
     * @return list<string>
     */
    public static function validate(array $data, array $block = []): array
    {
        $errors = [];

        if (!isset($data['items']) || !is_array($data['items']) || $data['items'] === []) {
            $errors[] = 'media__slider.data.items must be non-empty array';
            return $errors;
        }

        foreach ($data['items'] as $i => $item) {
            if (!is_array($item)) {
                $errors[] = "media__slider.data.items[$i] must be array";
                continue;
            }
            if (empty($item['src']) || !is_string($item['src'])) {
                $errors[] = "media__slider.data.items[$i].src must be non-empty string";
            }
            if (!array_key_exists('alt', $item) || (!is_string($item['alt']) && $item['alt'] !== null)) {
                $errors[] = "media__slider.data.items[$i].alt must be string|null";
            }
            if (!array_key_exists('caption', $item) || !is_string($item['caption'])) {
                $errors[] = "media__slider.data.items[$i].caption must be string";
            }
        }

        foreach (['arrows', 'bullets', 'loop', 'peek'] as $k) {
            if (array_key_exists($k, $data) && !is_bool($data[$k])) {
                $errors[] = "media__slider.data.$k must be bool";
            }
        }

        if (array_key_exists('speed', $data) && !is_int($data['speed'])) {
            $errors[] = 'media__slider.data.speed must be int';
        }

        return $errors;
    }
}
