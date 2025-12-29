<?php
declare(strict_types=1);

namespace Zavyn\ContentBuilder\Render\Layouts;

final class ContentTwoColumn
{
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
}
