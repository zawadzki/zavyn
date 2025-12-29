<?php
declare(strict_types=1);

namespace Zavyn\ContentBuilder\Render;

final class Source
{
    /**
     * Fetch raw flexible content rows for Content Builder
     *
     * @return list<array<string,mixed>>
     */
    public static function rowsForPost(int $postId): array
    {
        if ($postId <= 0) {
            return [];
        }

        if (!function_exists('get_field')) {
            return [];
        }

        /** @var mixed $rows */
        $rows = get_field('content_builder', $postId);

        if (!is_array($rows) || $rows === []) {
            return [];
        }

        $out = [];
        foreach ($rows as $row) {
            if (is_array($row)) {
                /** @var array<string,mixed> $row */
                $out[] = $row;
            }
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
}
