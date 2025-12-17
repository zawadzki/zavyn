<?php
declare(strict_types=1);

namespace Zavyn\Core\Wp\Security;

final class Headers
{
    public static function register(): void
    {
        add_action('send_headers', [self::class, 'send']);
    }

    public static function send(): void
    {
        // Only set if not already set by nginx/CDN
        header('X-Content-Type-Options: nosniff', true);

        header('Referrer-Policy: strict-origin-when-cross-origin', true);

        header('Permissions-Policy: camera=(), microphone=(), geolocation=()', true);

        if (
            is_admin()
            || wp_doing_ajax()
            || (defined('REST_REQUEST') && REST_REQUEST)
            || str_starts_with($_SERVER['REQUEST_URI'] ?? '', '/wp-login.php')
            || defined('WP_ENV') && WP_ENV !== 'production'
        ) {
            return;
        }

        $policy = implode('; ', [
            "default-src 'self'",
            "base-uri 'self'",
            "object-src 'none'",
            "frame-ancestors 'self'",

            // WP
            "script-src 'self' 'unsafe-inline' 'unsafe-eval'",

            // Google
            "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com",
            "font-src 'self' data: https://fonts.gstatic.com",

            // Gravatar
            "img-src 'self' data: blob: https://secure.gravatar.com",

            "connect-src 'self'",
        ]);

        // Report-only CSP
        header("Content-Security-Policy-Report-Only: {$policy}; report-uri /wp-json/zavyn/v1/csp-report", true);
    }
}
