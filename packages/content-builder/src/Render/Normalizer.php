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

        // Normalize SCF clone storage quirks (flatten nested clone wrappers)
        $raw = self::flattenScfCloneWrappers($raw);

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

    /**
     * SCF 6.7.1 clone fields inside Flexible Content are not reliably "seamless":
     * some layouts store cloned subfields flat, others nest them under the clone field key.
     *
     * This makes the shape deterministic by lifting nested clone subfields up to the row level.
     *
     * @param array<string,mixed> $raw
     * @return array<string,mixed>
     */
    private static function flattenScfCloneWrappers(array $raw): array
    {
        $changed = true;

        while ($changed) {
            $changed = false;

            foreach ($raw as $k => $v) {
                if (!is_string($k) || !is_array($v)) {
                    continue;
                }

                $isCloneWrapper =
                    str_starts_with($k, 'field_cb_clone_') ||
                    str_starts_with($k, 'cb_clone__');

                if (!$isCloneWrapper) {
                    continue;
                }

                foreach ($v as $innerKey => $innerVal) {
                    if (is_string($innerKey) && $innerKey !== '' && !array_key_exists($innerKey, $raw)) {
                        $raw[$innerKey] = $innerVal;
                    }
                }

                unset($raw[$k]);
                $changed = true;
            }
        }

        return $raw;
    }

    /** @param array<string,mixed> $raw */
    private static function makeId(string $layout, int $index, array $raw): string
    {
        // deterministic, safe for markup/debug
        $seed = $layout . '|' . $index . '|' . md5(wp_json_encode($raw) ?: '');
        return 'cb_' . substr(md5($seed), 0, 10);
    }
}
