<?php
declare(strict_types=1);

namespace Zavyn\ContentBuilder\Render\Layouts;

final class ContentHeading
{
    /**
     * @param array{layout:string,id:string,index:int,data:array<string,mixed>} $base
     * @param array<string,mixed> $raw
     * @return array{layout:string,id:string,index:int,data:array<string,mixed>}|null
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
}
