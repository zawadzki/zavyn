<?php
declare(strict_types=1);

namespace Zavyn\ContentBuilder\Render\Layouts;

use Zavyn\ContentBuilder\Render\Contract;
use Zavyn\ContentBuilder\Render\Util\ImageItem;

final class MediaGallery
{
    /**
     * @param array{layout:string,id:string,index:int,v:int,data:array<string,mixed>} $base
     * @param array<string,mixed> $raw
     * @return array{layout:string,id:string,index:int,v:int,data:array<string,mixed>}|null
     */
    public static function normalize(array $base, array $raw): ?array
    {
        $gallery = $raw['media__gallery'] ?? null;
        if (!is_array($gallery) || $gallery === []) {
            return null;
        }

        $items = [];
        foreach ($gallery as $img) {
            if (!is_array($img)) continue;

            $item = ImageItem::normalize(
                $img,
                hrefSizes: ['gallery-md', 'large', 'medium_large', 'medium'],
                srcSizes:  ['gallery-sm', 'medium', 'thumbnail', 'large'],
                dimSizes:  ['gallery-md', 'large', 'medium_large', 'medium'],
            );

            if (!$item) continue;

            // Gallery requires href (lightbox target). If missing, skip.
            if (empty($item['href'])) continue;

            $items[] = $item;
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
            $errors[] = 'media__gallery.data.items must be non-empty array';
            return $errors;
        }

        foreach ($data['items'] as $i => $item) {
            foreach (Contract::validateImageItem($item, "media__gallery.data.items[$i]", requireHref: true) as $e) {
                $errors[] = $e;
            }
        }

        return $errors;
    }
}
