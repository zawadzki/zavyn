<?php
declare(strict_types=1);

namespace Zavyn\ContentBuilder\Render;

final class Source
{
    private const CACHE_GROUP = 'zavyn_cb';

    /**
     * Fetch raw flexible content rows for Content Builder
     *
     * @return list<array<string,mixed>>
     */
    public static function rowsForPost(int $postId): array
    {
        if ($postId <= 0) return [];
        if (!function_exists('get_field')) return [];

        if (self::cachingEnabled()) {
            $key = self::cacheKeyRows($postId);
            $cached = self::cacheGet($key);

            if (is_array($cached)) {
                $out = [];
                foreach ($cached as $row) {
                    if (is_array($row)) $out[] = $row;
                }
                return $out;
            }
        }

        /** @var mixed $rows */
        $rows = get_field('content_builder', $postId);

        if (!is_array($rows) || $rows === []) {
            if (self::cachingEnabled()) {
                self::cacheSet(self::cacheKeyRows($postId), []);
            }
            return [];
        }

        $out = [];
        foreach ($rows as $row) {
            if (is_array($row)) {
                /** @var array<string,mixed> $row */
                $out[] = $row;
            }
        }

        if (self::cachingEnabled()) {
            self::cacheSet(self::cacheKeyRows($postId), $out);
        }

        return $out;
    }

    public static function leadForPost(int $postId): string
    {
        if ($postId <= 0 || !function_exists('get_field')) {
            return '';
        }

        $lead = get_field('content__lead', $postId);
        return is_scalar($lead) ? trim((string) $lead) : '';
    }

    /**
     * Return normalized CB blocks for a post (cached when enabled)
     *
     * @return list<array{layout:string,id:string,index:int,v:int,data:array<string,mixed>}>
     */
    public static function normalizedForPost(int $postId): array
    {
        if ($postId <= 0) return [];

        if (self::cachingEnabled()) {
            $key = self::cacheKeyNormalized($postId);
            $cached = self::cacheGet($key);

            if (is_array($cached)) {
                // Ensure it's a list of arrays
                $out = [];
                foreach ($cached as $b) {
                    if (is_array($b)) {
                        /** @var array{layout:string,id:string,index:int,v:int,data:array<string,mixed>} $b */
                        $out[] = $b;
                    }
                }
                return $out;
            }
        }

        // Build from raw rows
        $rows = self::rowsForPost($postId);

        $blocks = [];
        foreach ($rows as $i => $raw) {
            $b = Normalizer::normalizeBlock($raw, (int) $i);
            if ($b) {
                $blocks[] = $b;
            }
        }

        if (self::cachingEnabled()) {
            self::cacheSet(self::cacheKeyNormalized($postId), $blocks);
        }

        return $blocks;
    }

    /**
     * Resolve a post id from the current request
     *
     * Admin:
     * - `?post=123`
     * - `POST post_ID=123`
     *
     * Frontend:
     * - explicit `$fallbackPostId` if provided
     * - otherwise `get_the_ID()`
     */
    public static function postIdFromContext(int $fallbackPostId = 0): int
    {
        // Admin: explicit post override
        if (is_admin()) {
            if (isset($_GET['post'])) {
                $id = (int) $_GET['post'];
                if ($id > 0) return $id;
            }

            if (isset($_POST['post_ID'])) {
                $id = (int) $_POST['post_ID'];
                if ($id > 0) return $id;
            }
        }

        if ($fallbackPostId > 0) {
            return $fallbackPostId;
        }

        // Frontend/global fallback
        $id = function_exists('get_the_ID') ? (int) get_the_ID() : 0;
        return max($id, 0);
    }

    /**
     * Fetch Content Builder rows using the current request
     *
     * @return array{post_id:int, rows:list<array<string,mixed>>}
     */
    public static function rowsFromContext(int $fallbackPostId = 0): array
    {
        $postId = self::postIdFromContext($fallbackPostId);

        return [
            'post_id' => $postId,
            'rows'    => $postId > 0 ? self::rowsForPost($postId) : [],
        ];
    }

    private static function cachingEnabled(): bool
    {
        if (defined('ZAVYN_CB_CACHE') && ZAVYN_CB_CACHE) {
            return true;
        }

        return (bool) apply_filters('zavyn/content-builder/cache/enabled', false);
    }

