<?php
// Self-test for License, the EDD provider (against scripts/stub-license-server.php) and Pro feature defaults.
// Run: php scripts/license-selftest.php (exit 1 on failure).
declare(strict_types=1);

namespace {
    // Minimal WordPress stubs: one option store, one filter per hook, and wp_remote_post over curl.
    $GLOBALS['zt_options'] = [];
    $GLOBALS['zt_filters'] = [];
    function get_option(string $name, mixed $default = false): mixed { return $GLOBALS['zt_options'][$name] ?? $default; }
    function update_option(string $name, mixed $value, mixed $autoload = null): bool { $GLOBALS['zt_options'][$name] = $value; return true; }
    function delete_option(string $name): bool { unset($GLOBALS['zt_options'][$name]); return true; }
    function home_url(): string { return 'https://site.test'; }
    $GLOBALS['zt_actions'] = [];
    $GLOBALS['zt_cron'] = [];
    function add_action(string $hook, callable $cb): void { $GLOBALS['zt_actions'][$hook] = $cb; }
    function wp_next_scheduled(string $hook): int|false { return $GLOBALS['zt_cron'][$hook]['at'] ?? false; }
    function wp_schedule_event(int $at, string $recurrence, string $hook): bool { $GLOBALS['zt_cron'][$hook] = ['at' => $at, 'every' => $recurrence]; return true; }
    function wp_clear_scheduled_hook(string $hook): void { unset($GLOBALS['zt_cron'][$hook]); }
    function apply_filters(string $hook, mixed $value, mixed ...$args): mixed
    {
        return isset($GLOBALS['zt_filters'][$hook]) ? ($GLOBALS['zt_filters'][$hook])($value, ...$args) : $value;
    }
    function is_wp_error(mixed $v): bool { return $v === 'wp_error'; }
    function wp_remote_retrieve_response_code(array $r): int { return $r['code']; }
    function wp_remote_retrieve_body(array $r): string { return $r['body']; }
    function wp_remote_post(string $url, array $args): array|string
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_POSTFIELDS => http_build_query($args['body']), CURLOPT_TIMEOUT => 5]);
        $body = curl_exec($ch);
        return $body === false ? 'wp_error' : ['code' => (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE), 'body' => (string) $body];
    }

    require __DIR__ . '/../packages/core/src/Services/Features.php';
    require __DIR__ . '/../packages/core/src/Services/LicenseProvider.php';
    require __DIR__ . '/../packages/core/src/Services/EddLicenseProvider.php';
    require __DIR__ . '/../packages/core/src/Services/License.php';
    require __DIR__ . '/../packages/security/src/Audit/AuditLog.php';
}

namespace ZavynSelfTest {
    use Zavyn\Core\Services\Features;
    use Zavyn\Core\Services\License;
    use Zavyn\Core\Services\LicenseProvider;
    use Zavyn\Security\Audit\AuditLog;

    $fail = 0;
    $check = static function (string $label, bool $ok) use (&$fail): void {
        echo ($ok ? 'ok   ' : 'FAIL ') . $label . PHP_EOL;
        $fail += $ok ? 0 : 1;
    };

    // Stub licence server on a free local port.
    $port = 0;
    $sock = stream_socket_server('tcp://127.0.0.1:0');
    $port = (int) substr((string) stream_socket_get_name($sock, false), strrpos((string) stream_socket_get_name($sock, false), ':') + 1);
    fclose($sock);
    $server = proc_open([PHP_BINARY, '-S', "127.0.0.1:$port", __DIR__ . '/stub-license-server.php'], [1 => ['file', '/dev/null', 'w'], 2 => ['file', '/dev/null', 'w']], $pipes);
    register_shutdown_function(static fn() => proc_terminate($server));
    for ($i = 0; $i < 50 && !@fsockopen('127.0.0.1', $port); $i++) {
        usleep(100000);
    }
    $stubUrl = "http://127.0.0.1:$port/";
    $url = '';
    $GLOBALS['zt_filters']['zavyn/license/server_url'] = static function () use (&$url): string { return $url; };

    $GLOBALS['zt_filters']['zavyn/features/defaults'] = static fn(array $d): array => $d + [
        'free_flag' => true,
        'pro_flag'  => ['default' => true, 'requires_pro' => true],
        'pro_off'   => ['default' => false, 'requires_pro' => true],
        AuditLog::PRO_FEATURE => ['default' => true, 'requires_pro' => true], // as SecurityModule declares it
    ];

    $check('no key: not pro', License::isPro() === false);
    $check('no key: free feature allowed', License::allows('free_flag'));
    $check('no key: unknown feature allowed', License::allows('nope'));
    $check('no key: pro feature blocked', !License::allows('pro_flag'));
    $check('free: audit size clamped to 10..50', AuditLog::clampMax(200) === 50 && AuditLog::clampMax(1) === 10 && AuditLog::clampMax(30) === 30);
    $check('array default unwrapped by enabled()', Features::enabled('pro_flag') === true && Features::enabled('pro_off') === false);
    $check('array default unwrapped by value()', Features::value('pro_flag') === true);

    // No server URL: no Pro, whatever the key or stored state.
    $check('no server: activate reports no_server', License::activate('ABCD-1234-EFGH-5678')['status'] === License::NO_SERVER);
    $check('no server: well-formed key is not pro', !License::isPro());
    update_option(License::STATE_OPTION, ['status' => License::ACTIVE, 'key_hash' => hash('sha256', 'ABCD-1234-EFGH-5678'), 'ok_at' => time()]);
    $check('no server: forged active state is not pro', !License::isPro());

