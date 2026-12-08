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

// The stub licence store runs on the Docker host (private address, port 8899), which download_url() refuses by default.
add_filter('http_request_host_is_external', static fn(bool $external, string $host): bool => $external || $host === 'host.docker.internal', 10, 2);
add_filter('http_allowed_safe_ports', static fn(array $ports): array => [...$ports, 8899]);

// zavyn_smoke_release = 1 while the plugin folders hold the release zips (checks-release.php): core must not see
// wp-content/vendor, as on a site without Composer.
if (get_option('zavyn_smoke_release')) {
    add_filter('zavyn/core/autoload_candidates', static fn(array $c): array => array_values(array_diff($c, [WP_CONTENT_DIR . '/vendor/autoload.php'])));
}
