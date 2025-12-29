<?php
declare(strict_types=1);

namespace Zavyn\ContentBuilder\Render\Layouts;

final class ContentQuote
{
    /**
     * @param array{layout:string,id:string,index:int,v:int,data:array<string,mixed>} $base
     * @param array<string,mixed> $raw
     * @return array{layout:string,id:string,index:int,v:int,data:array<string,mixed>}|null
     */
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

    /**
     * @param array<string,mixed> $data
     * @param array<string,mixed> $block
     * @return list<string>
     */
    public static function validate(array $data, array $block = []): array
    {
        $errors = [];

        if (!isset($data['text']) || !is_string($data['text']) || trim($data['text']) === '') {
            $errors[] = 'content__quote.data.text must be non-empty string';
        }

        if (array_key_exists('sign', $data) && $data['sign'] !== null && !is_string($data['sign'])) {
            $errors[] = 'content__quote.data.sign must be string|null';
        }

        return $errors;
    }
}
