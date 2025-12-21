<?php
declare(strict_types=1);

namespace Zavyn\ContentBuilder\Render\Layouts;

final class UiAccordion
{
    public static function normalize(array $base, array $raw): ?array
    {
        $items = $raw['ui__accordion'] ?? null;
        if (!is_array($items) || $items === []) {
            return null;
        }

        // Use normalized block id + index so it’s stable per render.
        $baseId = 'acc-' . $base['index'] . '-' . $base['id'];

        $out = [];
        foreach ($items as $k => $item) {
            if (!is_array($item)) continue;

            $title = isset($item['ui__accordion__title']) ? trim((string) $item['ui__accordion__title']) : '';
            if ($title === '') continue;

            $content = isset($item['ui__accordion__text']) ? (string) $item['ui__accordion__text'] : '';

            $slug = sanitize_title($title);
            $id = $baseId . '-' . (string) $k . ($slug !== '' ? '-' . $slug : '');

            $out[] = [
                'title'   => $title,
                'content' => $content,
                'id'      => $id,
                'panel_id'=> $id . '_panel',
            ];
        }

        if ($out === []) {
            return null;
        }

        $base['data'] = [
            'items' => $out,
        ];

        return $base;
    }
}
