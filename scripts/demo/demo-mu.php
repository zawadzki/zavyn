<?php
// Demo site only (wp-content/mu-plugins/00-demo.php, scripts/demo.sh): the settings a vendor's own store would supply,
// pointed at the stub licence server, and local mail capture. Not shipped in any zip.

// The vendor's Agency price: the stub store sells the demo Agency key (DEMO-AGCY-...) at price_id 2, every other key at 1.
add_filter('zavyn/license/agency_price_ids', static fn(): array => ['2']);

// The stub store runs on the Docker host (private address, port 8898), which download_url() refuses by default.
add_filter('http_request_host_is_external', static fn(bool $external, string $host): bool => $external || $host === 'host.docker.internal', 10, 2);
add_filter('http_allowed_safe_ports', static fn(array $ports): array => [...$ports, 8898]);

// No mail leaves the machine: each wp_mail() is written to wp-content/zavyn-mail/ (scripts/demo/mail/ on the host).
add_filter('pre_wp_mail', static function ($short, array $atts): bool {
    $dir = WP_CONTENT_DIR . '/zavyn-mail';
    $to = implode(', ', (array) $atts['to']);
    $file = $dir . '/' . gmdate('Ymd-His') . '-' . substr(md5(uniqid('', true)), 0, 6) . '.txt';
    file_put_contents($file, "To: $to\nSubject: {$atts['subject']}\n\n{$atts['message']}\n");
    return true;
}, 10, 2);
