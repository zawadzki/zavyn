<?php
// Multisite smoke checks, run by scripts/smoke.sh last: it converts the wp-env site into a subdirectory network,
// network-activates Zavyn, adds a Pro and a free client site, and applies a handover profile to both from the
// network admin. smoke.sh removes the multisite constants again before the next run.
declare(strict_types=1);

require __DIR__ . '/lib.php';

/** Runs a WP-CLI command (not eval). Stops the run when it fails. */
function cli(string $args): string
{
    exec(WPENV . ' run cli wp ' . $args . ' 2>&1', $out, $status);
    if ($status !== 0) {
        fwrite(STDERR, "FAIL wp $args exited $status:\n" . implode("\n", $out) . PHP_EOL);
        exit(1);
    }
    return trim(implode("\n", preg_replace('/(ℹ|✔|✖) .*$/u', '', preg_grep('/^npm warn/', $out, PREG_GREP_INVERT))));
}

@unlink(__DIR__ . '/.cookies');
$evidence = __DIR__ . '/.login-evidence.txt'; // git-ignored
@unlink($evidence);

// Login loss (M3 risk 12, not reproduced in T-35 or T-43): on any failed check, save what would explain it, taken at
// the failure: the cookie jar, the status of /wp-admin/network/ (a 302 to wp-login.php means the session is gone)
// and the admin's session_tokens (expiry and login time per session).
$GLOBALS['onFail'] = static function (string $label) use ($evidence): void {
    $net = http('/wp-admin/network/');
    $tokens = wp('echo wp_json_encode(array_map(static fn($s) => array_intersect_key((array) $s, ["expiration" => 1, "login" => 1]), (array) (get_user_meta(1, "session_tokens", true) ?: [])));');
    file_put_contents($evidence, "== $label\n/wp-admin/network/: HTTP {$net['code']} {$net['location']}\nsession_tokens: $tokens\ncookies:\n"
        . (string) @file_get_contents(__DIR__ . '/.cookies') . "\n", FILE_APPEND);
    echo "     login evidence saved to scripts/smoke/.login-evidence.txt\n";
};

$login = static function (): void {
    http('/wp-login.php');
    $r = http('/wp-login.php', ['log' => 'admin', 'pwd' => 'password', 'testcookie' => '1', 'redirect_to' => SITE . '/wp-admin/network/']);
    check('multisite: network admin can log in', $r['code'] === 302, "HTTP {$r['code']}");
};
// ZAVYN_SMOKE_LOGIN_FIRST=1 replays the M3 order (log in straight after the conversion, then create the sites) and
// checks the network admin still answers 200 after each step.
$loginFirst = getenv('ZAVYN_SMOKE_LOGIN_FIRST') === '1';
$probe = static function (string $step) use ($loginFirst): void {
    if ($loginFirst) {
        $code = http('/wp-admin/network/')['code'];
        check("multisite: still logged in after $step", $code === 200, "HTTP $code");
    }
};

cli('core multisite-convert --title=Network');
if ($loginFirst) {
    $login();
}
// Sites first by default. One M3 run lost the session when logging in before the sites existed; T-35 and T-43 could
// not reproduce it, so this order is only a precaution.
cli('site create --slug=clientpro --title=ClientPro');
$probe('site create');
cli('site create --slug=clientfree --title=ClientFree');
cli('site create --slug=clientold --title=ClientOld');
cli('site archive ' . wp("echo get_id_from_blogname('clientold');"));
$probe('site archive');

// Zavyn is still active on the main site only (as smoke.sh left it): the network screen must refuse.
if (!$loginFirst) {
    $login();
}
$page = http('/wp-admin/network/settings.php?page=zavyn-network-handover')['body'];
check('multisite: screen refuses while Zavyn is active on the main site only', str_contains($page, 'Network-activate these plugins first') && !str_contains($page, 'name="zavyn_handover"'));

cli('plugin activate --network zavyn-core zavyn-security zavyn-admin-theme zavyn-content-builder');
$pro = SITE . '/clientpro/';
$free = SITE . '/clientfree/';
$ids = explode(',', wp("echo get_id_from_blogname('clientpro'), ',', get_id_from_blogname('clientfree');"));
check('multisite: network with two client sites', count($ids) === 2 && (int) $ids[0] > 1 && (int) $ids[1] > 1 && wp('echo (int) is_multisite();') === '1', implode(',', $ids));

