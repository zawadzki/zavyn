<?php
declare(strict_types=1);

namespace Zavyn\ContentBuilder\Render\Layouts;

use Zavyn\ContentBuilder\Render\Util\ImageItem;

final class MediaLogos
{
    /**
     * @param array{layout:string,id:string,index:int,v:int,data:array<string,mixed>} $base
     * @param array<string,mixed> $raw
     * @return array{layout:string,id:string,index:int,v:int,data:array<string,mixed>}|null
     */
    public static function normalize(array $base, array $raw): ?array
    {
        $logos = $raw['media__logos'] ?? null;
        if (!is_array($logos) || $logos === []) {
            return null;
        }

        $items = [];
        foreach ($logos as $img) {
            if (!is_array($img)) continue;

            $item = ImageItem::normalize(
                $img,
                hrefSizes: ['large', 'medium_large', 'medium'],
                srcSizes:  ['gallery-sm', 'medium', 'thumbnail', 'large'],
                dimSizes:  ['large', 'medium_large', 'medium'],
            );

            if (!$item) continue;

            // Logos view doesn’t use href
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
            'items' => $items,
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
            $errors[] = 'media__logos.data.items must be non-empty array';
            return $errors;
        }

        foreach ($data['items'] as $i => $item) {
            if (!is_array($item)) {
                $errors[] = "media__logos.data.items[$i] must be array";
                continue;
            }

            if (empty($item['src']) || !is_string($item['src'])) {
                $errors[] = "media__logos.data.items[$i].src must be non-empty string";
            }

            if (!array_key_exists('alt', $item) || (!is_string($item['alt']) && $item['alt'] !== null)) {
                $errors[] = "media__logos.data.items[$i].alt must be string|null";
            }

            if (!array_key_exists('caption', $item) || !is_string($item['caption'])) {
                $errors[] = "media__logos.data.items[$i].caption must be string";
            }
        }

        return $errors;
    }
}
