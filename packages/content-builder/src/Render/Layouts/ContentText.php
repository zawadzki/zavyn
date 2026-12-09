<?php
declare(strict_types=1);

namespace Zavyn\ContentBuilder\Render\Layouts;

final class ContentText
{
    /**
     * @param array{layout:string,id:string,index:int,v:int,data:array<string,mixed>} $base
     * @param array<string,mixed> $raw
     * @return array{layout:string,id:string,index:int,v:int,data:array<string,mixed>}|null
     */
    public static function normalize(array $base, array $raw): ?array
    {
        $html = isset($raw['content__text']) ? (string) $raw['content__text'] : '';
        $html = trim($html);

        if ($html === '') {
            return null;
        }

        $base['data'] = [
            'html' => $html, // already expected to be HTML, view will wp_kses_post()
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

        if (!isset($data['html']) || !is_string($data['html']) || trim($data['html']) === '') {
            $errors[] = 'content__text.data.html must be non-empty string (HTML)';
        }

        return $errors;
    }
}
