<?php
declare(strict_types=1);

namespace Zavyn\Core\Wp\Security;

use WP_Error;
use WP_REST_Request;

final class UserEnumeration
{
    public static function register(): void
    {
        // Stop canonical redirects that reveal author usernames
        add_filter('redirect_canonical', [self::class, 'blockAuthorQueryRedirect'], 10, 2);

        // Make author archives 404 for non-logged-in
        add_action('template_redirect', [self::class, 'maybeBlockAuthorArchive'], 1);

        // Block REST users endpoints for non-auth users (route-accurate)
        add_filter('rest_pre_dispatch', [self::class, 'blockUsersRoutes'], 10, 3);
    }

    public static function blockAuthorQueryRedirect($redirect_url, $requested_url)
    {
        if (!is_admin() && isset($_GET['author']) && is_numeric($_GET['author'])) {
            return false;
        }
        return $redirect_url;
    }

    public static function maybeBlockAuthorArchive(): void
    {
        if (is_admin() || is_user_logged_in()) {
            return;
        }

        if (is_author()) {
            global $wp_query;
            $wp_query->set_404();
            status_header(404);
            nocache_headers();
        }
    }

    public static function blockUsersRoutes($result, $server, WP_REST_Request $request)
    {
        if (is_user_logged_in()) {
            return $result;
        }

        $route = (string) $request->get_route();

        // ContentBuilder:
        // /wp/v2/users
        // /wp/v2/users/<id>
        // /wp/v2/users/me
        if (str_starts_with($route, '/wp/v2/users')) {
            return new WP_Error(
                'rest_forbidden',
                __('REST users endpoint is disabled.', 'zavyn-core'),
                ['status' => 403]
            );
        }

        return $result;
    }
}
