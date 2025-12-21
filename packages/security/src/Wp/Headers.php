<?php
declare(strict_types=1);

namespace Zavyn\Security\Wp;

use Zavyn\Core\Support\Hooks;
use Zavyn\Security\Package as SecurityPackage;

final class Headers
{
    public static function register(Hooks $hooks): void
    {
        // send_headers passes no args
        $hooks->action(SecurityPackage::ID, 'send_headers', [self::class, 'send'], 10, 0);
    }

    public static function send(): void
    {
        // If anything already started output, don't touch headers.
        if (headers_sent()) {
            return;
        }

        // Always set these, but don't override if something upstream already set them.
        self::headerIfMissing('X-Content-Type-Options: nosniff');
        self::headerIfMissing('Referrer-Policy: strict-origin-when-cross-origin');
        self::headerIfMissing('Permissions-Policy: camera=(), microphone=(), geolocation=()');

        // Avoid CSP on admin / ajax / REST / login and on non-production envs.
        if (
            is_admin()
            || wp_doing_ajax()
            || (defined('REST_REQUEST') && REST_REQUEST)
        ) {
            return;
        }

        $uri = isset($_SERVER['REQUEST_URI']) ? (string) $_SERVER['REQUEST_URI'] : '';
        if ($uri !== '' && str_starts_with($uri, '/wp-login.php')) {
            return;
        }

        if (defined('WP_ENV') && WP_ENV !== 'production') {
            return;
        }

        // If another layer already sets CSP (nginx/CDN/plugin), don't add ours.
        if (self::hasHeader('content-security-policy') || self::hasHeader('content-security-policy-report-only')) {
            return;
        }

        $policy = implode('; ', [
            "default-src 'self'",
            "base-uri 'self'",
            "object-src 'none'",
            "frame-ancestors 'self'",

            // WP (report-only, so this is for telemetry not enforcement)
            "script-src 'self' 'unsafe-inline' 'unsafe-eval'",

            // Google Fonts
            "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com",
            "font-src 'self' data: https://fonts.gstatic.com",

            // Gravatar
            "img-src 'self' data: blob: https://secure.gravatar.com",

            "connect-src 'self'",
        ]);

        self::headerIfMissing(
            "Content-Security-Policy-Report-Only: {$policy}; report-uri /wp-json/zavyn/v1/csp-report"
        );
    }

    private static function headerIfMissing(string $headerLine): void
    {
        [$name] = explode(':', $headerLine, 2);
        $name = strtolower(trim($name));

        foreach (headers_list() as $h) {
            if (str_starts_with(strtolower($h), $name . ':')) {
                return;
            }
        }

        header($headerLine, true);
    }

    private static function hasHeader(string $name): bool
    {
        $name = strtolower(trim($name));

        foreach (headers_list() as $h) {
            if (str_starts_with(strtolower($h), $name . ':')) {
                return true;
            }
        }

        return false;
    }
}
