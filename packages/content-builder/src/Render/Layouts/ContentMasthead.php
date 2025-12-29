<?php
declare(strict_types=1);

namespace Zavyn\ContentBuilder\Render\Layouts;

final class ContentMasthead
{
    /**
     * @param array{layout:string,id:string,index:int,v:int,data:array<string,mixed>} $base
     * @param array<string,mixed> $raw
     * @return array{layout:string,id:string,index:int,v:int,data:array<string,mixed>}|null
     */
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

    /**
     * @param array<string,mixed> $data
     * @param array<string,mixed> $block
     * @return list<string>
     */
    public static function validate(array $data, array $block = []): array
    {
        $errors = [];

        if (!isset($data['items']) || !is_array($data['items']) || $data['items'] === []) {
            $errors[] = 'content__masthead.data.items must be non-empty array';
            return $errors;
        }

        foreach ($data['items'] as $i => $item) {
            if (!is_array($item)) {
                $errors[] = "content__masthead.data.items[$i] must be array";
                continue;
            }

            if (array_key_exists('title', $item) && $item['title'] !== null && !is_string($item['title'])) {
                $errors[] = "content__masthead.data.items[$i].title must be string|null";
            }

            if (array_key_exists('text', $item) && $item['text'] !== null && !is_string($item['text'])) {
                $errors[] = "content__masthead.data.items[$i].text must be string|null";
            }

            $t1 = $item['title'] ?? null;
            $t2 = $item['text'] ?? null;
            if (($t1 === null || (is_string($t1) && trim($t1) === '')) &&
                ($t2 === null || (is_string($t2) && trim($t2) === ''))) {
                $errors[] = "content__masthead.data.items[$i] must have title or text";
            }
        }

        return $errors;
    }
}
