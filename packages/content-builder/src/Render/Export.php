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
        $blocks = Source::normalizedForPost($postId);

        // Attach meta per-request
        if ($includeMeta) {
            foreach ($blocks as $i => $b) {
                $tpl = LayoutRegistry::template((string) ($b['layout'] ?? ''));
                if ($tpl !== '') {
                    $b['meta'] = ['template' => $tpl];
                }
                $blocks[$i] = $b;
            }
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
