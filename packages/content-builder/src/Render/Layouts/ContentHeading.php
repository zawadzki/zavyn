<?php
declare(strict_types=1);

namespace Zavyn\ContentBuilder\Render\Layouts;

final class ContentHeading
{
    /**
     * @param array{layout:string,id:string,index:int,v:int,data:array<string,mixed>} $base
     * @param array<string,mixed> $raw
     * @return array{layout:string,id:string,index:int,v:int,data:array<string,mixed>}|null
     */
    public static function normalize(array $base, array $raw): ?array
    {
        $headline = isset($raw['content__heading']) ? trim((string) $raw['content__heading']) : '';
        if ($headline === '') {
            return null;
        }

        $size = isset($raw['content__heading__size']) ? (string) $raw['content__heading__size'] : 'h2';
        $allowed = ['h2', 'h3', 'h4', 'h5'];
        $tag = in_array($size, $allowed, true) ? $size : 'h2';

        $base['data'] = [
            'text' => $headline,
            'tag'  => $tag,
            'id'   => sanitize_title($headline),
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

        if (!isset($data['text']) || !is_string($data['text']) || trim($data['text']) === '') {
            $errors[] = 'content__heading.data.text must be non-empty string';
        }

        if (!isset($data['tag']) || !is_string($data['tag'])) {
            $errors[] = 'content__heading.data.tag must be string';
        } else {
            $allowed = ['h2', 'h3', 'h4', 'h5'];
            if (!in_array($data['tag'], $allowed, true)) {
                $errors[] = 'content__heading.data.tag must be one of: ' . implode(', ', $allowed);
            }
        }

        if (!isset($data['id']) || !is_string($data['id'])) {
            $errors[] = 'content__heading.data.id must be string';
        }

        return $errors;
    }
}