// The licence is per site: only the Pro client activates one. Both clients start with their own footer.
$licence = wp("echo Zavyn\\Core\\Services\\License::activate('" . PRO_KEY . "')['status'];", $pro);
foreach ([$pro, $free] as $url) {
    wp(SAVE . "update_option('zavyn_admin_theme', array_merge((array) get_option('zavyn_admin_theme', []), ['default_admin_footer' => 'Client own footer'])); update_option('zavyn_security', array_merge((array) get_option('zavyn_security', []), ['headers' => 0]));", $url);
}
check('multisite: Pro client licence active, free client and main site without one', $licence === 'active' && wp('echo (int) Zavyn\\Core\\Services\\License::isPro();', $free) === '0' && wp('echo (int) Zavyn\\Core\\Services\\License::isPro();') === '0');

$page = http('/wp-admin/network/settings.php?page=zavyn-network-handover');
check('multisite: Network Admin → Settings → Handover profile lists the live sites, not the archived one', $page['code'] === 200 && str_contains($page['body'], 'name="sites[]" value="' . $ids[0] . '"') && str_contains($page['body'], 'name="sites[]" value="' . $ids[1] . '"') && !str_contains($page['body'], 'clientold'), "HTTP {$page['code']}");
check('multisite: the site list shows each site title with its address', str_contains($page['body'], 'ClientFree (localhost:8890/clientfree/)'));
preg_match('/name="_wpnonce" value="([^"]+)"/', $page['body'], $m);

$file = __DIR__ . '/.network-handover.json';
file_put_contents($file, json_encode(['zavyn_export' => 1, 'profile' => 'handover', 'hardening' => 'recommended', 'options' => [
    'zavyn_admin_theme' => ['default_admin_footer' => 'Built by Network Agency<script>alert(1)</script>'],
    'zavyn_security'    => ['headers' => 0, 'audit_max' => 500],
]]));
$post = static fn(): array => http('/wp-admin/network/edit.php?action=zavyn_network_handover', [
    '_wpnonce' => $m[1] ?? '',
    'sites[0]' => $ids[0],
    'sites[1]' => $ids[1],
    'zavyn_handover' => new CURLFile($file, 'application/json', 'handover.json'),
], ['Referer: ' . SITE . '/wp-admin/network/settings.php?page=zavyn-network-handover']);

// One module active on the main site only (not network): the handler refuses and changes nothing.
cli('plugin deactivate --network zavyn-security');
cli('plugin activate zavyn-security');
$r = $post();
check('multisite: handler refuses while a Zavyn plugin is not network-activated', str_contains($r['location'], 'zavyn_network_handover=network'), $r['location']);
check('multisite: nothing applied by the refused request', !str_contains(wp("echo (string) (get_option('zavyn_admin_theme')['default_admin_footer'] ?? '');", $pro), 'Network Agency'));
cli('plugin activate --network zavyn-security');

$r = $post();
@unlink($file);
check('multisite: redirect carries no site list', str_contains($r['location'], 'zavyn_network_handover=done') && !str_contains($r['location'], 'skipped='), $r['location']);
$notice = http($r['location'])['body'];
check('multisite: result notice says 1 applied and names the skipped site', str_contains($notice, 'Handover profile applied to 1 site.') && str_contains($notice, 'clientfree'));

$state = static fn(string $url): string => wp("echo get_option('zavyn_admin_theme')['default_admin_footer'], '|', get_option('zavyn_security')['headers'], '|', get_option('zavyn_security')['audit_max'], '|', (int) get_option('zavyn_setup_done'), '|', implode(',', array_column(Zavyn\\Security\\Audit\\AuditLog::recent(5), 'type'));", $url);
$p = $state($pro);
check('multisite: Pro client got the profile through its own sanitizers, hardening and audit event', str_starts_with($p, 'Built by Network Agency') && !str_contains($p, '<script') && str_contains($p, '|1|200|1|') && str_contains($p, 'handover_applied'), $p);
$f = $state($free);
check('multisite: free client untouched', str_starts_with($f, 'Client own footer|0|') && !str_contains($f, 'handover_applied'), $f);
check('multisite: main site untouched', !str_contains(wp("echo (string) (get_option('zavyn_admin_theme')['default_admin_footer'] ?? '');"), 'Network Agency'));

