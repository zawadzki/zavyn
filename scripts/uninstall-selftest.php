<?php
// Self-test for the four packages/*/uninstall.php files: on a single site and on a two-site network, deleting every
// Zavyn plugin leaves no zavyn_ option, transient, network transient or cron event, and keeps everything else.
// WordPress is an in-memory stub. Run: php scripts/uninstall-selftest.php (exit 1 on failure).
declare(strict_types=1);

const WP_UNINSTALL_PLUGIN = 'selftest';

$GLOBALS['ms'] = false;
$GLOBALS['sites'] = []; // site ID => option name => value
$GLOBALS['site'] = 1;
$GLOBALS['sitemeta'] = []; // network options and site transients
$GLOBALS['cron'] = [];

function is_multisite(): bool { return $GLOBALS['ms']; }
function get_sites(array $args): array { return array_keys($GLOBALS['sites']); }
function switch_to_blog(int $id): void { $GLOBALS['stack'][] = $GLOBALS['site']; $GLOBALS['site'] = $id; $GLOBALS['wpdb']->options = "wp_{$id}_options"; }
function restore_current_blog(): void { $GLOBALS['site'] = array_pop($GLOBALS['stack']); $GLOBALS['wpdb']->options = "wp_{$GLOBALS['site']}_options"; }
function delete_option(string $name): void { unset($GLOBALS['sites'][$GLOBALS['site']][$name]); }
function delete_site_transient(string $name): void
{
    if ($GLOBALS['ms']) {
        unset($GLOBALS['sitemeta']["_site_transient_$name"], $GLOBALS['sitemeta']["_site_transient_timeout_$name"]);
    } else {
        delete_option("_site_transient_$name");
        delete_option("_site_transient_timeout_$name");
    }
}
function wp_clear_scheduled_hook(string $hook): void { unset($GLOBALS['cron'][$GLOBALS['site']][$hook]); }
function wp_cache_flush(): void {}

$GLOBALS['wpdb'] = new class {
    public string $options = 'wp_1_options';
    public string $sitemeta = 'wp_sitemeta';
    public function esc_like(string $s): string { return addcslashes($s, '_%\\'); }
    public function prepare(string $sql, string ...$args): string { return vsprintf(str_replace('%s', "'%s'", $sql), $args); }
    public function query(string $sql): void
    {
        preg_match('/DELETE FROM (\S+) WHERE/', $sql, $t);
        preg_match_all("/LIKE '((?:[^'\\\\]|\\\\.)*)'/", $sql, $m);
        // LIKE to regex: escaped characters literal, % any run, _ any one character.
        $res = array_map(static fn(string $like): string => '/^' . preg_replace_callback('/\\\\(.)|%|_|[^\\\\%_]+/', static fn($p) => isset($p[1]) && $p[1] !== '' ? preg_quote($p[1], '/') : ($p[0] === '%' ? '.*' : ($p[0] === '_' ? '.' : preg_quote($p[0], '/'))), $like) . '$/s', $m[1]);
        $table = &$GLOBALS['sitemeta'];
        if ($t[1] !== $this->sitemeta) {
            $table = &$GLOBALS['sites'][$GLOBALS['site']];
        }
        foreach (array_keys($table) as $key) {
            foreach ($res as $re) {
                if (preg_match($re, (string) $key)) {
                    unset($table[$key]);
                }
            }
        }
    }
};

/** What a used Zavyn site stores, plus options that are not Zavyn's. */
function seed(): array
{
    $o = ['blogname' => 'Site', 'zavyn_other_plugin_like' => 'keep', 'zavyn_securityx' => 'keep'];
    foreach (['zavyn_license_key', 'zavyn_license_state', 'zavyn_handover_library', 'zavyn_report', 'zavyn_setup_done', 'zavyn_features', 'zavyn_modules', 'zavyn_security', 'zavyn_admin_theme', 'zavyn_content_builder', 'zavyn_security_audit_seq', 'zavyn_security_audit_ev_1', 'zavyn_security_audit_ev_17'] as $name) {
        $o[$name] = 'x';
    }
    foreach (['zavyn_login_cnt_ab', 'zavyn_login_iplock_cd', 'zavyn_xmlrpc_auth_ef', 'zavyn_csp_rl_12'] as $t) {
        $o["_transient_$t"] = 1;
        $o["_transient_timeout_$t"] = 1;
    }
    $o['_transient_other'] = 1;
    return $o;
}

