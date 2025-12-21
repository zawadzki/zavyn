<?php
declare(strict_types=1);

namespace Zavyn\ContentBuilder\Render\Layouts;

final class ContentLinks
{
    public static function normalize(array $base, array $raw): ?array
    {
        $rows = $raw['content__links'] ?? null;
        if (!is_array($rows) || $rows === []) {
            return null;
        }

        $items = [];
        foreach ($rows as $row) {
            if (!is_array($row)) continue;

            $link = $row['content__links__link'] ?? null;
            if (!is_array($link)) continue;

            $url = isset($link['url']) ? (string) $link['url'] : '';
            $title = isset($link['title']) ? (string) $link['title'] : '';
            if ($url === '' || $title === '') continue;

            $target = !empty($link['target']) ? (string) $link['target'] : '_self';

            $items[] = [
                'url'    => $url,
                'title'  => $title,
                'target' => $target,
                'rel'    => 'noopener',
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
