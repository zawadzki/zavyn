<?php
declare(strict_types=1);

namespace Zavyn\ContentBuilder\Debug;

use Zavyn\ContentBuilder\Render\Normalizer;

final class ContentBuilderDebug
{
    /** @return array<string,mixed> */
    /** @return array<string,mixed> */
    public static function collect(bool $includeRaw = false): array
    {
        $postId = self::detectPostId();
        if ($postId <= 0) {
            return [
                'post_id' => 0,
                'reason'  => 'no_post_context',
                'blocks'  => [],
            ];
        }

        $rawBlocks = function_exists('get_field') ? get_field('content_builder', $postId) : null;

        if (!is_array($rawBlocks) || $rawBlocks === []) {
            return [
                'post_id' => $postId,
                'reason'  => 'empty',
                'blocks'  => [],
            ];
        }

        $maxBlocks = 80;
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
            ];

            if ($includeRaw) {
                $entry['raw'] = self::sanitizeRawForDebug($raw);
            }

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
        ];
    }

    private static function detectPostId(): int
    {
        if (!is_admin()) return 0;

        if (isset($_GET['post'])) {
            $id = (int) $_GET['post'];
            if ($id > 0) return $id;
        }

        if (isset($_POST['post_ID'])) {
            $id = (int) $_POST['post_ID'];
            if ($id > 0) return $id;
        }

        return 0;
    }

    /**
     * @param array{layout:string,id:string,index:int,data:array<string,mixed>} $b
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
        // Remove the largest fields if you want; otherwise just truncate strings.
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
