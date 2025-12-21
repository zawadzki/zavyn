<?php
declare(strict_types=1);

namespace Zavyn\ContentBuilder\Render\Layouts;

use Zavyn\ContentBuilder\Render\Util\ImageItem;

final class MediaPhotos
{
    public static function normalize(array $base, array $raw): ?array
    {
        $rows = $raw['media__photos'] ?? null;
        if (!is_array($rows) || $rows === []) {
            return null;
        }

        $items = [];
        foreach ($rows as $row) {
            if (!is_array($row)) continue;

            $photo = $row['media__photos__photo'] ?? null;
            if (!is_array($photo)) continue;

            $item = ImageItem::normalize(
                $photo,
                hrefSizes: ['photo', 'large', 'medium_large', 'medium'],
                srcSizes:  ['photo-md', 'medium_large', 'medium', 'thumbnail', 'large'],
                dimSizes:  ['photo', 'large', 'medium_large', 'medium'],
            );

            if (!$item) continue;
            if (empty($item['href'])) continue; // photos use PSWP link

            $items[] = $item;
        }

        if ($items === []) {
            return null;
        }

        $base['data'] = [
            'items' => $items,
            'multi' => count($items) >= 2,
        ];

        return $base;
    }
}
