<?php
declare(strict_types=1);

namespace Zavyn\ContentBuilder\Render\Layouts;

use Zavyn\ContentBuilder\Render\Util\ImageItem;

final class MediaLogos
{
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
}