    private static function cacheKeyNormalized(int $postId): string
    {
        return 'normalized:' . $postId . ':v1';
    }

    private static function cacheKeyRows(int $postId): string
    {
        return 'rows:' . $postId . ':v1';
    }

    private static function cacheGet(string $key): mixed
    {
        $found = false;
        $val = wp_cache_get($key, self::CACHE_GROUP, false, $found);

        if ($found) {
            self::$stats['hits']++;
            return $val;
        }

        self::$stats['misses']++;
        return null;
    }

    private static function cacheSet(string $key, mixed $value): void
    {
        wp_cache_set($key, $value, self::CACHE_GROUP);
        self::$stats['sets']++;
    }

    public static function invalidatePost(int $postId): void
    {
        if ($postId <= 0) return;

        wp_cache_delete(self::cacheKeyRows($postId), self::CACHE_GROUP);
        self::$stats['deletes']++;

        wp_cache_delete(self::cacheKeyNormalized($postId), self::CACHE_GROUP);
        self::$stats['deletes']++;
    }

    /** @var array{hits:int,misses:int,sets:int,deletes:int} */
    private static array $stats = [
        'hits'    => 0,
        'misses'  => 0,
        'sets'    => 0,
        'deletes' => 0,
    ];

    /** @return array{enabled:bool,hits:int,misses:int,sets:int,deletes:int} */
    public static function stats(): array
    {
        return [
            'enabled' => self::cachingEnabled(),
            'hits'    => self::$stats['hits'],
            'misses'  => self::$stats['misses'],
            'sets'    => self::$stats['sets'],
            'deletes' => self::$stats['deletes'],
        ];
    }

    public static function resetStats(): void
    {
        self::$stats = ['hits' => 0, 'misses' => 0, 'sets' => 0, 'deletes' => 0];
    }

    /**
     * Debug-only, check whether rows cache exists for post without incrementing stats
     *
     * @return array{
     *   enabled:bool,
     *   key:string,
     *   hit:bool,
     *   rows_count:int|null
     * }
     */
    public static function peekRowsCache(int $postId): array
    {
        if ($postId <= 0) {
            return [
                'enabled'    => self::cachingEnabled(),
                'key'        => '',
                'hit'        => false,
                'rows_count' => null,
            ];
        }

        $enabled = self::cachingEnabled();
        $key     = self::cacheKeyRows($postId);

        if (!$enabled) {
            return [
                'enabled'    => false,
                'key'        => $key,
                'hit'        => false,
                'rows_count' => null,
            ];
        }

        $found = false;
        $val = wp_cache_get($key, self::CACHE_GROUP, false, $found);

        $count = null;
        if ($found && is_array($val)) {
            $n = 0;
            foreach ($val as $row) {
                if (is_array($row)) $n++;
            }
            $count = $n;
        }

        return [
            'enabled'    => true,
            'key'        => $key,
            'hit'        => (bool) $found,
            'rows_count' => $found ? ($count ?? 0) : null,
        ];
    }

    /**
     * Debug-only: check whether normalized cache exists for post without incrementing stats.
     *
     * @return array{
     *   enabled:bool,
     *   key:string,
     *   hit:bool,
     *   blocks_count:int|null
     * }
     */
    public static function peekNormalizedCache(int $postId): array
    {
        if ($postId <= 0) {
            return [
                'enabled'      => self::cachingEnabled(),
                'key'          => '',
                'hit'          => false,
                'blocks_count' => null,
            ];
        }

        $enabled = self::cachingEnabled();
        $key     = self::cacheKeyNormalized($postId);

        if (!$enabled) {
            return [
                'enabled'      => false,
                'key'          => $key,
                'hit'          => false,
                'blocks_count' => null,
            ];
        }

        $found = false;
        $val = wp_cache_get($key, self::CACHE_GROUP, false, $found);

        $count = null;
        if ($found && is_array($val)) {
            $n = 0;
            foreach ($val as $b) {
                if (is_array($b)) $n++;
            }
            $count = $n;
        }

        return [
            'enabled'      => true,
            'key'          => $key,
            'hit'          => (bool) $found,
            'blocks_count' => $found ? ($count ?? 0) : null,
        ];
    }
}
