<?php
declare(strict_types=1);

namespace Zavyn\ContentBuilder\Render\Layouts;

use Zavyn\ContentBuilder\Render\Contract;
use Zavyn\ContentBuilder\Render\Util\ImageItem;

final class MediaPhotos
{
    /**
     * @param array{layout:string,id:string,index:int,v:int,data:array<string,mixed>} $base
     * @param array<string,mixed> $raw
     * @return array{layout:string,id:string,index:int,v:int,data:array<string,mixed>}|null
     */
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

    /**
     * @param array<string,mixed> $data
     * @param array<string,mixed> $block
     * @return list<string>
     */
    public static function validate(array $data, array $block = []): array
    {
        $errors = [];

        if (!isset($data['items']) || !is_array($data['items']) || $data['items'] === []) {
            $errors[] = 'media__photos.data.items must be non-empty array';
            return $errors;
        }

        foreach ($data['items'] as $i => $item) {
            foreach (Contract::validateImageItem($item, "media__photos.data.items[$i]", requireHref: true) as $e) {
                $errors[] = $e;
            }
        }

        if (array_key_exists('multi', $data) && !is_bool($data['multi'])) {
            $errors[] = 'media__photos.data.multi must be bool';
        }

        return $errors;
    }
}
