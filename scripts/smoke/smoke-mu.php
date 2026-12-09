<?php
// Smoke test only (wp-content/mu-plugins/00-smoke.php, loads before Zavyn): lets checks.php switch settings
// through options, since WP-CLI cannot add filters or constants to HTTP requests.

// zavyn_smoke_env = 'production' makes Zavyn see a production site (Environment reads WP_ENV, else WP_DEBUG).
$env = get_option('zavyn_smoke_env', '');
if (is_string($env) && $env !== '' && !defined('WP_ENV')) {
    define('WP_ENV', $env);
}

// zavyn_smoke_client_ip = an IP that Zavyn Security should treat as the visitor's (as a proxy setup would).
add_filter('zavyn/security/client_ip', static fn(string $ip): string => (string) get_option('zavyn_smoke_client_ip', '') ?: $ip);

// Privacy (T-81): every HTTP request WordPress makes while Zavyn code is on the call stack is written to the
// zavyn_smoke_http option, so checks.php fails the run when a Zavyn plugin calls out. Requests are not blocked.
add_filter('pre_http_request', static function ($pre, array $args, string $url) {
    foreach (debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS) as $frame) {
        if (preg_match('#/plugins/zavyn-[a-z-]+/#', (string) ($frame['file'] ?? ''))) {
            update_option('zavyn_smoke_http', [...(array) get_option('zavyn_smoke_http', []), $url . ' from ' . $frame['file'] . ':' . ($frame['line'] ?? 0)], false);
            break;
        }
    }
    return $pre;
}, 10, 3);

