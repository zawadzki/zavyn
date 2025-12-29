<?php
declare(strict_types=1);

namespace Zavyn\ContentBuilder\Render\Layouts;

final class ContentTwoColumn
{
    /**
     * @param array{layout:string,id:string,index:int,v:int,data:array<string,mixed>} $base
     * @param array<string,mixed> $raw
     * @return array{layout:string,id:string,index:int,v:int,data:array<string,mixed>}|null
     */
    public static function normalize(array $base, array $raw): ?array
    {
        $group = $raw['content__twocolumn__heading__group'] ?? [];
        $group = is_array($group) ? $group : [];

        $headingText = isset($group['content__twocolumn__heading'])
            ? trim((string) $group['content__twocolumn__heading'])
            : '';

        $headingTag = isset($group['content__twocolumn__heading__size'])
            ? trim((string) $group['content__twocolumn__heading__size'])
            : '';

        $text = isset($raw['content__twocolumn__text'])
            ? trim((string) $raw['content__twocolumn__text'])
            : '';

        // If both empty, skip block entirely
        if ($headingText === '' && $text === '') {
            return null;
        }

        // Sanitize heading tag to a safe allowlist (adjust to your field options)
        $tag = in_array($headingTag, ['h2', 'h3', 'h4'], true) ? $headingTag : 'h2';

        $base['data'] = [
            'heading' => $headingText !== ''
                ? [
                    'tag'  => $tag,
                    'text' => $headingText,
                ]
                : null,
            'text' => $text !== '' ? $text : null,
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

        if (!array_key_exists('heading', $data) && !array_key_exists('text', $data)) {
            $errors[] = 'content__twocolumn.data must contain "heading" and/or "text"';
            return $errors;
        }

        if (array_key_exists('heading', $data) && $data['heading'] !== null) {
            if (!is_array($data['heading'])) {
                $errors[] = 'content__twocolumn.data.heading must be array|null';
            } else {
                $h = $data['heading'];

                if (!isset($h['tag']) || !is_string($h['tag'])) {
                    $errors[] = 'content__twocolumn.data.heading.tag must be string';
                } else {
                    $allowed = ['h2', 'h3', 'h4'];
                    if (!in_array($h['tag'], $allowed, true)) {
                        $errors[] = 'content__twocolumn.data.heading.tag must be one of: ' . implode(', ', $allowed);
                    }
                }

                if (!isset($h['text']) || !is_string($h['text']) || trim($h['text']) === '') {
                    $errors[] = 'content__twocolumn.data.heading.text must be non-empty string';
                }
            }
        }

        if (array_key_exists('text', $data) && $data['text'] !== null && !is_string($data['text'])) {
            $errors[] = 'content__twocolumn.data.text must be string|null';
        }

        return $errors;
    }
}
