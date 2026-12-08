<?php
declare(strict_types=1);

namespace Zavyn\ContentBuilder\Render\Layouts;

/** FAQ (layout library, Pro): questions and answers as an accordion plus schema.org FAQPage data. */
final class ContentFaq
{
    public static function normalize(array $base, array $raw): ?array
    {
        $rows = $raw['content__faq'] ?? null;
        if (!is_array($rows) || $rows === []) {
            return null;
        }

        $baseId = 'faq-' . $base['index'] . '-' . $base['id'];
        $items = [];
        foreach (array_values($rows) as $k => $row) {
            if (!is_array($row)) continue;

            $question = trim((string) ($row['content__faq__question'] ?? ''));
            $answer = trim((string) ($row['content__faq__answer'] ?? ''));
            if ($question === '' || $answer === '') continue;

            $items[] = [
                'question' => $question,
                'answer'   => $answer,
                'id'       => $baseId . '-' . $k,
            ];
        }

        if ($items === []) {
            return null;
        }

        $base['data'] = ['items' => $items];
        return $base;
    }

    /**
     * schema.org FAQPage for the items, as JSON safe to print inside a script tag (< and > are escaped).
     *
     * @param list<array{question:string, answer:string}> $items
     */
    public static function jsonLd(array $items): string
    {
        $entities = array_map(static fn(array $it): array => [
            '@type'          => 'Question',
            'name'           => wp_strip_all_tags($it['question']),
            'acceptedAnswer' => ['@type' => 'Answer', 'text' => trim(wp_strip_all_tags($it['answer']))],
        ], $items);

        return (string) wp_json_encode(
            ['@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => $entities],
            JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
        );
    }
}
