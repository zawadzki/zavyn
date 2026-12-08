<?php
// Smoke test only (wp-content/mu-plugins/00-smoke.php, loads before Zavyn): lets checks.php switch settings
// through options, since WP-CLI cannot add filters or constants to HTTP requests.

// zavyn_smoke_env = 'production' makes Zavyn see a production site (Environment reads WP_ENV, else WP_DEBUG).
$env = get_option('zavyn_smoke_env', '');
if (is_string($env) && $env !== '' && !defined('WP_ENV')) {
    define('WP_ENV', $env);
}

add_filter('zavyn/pro/checkout_url', static fn(): string => (string) get_option('zavyn_smoke_checkout_url', ''));

// zavyn_smoke_client_ip = an IP that Zavyn Security should treat as the visitor's (as a proxy setup would).
add_filter('zavyn/security/client_ip', static fn(string $ip): string => (string) get_option('zavyn_smoke_client_ip', '') ?: $ip);
