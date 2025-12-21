<?php
declare(strict_types=1);

namespace Zavyn\ContentBuilder\Render\Layouts;

final class ContentSeparator
{
    public static function normalize(array $base, array $raw): ?array
    {
        // Always renders (no fields).
        $base['data'] = [];
        return $base;
    }
}
