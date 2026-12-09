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
    function home_url(string $path = ''): string { return ($GLOBALS['zt_home'] ?? 'https://site.test') . $path; }
    function wp_salt(string $scheme = 'auth'): string { return 'selftest-auth-salt'; }
    function __(string $text, string $domain = ''): string { return $text; }
    class WP_Error { public function __construct(public string $code = '', public string $message = '') {} }
    // Fetches like WordPress would and returns the temp file path; remembers the URL it was given.
    function download_url(string $url): string|WP_Error
    {
        $GLOBALS['zt_downloads'][] = $url;
        $body = @file_get_contents($url);
        if ($body === false) {
            return new WP_Error('http_404', 'Forbidden');
        }
        $file = (string) tempnam(sys_get_temp_dir(), 'zt');
        file_put_contents($file, $body);
        return $file;
    }
    function esc_url_raw(string $url): string { return preg_match('#^https?://#i', $url) === 1 ? $url : ''; }
    $GLOBALS['zt_actions'] = [];
    $GLOBALS['zt_cron'] = [];
    function add_action(string $hook, callable $cb): void { $GLOBALS['zt_actions'][$hook] = $cb; }
    function wp_next_scheduled(string $hook): int|false { return $GLOBALS['zt_cron'][$hook]['at'] ?? false; }
    function wp_schedule_event(int $at, string $recurrence, string $hook): bool { $GLOBALS['zt_cron'][$hook] = ['at' => $at, 'every' => $recurrence]; return true; }
    function wp_clear_scheduled_hook(string $hook): void { unset($GLOBALS['zt_cron'][$hook]); }
    $GLOBALS['zt_transients'] = [];
    function get_site_transient(string $name): mixed { return $GLOBALS['zt_transients'][$name] ?? false; }
    function set_site_transient(string $name, mixed $value, int $ttl = 0): bool { $GLOBALS['zt_transients'][$name] = $value; $GLOBALS['zt_sets'] = ($GLOBALS['zt_sets'] ?? 0) + 1; return true; }
    function delete_site_transient(string $name): bool { unset($GLOBALS['zt_transients'][$name]); return true; }
    function wp_parse_url(string $url, int $component = -1): mixed { return parse_url($url, $component); }
    function add_query_arg(array $args, string $url): string { return $url . (str_contains($url, '?') ? '&' : '?') . implode('&', array_map(static fn($k, $v) => "$k=$v", array_keys($args), $args)); }
    // Three plugins: two Zavyn ones (manifest in their folder), one other.
    define('WP_PLUGIN_DIR', sys_get_temp_dir() . '/zavyn-selftest-plugins-' . getmypid());
    foreach (['zavyn-a', 'zavyn-b', 'other'] as $dir) {
        @mkdir(WP_PLUGIN_DIR . "/$dir", 0777, true);
    }
    touch(WP_PLUGIN_DIR . '/zavyn-a/zavyn.manifest.php');
    touch(WP_PLUGIN_DIR . '/zavyn-b/zavyn.manifest.php');
    register_shutdown_function(static fn() => exec('rm -rf ' . escapeshellarg(WP_PLUGIN_DIR)));
    function get_plugins(): array
    {
        return [
            'zavyn-a/zavyn-a.php' => ['Name' => 'Zavyn A', 'Version' => '1.0.0'],
            'zavyn-b/zavyn-b.php' => ['Name' => 'Zavyn B', 'Version' => '9.9.0'],
            'other/other.php'     => ['Name' => 'Other', 'Version' => '1.0.0'],
            'hello.php'           => ['Name' => 'Hello', 'Version' => '1.0.0'],
        ];
    }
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
    require __DIR__ . '/../packages/core/src/Services/Updates.php';
    require __DIR__ . '/../packages/security/src/Audit/AuditLog.php';
}