// Admin Theme active on the Pro client only (not network): it does not run in the network admin, so its section is
// skipped and named; the site counts as partly applied, not applied. Security still applies and logs the outcome.
wp(SAVE . "update_option('zavyn_admin_theme', array_merge((array) get_option('zavyn_admin_theme', []), ['default_admin_footer' => 'Client own footer'])); delete_option('zavyn_setup_done');", $pro);
cli('plugin deactivate --network zavyn-admin-theme');
cli('plugin activate zavyn-admin-theme --url=' . $pro);
file_put_contents($file, json_encode(['zavyn_export' => 1, 'profile' => 'handover', 'hardening' => 'recommended', 'options' => [
    'zavyn_admin_theme' => ['default_admin_footer' => 'Built by Network Agency'],
    'zavyn_security'    => ['headers' => 0, 'audit_max' => 500],
]]));
$r = http('/wp-admin/network/edit.php?action=zavyn_network_handover', [
    '_wpnonce' => $m[1] ?? '',
    'sites[0]' => $ids[0],
    'zavyn_handover' => new CURLFile($file, 'application/json', 'handover.json'),
], ['Referer: ' . SITE . '/wp-admin/network/settings.php?page=zavyn-network-handover']);
@unlink($file);
$notice = http($r['location'])['body'];
check('multisite: a section whose plugin is not network-activated is reported as skipped for that site', str_contains($notice, 'Partly applied') && str_contains($notice, 'ClientPro (localhost:8890/clientpro/) (Zavyn Admin Theme)'), $r['location']);
check('multisite: a partly applied site is not counted as applied', str_contains($notice, 'Handover profile applied to 0 sites.'));
$p = wp("\$e = Zavyn\\Security\\Audit\\AuditLog::recent(1)[0]; echo get_option('zavyn_admin_theme')['default_admin_footer'], '|', \$e['type'], '|', \$e['meta']['options'] ?? '', '|', \$e['meta']['skipped'] ?? '';", $pro);
check('multisite: skipped section left as it was, audit event names it', $p === 'Client own footer|handover_applied|zavyn_security|zavyn_admin_theme', $p);
$setup = wp("echo (int) get_option('zavyn_setup_done'), '|'; wp_set_current_user(1); Zavyn\\Core\\Admin\\Notices\\SetupNotice::render();", $pro);
check('multisite: a partly applied site is not marked set up and shows the first-run notice again', str_starts_with($setup, '0|') && str_contains($setup, 'z-setup-notice'), substr($setup, 0, 80));
cli('plugin deactivate zavyn-admin-theme --url=' . $pro);
cli('plugin activate --network zavyn-admin-theme');

// Agency on the main site (the stub's price 1 is an Agency price in smoke-mu.php): its saved profile library is
// listed on the network screen, and a saved profile applies to the chosen sites with its name in the audit event.
$libId = wp("echo Zavyn\\Core\\Services\\License::activate('" . PRO_KEY . "')['status'] === 'active' ? Zavyn\\Core\\Admin\\Settings\\Store\\HandoverLibrary::save('Network library profile', ['zavyn_export' => 1, 'profile' => 'handover', 'hardening' => 'recommended', 'options' => ['zavyn_admin_theme' => ['default_admin_footer' => 'Built from the library']]]) : 'no licence';");
$page = http('/wp-admin/network/settings.php?page=zavyn-network-handover')['body'];
check('multisite: network screen lists the profile saved on the main site', str_contains($page, 'name="library_profile"') && str_contains($page, 'value="' . $libId . '">Network library profile<'), $libId);
$r = http('/wp-admin/network/edit.php?action=zavyn_network_handover', ['_wpnonce' => $m[1] ?? '', 'sites[0]' => $ids[0], 'library_profile' => $libId], ['Referer: ' . SITE . '/wp-admin/network/settings.php?page=zavyn-network-handover']);
$p = wp("\$e = Zavyn\\Security\\Audit\\AuditLog::recent(1)[0]; echo get_option('zavyn_admin_theme')['default_admin_footer'], '|', \$e['type'], '|', \$e['meta']['profile'] ?? '';", $pro);
check('multisite: a saved profile from the library applies, audit event names it', str_contains($r['location'], 'zavyn_network_handover=done') && $p === 'Built from the library|handover_applied|Network library profile', $p);
wp('Zavyn\\Core\\Services\\License::deactivate();');
$page = http('/wp-admin/network/settings.php?page=zavyn-network-handover')['body'];
check('multisite: no Agency licence on the main site, no library on the network screen', !str_contains($page, 'library_profile') && str_contains($page, 'name="zavyn_handover" accept="application/json,.json" required'));

$r = http('/wp-admin/network/edit.php?action=zavyn_network_handover', ['_wpnonce' => 'bad', 'all_sites' => '1']);
check('multisite: apply without a valid nonce is refused', $r['code'] === 403 || str_contains($r['body'], 'link you followed has expired'), "HTTP {$r['code']}");

$log = wp("\$f = WP_CONTENT_DIR . '/debug.log'; if (is_file(\$f)) { foreach (file(\$f) as \$l) { if (stripos(\$l, 'zavyn') !== false) { echo \$l; } } }");
check('multisite: no PHP errors or notices from Zavyn in debug.log', $log === '', substr($log, 0, 600));

@unlink(__DIR__ . '/.cookies');
echo $fail > 0 ? "$fail multisite check(s) failed." . PHP_EOL : 'All multisite checks passed.' . PHP_EOL;
exit($fail > 0 ? 1 : 0);
