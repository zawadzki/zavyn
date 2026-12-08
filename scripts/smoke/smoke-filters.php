<?php
// Smoke test only: lets checks.php set filters through options, since WP-CLI cannot add filters to HTTP requests.
add_filter('zavyn/pro/checkout_url', static fn(): string => (string) get_option('zavyn_smoke_checkout_url', ''));
