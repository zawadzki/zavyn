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

        // Drop the users sitemap (/wp-sitemap-users-1.xml lists every author's archive URL)
        $hooks->filter(SecurityPackage::ID, 'wp_sitemaps_add_provider', [self::class, 'removeUsersSitemap'], 10, 2);

        // oEmbed responses carry the author's display name and archive URL
        $hooks->filter(SecurityPackage::ID, 'oembed_response_data', [self::class, 'stripOembedAuthor'], 10, 1);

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

    public static function removeUsersSitemap(mixed $provider, string $name): mixed
    {
        return $name === 'users' ? false : $provider;
    }

    /** @param array<string,mixed> $data @return array<string,mixed> */
    public static function stripOembedAuthor(array $data): array
    {
        unset($data['author_name'], $data['author_url']);
        return $data;
    }

    public static function blockUsersRoutes(mixed $result, mixed $server, WP_REST_Request $request): mixed
    {
        if (is_user_logged_in()) {
            return $result;
        }

        $route = (string) $request->get_route();

        // Blocks /wp/v2/users, /users/<id>, /users/me. Case-insensitive because WP matches routes with /i;
        // ?rest_route= requests reach this filter with the same route, so they are covered too.
        if (preg_match('#^/+wp/v2/users(?:/|$)#i', $route) === 1) {
            return new WP_Error(
                'rest_forbidden',
                __('REST users endpoint is disabled.', SecurityPackage::TD),
                ['status' => 403]
            );
        }

        return $result;
    }
}
