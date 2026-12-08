<?php
// Self-test: XML-RPC rate limits and CSP report throttling key on the client IP rule (zavyn/security/client_ip),
// so visitors behind one proxy get their own buckets. Run: php scripts/client-ip-selftest.php (exit 1 on failure).
declare(strict_types=1);

namespace {
    const MINUTE_IN_SECONDS = 60;
    const XMLRPC_REQUEST = true;
    $GLOBALS['zt_filters'] = [];
    $GLOBALS['zt_transients'] = [];
    function apply_filters(string $hook, mixed $value, mixed ...$args): mixed
    {
        return isset($GLOBALS['zt_filters'][$hook]) ? ($GLOBALS['zt_filters'][$hook])($value, ...$args) : $value;
    }
    function get_option(string $name, mixed $default = false): mixed { return $name === 'zavyn_security' ? ['xmlrpc_harden' => 1] : $default; }
    function get_transient(string $k): mixed { return $GLOBALS['zt_transients'][$k] ?? false; }
    function set_transient(string $k, mixed $v, int $ttl = 0): bool { $GLOBALS['zt_transients'][$k] = $v; return true; }
    function delete_transient(string $k): bool { unset($GLOBALS['zt_transients'][$k]); return true; }
    function rest_ensure_response(mixed $r): \WP_REST_Response { return new \WP_REST_Response(); }
    class WP_Error {}
    class WP_User {}
    class WP_HTTP_Response {}
    class WP_REST_Response extends WP_HTTP_Response {}
    class WP_REST_Request { public function get_body(): string { return '{}'; } }

    require __DIR__ . '/../packages/security/src/Package.php';
    require __DIR__ . '/../packages/security/src/Admin/Settings/SecurityOptions.php';
    require __DIR__ . '/../packages/security/src/Wp/LoginThrottle.php';
    require __DIR__ . '/../packages/security/src/Wp/XmlRpcProtection.php';
    require __DIR__ . '/../packages/security/src/Wp/CspReport.php';
}

namespace ZavynSelfTest {
    use Zavyn\Security\Wp\CspReport;
    use Zavyn\Security\Wp\XmlRpcProtection;

    $fail = 0;
    $check = static function (string $label, bool $ok) use (&$fail): void {
        echo ($ok ? 'ok   ' : 'FAIL ') . $label . PHP_EOL;
        $fail += $ok ? 0 : 1;
    };

    /** Transient keys one request writes, as visitor $client arriving from $remote. */
    $keys = static function (string $remote, ?string $client, callable $request): array {
        $_SERVER['REMOTE_ADDR'] = $remote;
        $GLOBALS['zt_filters']['zavyn/security/client_ip'] = static fn(string $ip): string => $client ?? $ip;
        $GLOBALS['zt_transients'] = [];
        $request();
        return array_keys($GLOBALS['zt_transients']);
    };
    $xmlrpcFail = static fn() => XmlRpcProtection::limitXmlrpcAuth(new \WP_Error(), 'admin', 'wrong');
    $multicall = static fn() => XmlRpcProtection::protectMulticall('system.multicall', [[]], null);
    $csp = static fn() => CspReport::handle(new \WP_REST_Request());

    foreach (['XML-RPC auth limit' => $xmlrpcFail, 'XML-RPC multicall limit' => $multicall, 'CSP report throttle' => $csp] as $label => $request) {
        $a = $keys('10.0.0.1', '203.0.113.9', $request);
        $b = $keys('10.0.0.1', '198.51.100.7', $request);
        $check("$label: two visitors behind one proxy get separate buckets", count($a) === 1 && count($b) === 1 && $a !== $b);
        $check("$label: proxied visitor keyed like the same IP arriving directly", $a === $keys('203.0.113.9', null, $request));
        $check("$label: direct visitors keyed by REMOTE_ADDR", $keys('192.0.2.1', null, $request) !== $keys('192.0.2.2', null, $request));
        $check("$label: invalid filter value falls back to REMOTE_ADDR", $keys('192.0.2.1', 'not-an-ip', $request) === $keys('192.0.2.1', null, $request));
    }

    exit($fail > 0 ? 1 : 0);
}
