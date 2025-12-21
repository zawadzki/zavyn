<?php
declare(strict_types=1);

namespace Zavyn\ContentBuilder\Render\Layouts;

final class ContentText
{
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
}
