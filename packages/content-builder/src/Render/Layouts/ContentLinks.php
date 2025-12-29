<?php
declare(strict_types=1);

namespace Zavyn\ContentBuilder\Render\Layouts;

final class ContentLinks
{
    /**
     * @param array{layout:string,id:string,index:int,v:int,data:array<string,mixed>} $base
     * @param array<string,mixed> $raw
     * @return array{layout:string,id:string,index:int,v:int,data:array<string,mixed>}|null
     */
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

    /**
     * @param array<string,mixed> $data
     * @param array<string,mixed> $block
     * @return list<string>
     */
    public static function validate(array $data, array $block = []): array
    {
        $errors = [];

        if (!isset($data['items']) || !is_array($data['items']) || $data['items'] === []) {
            $errors[] = 'content__links.data.items must be non-empty array';
            return $errors;
        }

        foreach ($data['items'] as $i => $item) {
            if (!is_array($item)) {
                $errors[] = "content__links.data.items[$i] must be array";
                continue;
            }

            if (empty($item['url']) || !is_string($item['url'])) {
                $errors[] = "content__links.data.items[$i].url must be non-empty string";
            }
            if (empty($item['title']) || !is_string($item['title'])) {
                $errors[] = "content__links.data.items[$i].title must be non-empty string";
            }
            if (!isset($item['target']) || !is_string($item['target']) || trim($item['target']) === '') {
                $errors[] = "content__links.data.items[$i].target must be non-empty string";
            }
            if (!isset($item['rel']) || !is_string($item['rel']) || trim($item['rel']) === '') {
                $errors[] = "content__links.data.items[$i].rel must be non-empty string";
            }
        }

        return $errors;
    }
}
