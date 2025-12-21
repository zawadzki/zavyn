<?php
declare(strict_types=1);

namespace Zavyn\Security\Wp;

use WP_Error;
use WP_REST_Request;
use Zavyn\Core\Support\Hooks;
use Zavyn\Security\Package as SecurityPackage;

final class UserEnumeration
{
    public static function register(Hooks $hooks): void
    {
        // Stop canonical redirects that reveal author usernames (/?author=1 -> /author/admin/)
        $hooks->filter(
            SecurityPackage::ID,
            'redirect_canonical',
            [self::class, 'blockAuthorQueryRedirect'],
            10,
            2
        );

        // Make author archives 404 for non-logged-in visitors
        $hooks->action(
            SecurityPackage::ID,
            'template_redirect',
            [self::class, 'maybeBlockAuthorArchive'],
            1,
            0
        );

        // Block REST users endpoints for non-auth users
        $hooks->filter(
            SecurityPackage::ID,
            'rest_pre_dispatch',
            [self::class, 'blockUsersRoutes'],
            10,
            3
        );
    }

    public static function blockAuthorQueryRedirect(mixed $redirectUrl, mixed $requestedUrl): mixed
    {
        if (is_admin()) {
            return $redirectUrl;
        }

        // Block only numeric author enumeration queries
        $author = $_GET['author'] ?? null;
        if (is_scalar($author) && preg_match('/^\d+$/', (string) $author)) {
            return false;
        }

        return $redirectUrl;
    }

    public static function maybeBlockAuthorArchive(): void
    {
        if (is_admin() || wp_doing_ajax() || (defined('REST_REQUEST') && REST_REQUEST)) {
            return;
        }

        if (is_user_logged_in()) {
            return;
        }

        if (is_author()) {
            global $wp_query;
            if (is_object($wp_query)) {
                $wp_query->set_404();
            }
            status_header(404);
            nocache_headers();
            // Let theme render 404 template naturally.
        }
    }

    public static function blockUsersRoutes(mixed $result, mixed $server, WP_REST_Request $request): mixed
    {
        if (is_user_logged_in()) {
            return $result;
        }

        $route = (string) $request->get_route();

        // Blocks:
        // /wp/v2/users
        // /wp/v2/users/<id>
        // /wp/v2/users/me
        if (str_starts_with($route, '/wp/v2/users')) {
            return new WP_Error(
                'rest_forbidden',
                __('REST users endpoint is disabled.', SecurityPackage::TD),
                ['status' => 403]
            );
        }

        return $result;
    }
}