namespace ZavynSelfTest {
    use Zavyn\Core\Services\Features;
    use Zavyn\Core\Services\License;
    use Zavyn\Core\Services\LicenseProvider;
    use Zavyn\Core\Services\Updates;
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
    $check('valid key: store price_id kept (Agency tier)', $s['price_id'] === '1' && License::check()['price_id'] === '1');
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

    // Pro update channel.
    $prevDefaults = $GLOBALS['zt_filters']['zavyn/features/defaults'];
    $GLOBALS['zt_filters']['zavyn/features/defaults'] = static fn(array $d): array => $prevDefaults($d) + [Updates::PRO_FEATURE => ['default' => true, 'requires_pro' => true]];
    $inject = static function (): object {
        $GLOBALS['zt_transients'] = [];
        return Updates::inject((object) ['response' => [], 'no_update' => []]);
    };
    $t = $inject();
    $check('updates: free site gets no offer', $t->response === [] && $t->no_update === []);

    License::activate('ABCD-1234-EFGH-5678');
    $t = $inject();
    $a = $t->response['zavyn-a/zavyn-a.php'] ?? null;
    $check('updates: Pro site offered 9.9.0 for an older Zavyn plugin', $a !== null && $a->new_version === '9.9.0' && $a->slug === 'zavyn-a');
    $check('updates: package URL is a signed site URL without the key', $a !== null && str_starts_with($a->package, 'https://site.test/?zavyn_package=zavyn-a&') && !str_contains($a->package, 'ABCD') && Updates::verify($a->package) === 'zavyn-a');
    $check('updates: store URL (server-side only) carries key and site URL', str_contains(Updates::package($stubUrl . 'package/zavyn-a.zip'), 'license=ABCD-1234-EFGH-5678') && str_contains(Updates::package($stubUrl . 'package/zavyn-a.zip'), 'url=https%3A%2F%2Fsite.test'));

    // Download through upgrader_pre_download: token, plugin and licence checked, zip fetched with the key.
    $GLOBALS['zt_downloads'] = [];
    $zip = Updates::preDownload(false, $a->package, null, ['plugin' => 'zavyn-a/zavyn-a.php']);
    $check('download: valid token fetches the zip from the store server-side', is_string($zip) && file_get_contents($zip) === 'ZAVYN-STUB-ZIP zavyn-a' && str_contains($GLOBALS['zt_downloads'][0] ?? '', 'license=ABCD-1234-EFGH-5678'));
    $check('download: bulk update without hook plugin works', is_string(Updates::preDownload(false, $a->package, null, [])));
    $err = static fn(mixed $r): string => $r instanceof \WP_Error ? $r->code : 'no error';
    $check('download: expired token refused', $err(Updates::preDownload(false, Updates::signedUrl('zavyn-a', time() - Updates::TOKEN_TTL - 1), null, ['plugin' => 'zavyn-a/zavyn-a.php'])) === 'zavyn_package_token');
    $check('download: token too far in the future refused', Updates::verify(Updates::signedUrl('zavyn-a', time() + 60)) === '');
    $check('download: altered slug refused', $err(Updates::preDownload(false, str_replace('zavyn_package=zavyn-a', 'zavyn_package=zavyn-b', $a->package), null, [])) === 'zavyn_package_token');
    $check('download: token for another plugin refused', $err(Updates::preDownload(false, $a->package, null, ['plugin' => 'zavyn-b/zavyn-b.php'])) === 'zavyn_package_plugin');
    $check('download: token for a non-Zavyn plugin refused', $err(Updates::preDownload(false, Updates::signedUrl('other'), null, [])) === 'zavyn_package_plugin');
    $check('download: other packages left to WordPress', Updates::preDownload(false, 'https://downloads.wordpress.org/x.zip', null, []) === false && Updates::preDownload('done', $a->package, null, []) === 'done');
    $stale = (object) ['response' => ['zavyn-a/zavyn-a.php' => (object) ['slug' => 'zavyn-a', 'package' => Updates::signedUrl('zavyn-a', time() - 3600)]]];
    $GLOBALS['zt_home'] = 'https://sub.site.test/fr'; // another subsite, or a language plugin filtering home_url
    $check('download: URL signed under another home_url is still claimed', is_string(Updates::preDownload(false, $a->package, null, ['plugin' => 'zavyn-a/zavyn-a.php'])));
    $check('download: URL signed under another home_url is re-signed', Updates::verify(Updates::resign((object) ['response' => ['x' => (object) ['slug' => 'zavyn-a', 'package' => $a->package]]])->response['x']->package) === 'zavyn-a');
    unset($GLOBALS['zt_home']);
    $check('download: non-string package left to the next filter', Updates::preDownload(false, false, null, []) === false && Updates::preDownload(false, null, null, []) === false);
    $check('download: reading the transient re-signs stale package URLs', Updates::verify(Updates::resign($stale)->response['zavyn-a/zavyn-a.php']->package) === 'zavyn-a');
    $check('updates: current Zavyn plugin listed as up to date', isset($t->no_update['zavyn-b/zavyn-b.php']) && !isset($t->response['zavyn-b/zavyn-b.php']));
    $sets = $GLOBALS['zt_sets'];
    Updates::inject((object) ['response' => [], 'no_update' => []]);
    $check('updates: cached run does not save the cache again', $GLOBALS['zt_sets'] === $sets);
    $check('updates: other plugins untouched', !isset($t->response['other/other.php']) && !isset($t->no_update['other/other.php']) && !isset($t->response['hello.php']));
    $check('updates: package on another host dropped', Updates::package('https://evil.test/p.zip') === '' && Updates::package('') === '');

