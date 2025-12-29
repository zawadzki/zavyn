<?php
declare(strict_types=1);

namespace Zavyn\ContentBuilder\Render;

final class Export
{
    /**
     * Export normalized Content Builder blocks for a post
     *
     * @return array{
     *   v:int,
     *   post_id:int,
     *   blocks:list<array{layout:string,id:string,index:int,v:int,data:array<string,mixed>}>
     * }
     */
    public static function forPost(int $postId, bool $includeMeta = false): array
    {
        $rows = Source::rowsForPost($postId);

        $blocks = [];
        foreach ($rows as $i => $raw) {
            $b = Normalizer::normalizeBlock($raw, (int) $i);
            if (!$b) continue;

            if ($includeMeta) {
                $tpl = LayoutRegistry::template($b['layout']);
                if ($tpl !== '') {
                    $b['meta'] = ['template' => $tpl];
                }
            }

            $blocks[] = $b;
        }

        $payload = [
            'v'       => 1,
            'post_id' => $postId,
            'blocks'  => $blocks,
        ];

        // Ensure JSON-serializable
        if (defined('WP_DEBUG') && WP_DEBUG) {
            $errs = JsonPolicy::validate($payload);
            if ($errs !== []) {
                $payload['errors'] = $errs;
            }
        }

        return $payload;
    }
}
