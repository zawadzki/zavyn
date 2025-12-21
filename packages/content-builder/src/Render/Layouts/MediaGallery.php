<?php
declare(strict_types=1);

namespace Zavyn\ContentBuilder\Render\Layouts;

use Zavyn\ContentBuilder\Render\Util\ImageItem;

final class MediaGallery
{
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
}
