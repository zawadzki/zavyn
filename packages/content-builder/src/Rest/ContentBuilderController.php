<?php
declare(strict_types=1);

namespace Zavyn\ContentBuilder\Rest;

use WP_REST_Request;
use WP_REST_Response;
use Zavyn\ContentBuilder\Render\Export;

final class ContentBuilderController
{
    public static function register(): void
    {
        add_action('rest_api_init', static function (): void {
            register_rest_route('zavyn/v1', '/content-builder/(?P<id>\d+)', [
                'methods'  => 'GET',
                'callback' => [self::class, 'handle'],
                'permission_callback' => [self::class, 'permission'],
                'args' => [
                    'id' => [
                        'validate_callback' => static fn($v) => is_numeric($v) && (int) $v > 0,
                    ],
                ],
            ]);
        });
    }

    public static function handle(WP_REST_Request $req): WP_REST_Response
    {
        $postId = (int) $req['id'];

        // 404 if missing
        if (!get_post($postId)) {
            return new WP_REST_Response(['message' => 'Not found'], 404);
        }

        $includeMeta = (string) $req->get_param('meta') === '1';
        $payload = Export::forPost($postId, $includeMeta);

        return new WP_REST_Response($payload, 200);
    }

    public static function permission(WP_REST_Request $req): bool
    {
        $postId = (int) $req['id'];
        $post   = get_post($postId);
        if (!$post) {
            return false;
        }

        // Public if published + viewable post type, and not password-protected (the blocks would bypass the password form)
        if ('publish' === get_post_status($postId) && is_post_type_viewable($post->post_type) && $post->post_password === '') {
            return true;
        }

        // Otherwise require edit capability
        return current_user_can('edit_post', $postId);
    }
}
