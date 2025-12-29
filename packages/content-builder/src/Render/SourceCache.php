<?php
declare(strict_types=1);

namespace Zavyn\ContentBuilder\Render;

final class SourceCache
{
    public static function register(): void
    {
        // On post save/update
        add_action('save_post', static function (int $postId): void {
            if ($postId > 0) {
                Source::invalidatePost($postId);
            }
        }, 20, 1);

        // ACF save hook
        add_action('acf/save_post', static function ($postId): void {
            $id = is_numeric($postId) ? (int) $postId : 0;
            if ($id > 0) {
                Source::invalidatePost($id);
            }
        }, 20, 1);
    }
}