    $url = '';
    $t = $inject();
    $check('updates: no server URL, no offer', $t->response === [] && $t->no_update === []);
    $url = 'http://127.0.0.1:1/';
    $t = $inject();
    $check('updates: unreachable server, no offer', $t->response === [] && $t->no_update === []);
    $url = $stubUrl;
    License::deactivate();
    $check('download: valid token without a licence refused', $err(Updates::preDownload(false, Updates::signedUrl('zavyn-a'), null, [])) === 'zavyn_package_licence');

    // Swappable provider: no URL, custom provider.
    $url = '';
    $GLOBALS['zt_filters']['zavyn/license/provider'] = static fn() => new class implements LicenseProvider {
        public function activate(string $key, string $siteUrl): array { return ['status' => License::ACTIVE]; }
        public function check(string $key, string $siteUrl): array { return ['status' => License::ACTIVE]; }
        public function deactivate(string $key, string $siteUrl): array { return ['status' => License::INACTIVE]; }
        public function latest(string $key, string $siteUrl, string $slug, string $name): ?array { return null; }
    };
    $check('custom provider via filter grants pro', License::activate('any')['status'] === License::ACTIVE && License::isPro());

    // Upgrade link.
    $GLOBALS['zt_filters']['zavyn/pro/checkout_url'] = static fn(): string => 'https://store.test/pro';
    $check('upgrade link: hidden on Pro', License::upgradeUrl() === '');
    unset($GLOBALS['zt_filters']['zavyn/license/provider']);
    $check('upgrade link: shown on a free site when set', License::upgradeUrl() === 'https://store.test/pro');
    $GLOBALS['zt_filters']['zavyn/pro/checkout_url'] = static fn(): string => 'javascript:alert(1)';
    $check('upgrade link: non-http URL dropped', License::upgradeUrl() === '');
    unset($GLOBALS['zt_filters']['zavyn/pro/checkout_url']);
    $check('upgrade link: hidden when not set', License::upgradeUrl() === '');

    $GLOBALS['zt_filters']['zavyn/license/is_pro'] = static fn(bool $local, string $key): bool => false;
    $check('filter can revoke pro', !License::isPro() && !License::allows('pro_flag'));

    $GLOBALS['zt_filters']['zavyn/license/is_pro'] = static fn(bool $local, string $key): bool => true;
    $check('filter can grant pro', License::isPro() && License::allows('pro_flag'));

    exit($fail > 0 ? 1 : 0);
}
