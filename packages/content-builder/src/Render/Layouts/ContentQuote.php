<?php
declare(strict_types=1);

namespace Zavyn\ContentBuilder\Render\Layouts;

final class ContentQuote
{
    public static function normalize(array $base, array $raw): ?array
    {
        $text = isset($raw['content__quote__text']) ? trim((string) $raw['content__quote__text']) : '';
        if ($text === '') {
            return null;
        }

        $sign = isset($raw['content__quote__sign']) ? trim((string) $raw['content__quote__sign']) : '';

        $base['data'] = [
            'text' => $text,
            'sign' => $sign !== '' ? $sign : null,
        ];

        return $base;
    }
}