$fail = 0;
$check = static function (string $label, bool $ok, string $detail = '') use (&$fail): void {
    echo ($ok ? 'ok   ' : 'FAIL ') . $label . ($ok ? '' : " ($detail)") . PHP_EOL;
    $fail += $ok ? 0 : 1;
};
$uninstall = static function (): void {
    foreach (['core', 'security', 'admin-theme', 'content-builder'] as $pkg) {
        (static function (string $file): void { require $file; })(__DIR__ . "/../packages/$pkg/uninstall.php");
    }
};
$left = static function (): array {
    $all = [];
    foreach ($GLOBALS['sites'] as $id => $opts) {
        foreach (array_keys($opts) as $k) {
            $all[] = "$id:$k";
        }
    }
    foreach (array_keys($GLOBALS['sitemeta']) as $k) {
        $all[] = "network:$k";
    }
    foreach ($GLOBALS['cron'] as $id => $hooks) {
        foreach (array_keys($hooks) as $h) {
            $all[] = "$id:cron:$h";
        }
    }
    return $all;
};
$kept = ['blogname', 'zavyn_other_plugin_like', 'zavyn_securityx', '_transient_other'];

// Single site.
$GLOBALS['sites'] = [1 => seed() + ['_site_transient_zavyn_updates' => [], '_site_transient_timeout_zavyn_updates' => 1]];
$GLOBALS['cron'] = [1 => ['zavyn_license_check' => 1, 'zavyn_report_send' => 1, 'wp_version_check' => 1]];
$uninstall();
$expect = array_merge(array_map(static fn($k) => "1:$k", $kept), ['1:cron:wp_version_check']);
$check('single site: only non-Zavyn data left', $left() === $expect, implode(', ', array_diff($left(), $expect)));

// Legacy licence data (paid tiers before 1.0.0) on a site that has nothing else from Zavyn: all of it goes.
$GLOBALS['sites'] = [1 => ['blogname' => 'Site', 'zavyn_license_key' => 'ABCD-EFGH-IJKL-MNOP', 'zavyn_license_state' => ['status' => 'active'], '_site_transient_zavyn_updates' => [], '_site_transient_timeout_zavyn_updates' => 1]];
$GLOBALS['cron'] = [1 => ['zavyn_license_check' => 1]];
$uninstall();
$check('legacy: licence key, licence state, licence cron and store update cache removed', $left() === ['1:blogname'], implode(', ', $left()));

// Network with two sites.
$GLOBALS['ms'] = true;
$GLOBALS['sites'] = [1 => seed(), 2 => seed()];
$GLOBALS['sitemeta'] = ['site_name' => 'Net', '_site_transient_zavyn_updates' => [], '_site_transient_timeout_zavyn_updates' => 1, '_site_transient_zavyn_network_handover_1' => [], '_site_transient_timeout_zavyn_network_handover_1' => 1];
$GLOBALS['cron'] = [1 => ['zavyn_license_check' => 1], 2 => ['zavyn_license_check' => 1, 'zavyn_report_send' => 1]];
$uninstall();
$expect = array_merge(array_map(static fn($k) => "1:$k", $kept), array_map(static fn($k) => "2:$k", $kept), ['network:site_name']);
$check('network: every site and the network cleaned, other data kept', $left() === $expect, implode(', ', array_diff($left(), $expect)));
$check('network: back on the main site after the loop', $GLOBALS['site'] === 1);

// Without WP_UNINSTALL_PLUGIN the files stop at once (checked in a child process, since they exit).
$out = [];
exec(escapeshellarg(PHP_BINARY) . ' -r ' . escapeshellarg('function delete_option($n) { echo "deleted"; } require "' . __DIR__ . '/../packages/admin-theme/uninstall.php"; echo "not-stopped";'), $out);
$check('no WP_UNINSTALL_PLUGIN: nothing runs', implode('', $out) === '', implode('', $out));

echo $fail === 0 ? "uninstall self-test: all passed\n" : "uninstall self-test: $fail failed\n";
exit($fail === 0 ? 0 : 1);
