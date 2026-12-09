<?php
// Stub EDD Software Licensing server for tests. Run: php -S 127.0.0.1:8899 scripts/stub-license-server.php
// Answers by key: *EXPIRED* expired, *FULL* no activations left, *DISABLED* disabled, *DOWN* HTTP 503,
// *MAINT* HTTP 200 JSON without a licence field,
// a well-formed key (XXXX-XXXX-XXXX-XXXX) valid, anything else invalid. No state is kept.
// price_id (EDD variable price) is 2 for a key containing AGCY, 1 otherwise.
// get_version answers 9.9.0 for any slug, with a package URL on this host for a valid key only.
// GET /package/<slug>.zip?license=<key> answers "ZAVYN-STUB-ZIP <slug>" for a valid key, HTTP 403 otherwise.
declare(strict_types=1);

$action = (string) ($_REQUEST['edd_action'] ?? '');
$key = strtoupper((string) ($_REQUEST['license'] ?? ''));

$verdict = match (true) {
    str_contains($key, 'DOWN')     => 'down',
    str_contains($key, 'EXPIRED')  => 'expired',
    str_contains($key, 'FULL')     => 'full',
    str_contains($key, 'DISABLED') => 'disabled',
    preg_match('/^[A-Z0-9]{4}(-[A-Z0-9]{4}){3}$/', $key) === 1 => 'valid',
    default                        => 'invalid',
};

if (preg_match('#^/package/([a-z0-9-]+)\.zip$#', (string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH), $m) === 1) {
    if ($verdict !== 'valid') {
        http_response_code(403);
        exit;
    }
    echo 'ZAVYN-STUB-ZIP ' . $m[1];
    exit;
}

if ($verdict === 'down') {
    http_response_code(503);
    exit;
}
if (str_contains($key, 'MAINT')) { // 200 JSON that is not a licence answer, like a maintenance or WAF page
    header('Content-Type: application/json');
    echo json_encode(['message' => 'Down for maintenance']);
    exit;
}

// The store price the licence was bought at: 2 for a key containing AGCY (the demo's Agency key), else 1.
$price = str_contains($key, 'AGCY') ? '2' : '1';
$expires = $verdict === 'expired' ? '2020-01-01 23:59:59' : '2099-01-01 23:59:59';

$body = match ($action) {
    'activate_license' => $verdict === 'valid'
        ? ['success' => true, 'license' => 'valid', 'expires' => $expires, 'license_limit' => 1, 'site_count' => 1, 'activations_left' => 0, 'price_id' => $price]
        : ['success' => false, 'license' => 'invalid', 'expires' => $expires, 'error' => [
            'expired' => 'expired', 'full' => 'no_activations_left', 'disabled' => 'disabled', 'invalid' => 'missing',
        ][$verdict]],
    'check_license' => ['success' => true, 'license' => [
        'valid' => 'valid', 'expired' => 'expired', 'full' => 'site_inactive', 'disabled' => 'disabled', 'invalid' => 'invalid',
    ][$verdict], 'expires' => $expires, 'price_id' => $price], // EDD sends the variable price the licence was bought at
    // Every plugin is at 9.9.0; the package is only offered to a valid licence, as EDD does.
    'get_version' => ['new_version' => '9.9.0', 'name' => (string) ($_REQUEST['item_name'] ?? ''), 'slug' => (string) ($_REQUEST['slug'] ?? ''),
        'homepage' => 'https://zavyn.test/', 'package' => $verdict === 'valid'
            ? 'http://' . ($_SERVER['HTTP_HOST'] ?? '127.0.0.1') . '/package/' . rawurlencode((string) ($_REQUEST['slug'] ?? '')) . '.zip'
            : ''],
    'deactivate_license' =>['success' => $verdict === 'valid', 'license' => $verdict === 'valid' ? 'deactivated' : 'failed'],
    default => null,
};

if ($body === null) {
    http_response_code(400);
    $body = ['success' => false, 'error' => 'unknown_action'];
}

header('Content-Type: application/json');
echo json_encode($body);
