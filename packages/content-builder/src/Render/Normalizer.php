<?php
declare(strict_types=1);

namespace Zavyn\ContentBuilder\Render;

final class Normalizer
{
    /**
     * @param array<string,mixed> $raw Raw ACF flexible layout row
     * @return array{layout:string,id:string,index:int,v:int,data:array<string,mixed>}|null
     */
    public static function normalizeBlock(array $raw, int $index): ?array
    {
        $layout = isset($raw['acf_fc_layout']) ? (string) $raw['acf_fc_layout'] : '';
        $layout = trim($layout);

        if ($layout === '') {
            return null;
        }

        $entry = LayoutRegistry::get($layout);
        if (!$entry) {
            return null;
        }

        $base = [
            'layout' => $layout,
            'index'  => $index,
            'id'     => self::makeId($layout, $index, $raw),
            'v'      => 1,
            'data'   => [],
        ];

        /** @var class-string $cls */
        $cls = $entry['normalizer'];

        if (!is_string($cls) || $cls === '' || !class_exists($cls) || !method_exists($cls, 'normalize')) {
            return null;
        }

        /** @var array{layout:string,id:string,index:int,v:int,data:array<string,mixed>}|null $normalized */
        $normalized = $cls::normalize($base, $raw);

        if ($normalized && defined('WP_DEBUG') && WP_DEBUG) {
            Contract::assertBlock($normalized);
        }

        return $normalized;
    }

    /** @param array<string,mixed> $raw */
    private static function makeId(string $layout, int $index, array $raw): string
    {
        // deterministic, safe for markup/debug
        $seed = $layout . '|' . $index . '|' . md5(wp_json_encode($raw) ?: '');
        return 'cb_' . substr(md5($seed), 0, 10);
    }
}
