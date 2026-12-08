<?php
declare(strict_types=1);

namespace Zavyn\ContentBuilder\Render\Layouts;

/** Pricing table (layout library, Pro): plans side by side, each with features and an optional button. */
final class ContentPricing
{
    public static function normalize(array $base, array $raw): ?array
    {
        $rows = $raw['content__pricing'] ?? null;
        if (!is_array($rows) || $rows === []) {
            return null;
        }

        $plans = [];
        foreach ($rows as $row) {
            if (!is_array($row)) continue;

            $name = trim((string) ($row['content__pricing__name'] ?? ''));
            $price = trim((string) ($row['content__pricing__price'] ?? ''));
            if ($name === '' || $price === '') continue;

            $features = preg_split('/\R/', (string) ($row['content__pricing__features'] ?? '')) ?: [];
            $plans[] = [
                'name'     => $name,
                'price'    => $price,
                'period'   => trim((string) ($row['content__pricing__period'] ?? '')),
                'features' => array_values(array_filter(array_map('trim', $features), static fn(string $f): bool => $f !== '')),
                'link'     => ContentCta::link($row['content__pricing__link'] ?? null),
                'featured' => !empty($row['content__pricing__featured']),
            ];
        }

        if ($plans === []) {
            return null;
        }

        $base['data'] = ['plans' => $plans];
        return $base;
    }
}
