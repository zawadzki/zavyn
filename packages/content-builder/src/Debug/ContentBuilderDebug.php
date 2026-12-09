<?php
declare(strict_types=1);

namespace Zavyn\ContentBuilder\Debug;

use Zavyn\ContentBuilder\Render\Normalizer;
use Zavyn\ContentBuilder\Render\Source;

final class ContentBuilderDebug
{
    /** @return array<string,mixed> */
    public static function collect(bool $includeRaw = false): array
    {
        $ctx = Source::rowsFromContext();
        $postId = $ctx['post_id'];
        $rawBlocks = $ctx['rows'];

        $cache = [
            'stats' => Source::stats(),
            'post'  => [
                'rows'       => Source::peekRowsCache($postId),
                'normalized' => Source::peekNormalizedCache($postId),
            ],
        ];

        if ($postId <= 0) {
            return [
                'post_id' => 0,
                'reason'  => 'no_post_context',
                'blocks'  => [],
                'cache'   => [
                    'stats' => Source::stats(),
                    'post'  => [
                        'rows'       => Source::peekRowsCache(0),
                        'normalized' => Source::peekNormalizedCache(0),
                    ],
                ],
            ];
        }

        $maxBlocks = 80;

        // Fast path: normalized only
        if (!$includeRaw) {
            $normalizedBlocks = Source::normalizedForPost($postId);

            if ($normalizedBlocks === []) {
                return [
                    'post_id' => $postId,
                    'reason'  => 'empty',
                    'blocks'  => [],
                    'cache'   => $cache,
                ];
            }

            $blocks = [];

            foreach ($normalizedBlocks as $b) {
                if (!is_array($b)) continue;

                $entry = [
                    'index'      => (int) ($b['index'] ?? 0),
                    'layout'     => (string) ($b['layout'] ?? ''),
                    'id'         => (string) ($b['id'] ?? ''),
                    'normalized' => self::sanitizeForDebug($b),
                ];

                $blocks[] = $entry;

                if (count($blocks) >= $maxBlocks) {
                    $blocks[] = ['_notice' => "Truncated to first {$maxBlocks} blocks."];
                    break;
                }
            }

            return [
                'post_id' => $postId,
                'count'   => count($blocks),
                'blocks'  => $blocks,
                'cache'   => $cache,
            ];
        }

        // Slow path: raw requested
        if ($rawBlocks === []) {
            return [
                'post_id' => $postId,
                'reason'  => 'empty',
                'blocks'  => [],
                'cache'   => $cache,
            ];
        }

        $blocks = [];

        foreach ($rawBlocks as $i => $raw) {
            if (!is_array($raw)) continue;

            $normalized = Normalizer::normalizeBlock($raw, (int) $i);
            if (!$normalized) continue;

            $entry = [
                'index'      => (int) $i,
                'layout'     => (string) ($normalized['layout'] ?? ''),
                'id'         => (string) ($normalized['id'] ?? ''),
                'normalized' => self::sanitizeForDebug($normalized),
                'raw'        => self::sanitizeRawForDebug($raw),
            ];

            $blocks[] = $entry;

            if (count($blocks) >= $maxBlocks) {
                $blocks[] = ['_notice' => "Truncated to first {$maxBlocks} blocks."];
                break;
            }
        }

        return [
            'post_id' => $postId,
            'count'   => count($blocks),
            'blocks'  => $blocks,
            'cache'   => $cache,
        ];
    }

    /**
     * @param array{layout:string,id:string,index:int,v:int,data:array<string,mixed>} $b
     * @return array<string,mixed>
     */
    private static function sanitizeForDebug(array $b): array
    {
        $out = $b;
        $out['data'] = self::truncateStrings($out['data'], 500);

        return $out;
    }

    /** @param array<string,mixed> $raw @return array<string,mixed> */
    private static function sanitizeRawForDebug(array $raw): array
    {
        return self::truncateStrings($raw, 400);
    }

    private static function truncateStrings(mixed $v, int $maxLen): mixed
    {
        if (is_string($v)) {
            $s = trim($v);
            if (mb_strlen($s) > $maxLen) {
                return mb_substr($s, 0, $maxLen) . '…';
            }
            return $s;
        }

        if (is_array($v)) {
            $out = [];
            $n = 0;
            $maxItems = 250;

            foreach ($v as $k => $vv) {
                $out[$k] = self::truncateStrings($vv, $maxLen);
                $n++;
                if ($n >= $maxItems) {
                    $out['_notice'] = "Truncated array to {$maxItems} items.";
                    break;
                }
            }

            return $out;
        }

        return $v;
    }
}