    $url = $stubUrl;
    $check('malformed key: invalid, not pro', License::activate('not a key')['status'] === License::INVALID && !License::isPro());
    $check('empty key: invalid, not pro', License::activate('')['status'] === License::INVALID && !License::isPro());

    $s = License::activate(' ABCD-1234-EFGH-5678 ');
    $check('valid key: active and pro', $s['status'] === License::ACTIVE && License::isPro() && License::allows('pro_flag'));
    $check('valid key: expiry stored, key trimmed', $s['expires'] === '2099-01-01 23:59:59' && License::key() === 'ABCD-1234-EFGH-5678');
    $check('pro: audit size clamped to 10..200', AuditLog::clampMax(200) === 200 && AuditLog::clampMax(500) === 200 && AuditLog::clampMax(1) === 10);
    $check('check keeps a valid key active', License::check()['status'] === License::ACTIVE && License::isPro());

    update_option(License::OPTION, 'WXYZ-1234-EFGH-5678');
    $check('key changed without activation: not pro', !License::isPro());
    update_option(License::OPTION, 'ABCD-1234-EFGH-5678');
    $check('original key back: pro again', License::isPro());

    // Offline grace.
    $url = 'http://127.0.0.1:1/';
    $s = License::check();
    $check('server down: verdict kept, error noted, still pro', $s['status'] === License::ACTIVE && $s['last_error'] === License::UNREACHABLE && License::isPro());
    $GLOBALS['zt_options'][License::STATE_OPTION]['ok_at'] = time() - License::GRACE + 60;
    $check('server down: pro inside 7-day grace', License::isPro());
    $GLOBALS['zt_options'][License::STATE_OPTION]['ok_at'] = time() - License::GRACE - 60;
    $check('server down: pro ends after 7-day grace', !License::isPro());
    $url = $stubUrl;
    $check('server back: check restores pro', License::check()['status'] === License::ACTIVE && License::isPro());
    $check('server answering 503 counts as unreachable', License::activate('DOWN-1234-EFGH-5678')['status'] === License::UNREACHABLE && !License::isPro());

    update_option(License::OPTION, 'MAINT-KEY');
    update_option(License::STATE_OPTION, ['status' => License::ACTIVE, 'key_hash' => hash('sha256', 'MAINT-KEY'), 'ok_at' => time()]);
    $s = License::check();
    $check('200 JSON without a licence answer counts as unreachable, pro kept', $s['status'] === License::ACTIVE && $s['last_error'] === License::UNREACHABLE && License::isPro());

    // Daily re-check.
    delete_option(License::STATE_OPTION);
    License::registerCron();
    $check('cron: nothing scheduled before activation', wp_next_scheduled(License::CRON) === false);
    License::activate('ABCD-1234-EFGH-5678');
    License::registerCron();
    $check('cron: daily check scheduled once activated', ($GLOBALS['zt_cron'][License::CRON]['every'] ?? '') === 'daily');
    $GLOBALS['zt_options'][License::STATE_OPTION]['ok_at'] = time() - License::GRACE - 60;
    ($GLOBALS['zt_actions'][License::CRON])();
    $check('cron: run re-checks and renews pro', License::isPro() && License::state()['ok_at'] >= time() - 5);
    License::deactivate();
    $check('cron: deactivate unschedules', wp_next_scheduled(License::CRON) === false);

    $check('expired key: expired, not pro', License::activate('EXPIRED-1234')['status'] === License::EXPIRED && !License::isPro());
    $check('site limit: site_limit, not pro', License::activate('FULL-1234-EFGH-5678')['status'] === License::SITE_LIMIT && !License::isPro());
    $check('disabled key: disabled, not pro', License::activate('DISABLED-1234')['status'] === License::DISABLED && !License::isPro());

    License::activate('ABCD-1234-EFGH-5678');
    $d = License::deactivate();
    $check('deactivate: provider confirms, state cleared, not pro', $d['status'] === License::INACTIVE && License::state() === [] && !License::isPro() && License::key() !== '');
    License::activate('ABCD-1234-EFGH-5678');
    $url = 'http://127.0.0.1:1/';
    $check('deactivate while offline: still stops pro', License::deactivate()['status'] === License::UNREACHABLE && !License::isPro());
    $url = $stubUrl;

    $check('pro gone: stored 200 shrinks to 50', AuditLog::clampMax(200) === 50);

    // Swappable provider: no URL, custom provider.
    $url = '';
    $GLOBALS['zt_filters']['zavyn/license/provider'] = static fn() => new class implements LicenseProvider {
        public function activate(string $key, string $siteUrl): array { return ['status' => License::ACTIVE]; }
        public function check(string $key, string $siteUrl): array { return ['status' => License::ACTIVE]; }
        public function deactivate(string $key, string $siteUrl): array { return ['status' => License::INACTIVE]; }
    };
    $check('custom provider via filter grants pro', License::activate('any')['status'] === License::ACTIVE && License::isPro());
    unset($GLOBALS['zt_filters']['zavyn/license/provider']);

    $GLOBALS['zt_filters']['zavyn/license/is_pro'] = static fn(bool $local, string $key): bool => false;
    $check('filter can revoke pro', !License::isPro() && !License::allows('pro_flag'));

    $GLOBALS['zt_filters']['zavyn/license/is_pro'] = static fn(bool $local, string $key): bool => true;
    $check('filter can grant pro', License::isPro() && License::allows('pro_flag'));

    exit($fail > 0 ? 1 : 0);
}
