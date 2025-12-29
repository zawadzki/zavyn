<?php
declare(strict_types=1);

namespace Zavyn\ContentBuilder\Render\Layouts;

final class ContentMasthead
{
    public static function normalize(array $base, array $raw): ?array
    {
        $masthead = $raw['content__masthead'] ?? null;
        if (!is_array($masthead) || $masthead === []) {
            return null;
        }

        $items = [];

        foreach ($masthead as $item) {
            if (!is_array($item)) {
                continue;
            }

            $title = isset($item['content__masthead__title']) ? trim((string) $item['content__masthead__title']) : '';
            $text  = isset($item['content__masthead__text']) ? trim((string) $item['content__masthead__text']) : '';

            // Skip empty rows
            if ($title === '' && $text === '') {
                continue;
            }

            $items[] = [
                'title' => $title !== '' ? $title : null,
                'text'  => $text !== '' ? $text : null,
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
