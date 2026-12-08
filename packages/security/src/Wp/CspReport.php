<?php
declare(strict_types=1);

namespace Zavyn\Security\Wp;

use WP_REST_Request;
use Zavyn\Core\Support\Hooks;
use Zavyn\Security\Package as SecurityPackage;

final class CspReport
{
    public static function register(Hooks $hooks): void
    {
        // rest_api_init passes no args
        $hooks->action(SecurityPackage::ID, 'rest_api_init', [self::class, 'routes'], 10, 0);
    }

    public static function routes(): void
    {
        register_rest_route('zavyn/v1', '/csp-report', [
            'methods'             => 'POST',
            'permission_callback' => '__return_true',
            'callback'            => [self::class, 'handle'],
        ]);
    }

    public static function handle(WP_REST_Request $request): \WP_Error|\WP_REST_Response|\WP_HTTP_Response
    {
        $ip  = LoginThrottle::ip(); // same zavyn/security/client_ip rule as the login throttle
        $key = 'zavyn_csp_rl_' . substr(hash('sha256', $ip), 0, 16);

        if (get_transient($key)) {
            return rest_ensure_response(['ok' => true]);
        }

        // Max 1 log per 5 seconds per IP
        set_transient($key, 1, 5);

        $payload = json_decode((string) $request->get_body(), true);
        $rep     = is_array($payload) ? ($payload['csp-report'] ?? $payload['report'] ?? null) : null;

        if (defined('WP_DEBUG') && WP_DEBUG && is_array($rep)) {
            $doc = self::logField($rep['document-uri'] ?? '');
            $vio = self::logField($rep['violated-directive'] ?? $rep['effective-directive'] ?? '');
            $blk = self::logField($rep['blocked-uri'] ?? '');

            error_log(sprintf('[Zavyn CSP] %s | %s | %s', $doc, $vio, $blk));
        }

        return rest_ensure_response(['ok' => true]);
    }

    /** Untrusted public input: no control characters (log line injection), bounded length. */
    private static function logField(mixed $value): string
    {
        $v = is_scalar($value) ? (string) $value : '';
        $v = (string) preg_replace('/[\x00-\x1F\x7F]+/', ' ', $v);
        return mb_substr($v, 0, 200);
    }
}
