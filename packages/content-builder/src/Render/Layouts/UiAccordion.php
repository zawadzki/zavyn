<?php
declare(strict_types=1);

namespace Zavyn\ContentBuilder\Render\Layouts;

final class UiAccordion
{
    /**
     * @param array{layout:string,id:string,index:int,v:int,data:array<string,mixed>} $base
     * @param array<string,mixed> $raw
     * @return array{layout:string,id:string,index:int,v:int,data:array<string,mixed>}|null
     */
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
                'title'    => $title,
                'content'  => $content,
                'id'       => $id,
                'panel_id' => $id . '_panel',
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

    /**
     * Layout-specific contract validation
     *
     * @param array<string,mixed> $data
     * @param array<string,mixed> $block Full normalized block (envelope)
     * @return list<string>
     */
    public static function validate(array $data, array $block = []): array
    {
        $errors = [];

        if (!isset($data['items']) || !is_array($data['items']) || $data['items'] === []) {
            $errors[] = 'ui__accordion.data.items must be non-empty array';
            return $errors;
        }

        foreach ($data['items'] as $i => $item) {
            if (!is_array($item)) {
                $errors[] = "ui__accordion.data.items[$i] must be array";
                continue;
            }

            if (empty($item['title']) || !is_string($item['title'])) {
                $errors[] = "ui__accordion.data.items[$i].title must be non-empty string";
            }

            if (!array_key_exists('content', $item) || !is_string($item['content'])) {
                $errors[] = "ui__accordion.data.items[$i].content must be string";
            }

            foreach (['id', 'panel_id'] as $k) {
                if (empty($item[$k]) || !is_string($item[$k])) {
                    $errors[] = "ui__accordion.data.items[$i].$k must be non-empty string";
                }
            }
        }

        return $errors;
    }
}
