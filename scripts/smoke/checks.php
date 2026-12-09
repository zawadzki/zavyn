<?php
// Live smoke checks against the wp-env site. Run by scripts/smoke.sh on the host: php scripts/smoke/checks.php
// Drives the site over HTTP as the admin and reads state with WP-CLI. Exits 1 when any check fails.
declare(strict_types=1);

require __DIR__ . '/lib.php';

@unlink(__DIR__ . '/.cookies');

// --- All four plugins boot -----------------------------------------------------------------------------------
$mods = wp("\$k = Zavyn\\Core\\Kernel::instance(); echo implode(',', array_keys(\$k->modules())) . '|' . implode(',', array_keys(\$k->disabledModules()));");
check('kernel boots security, admin-theme and content-builder with none disabled', (bool) preg_match('/^(?=.*security)(?=.*admin-theme)(?=.*content-builder)[^|]*\|$/', $mods), $mods);
// Composer install path: core found Composer's autoloader in wp-content/vendor, which maps every Zavyn namespace to
// the copies Composer installed in wp-content/plugins.
$composer = wp("\$l = require WP_CONTENT_DIR . '/vendor/composer/autoload_psr4.php'; echo ZAVYN_VENDOR_AUTOLOAD === WP_CONTENT_DIR . '/vendor/autoload.php' ? 'vendor' : ZAVYN_VENDOR_AUTOLOAD; foreach (['Core', 'Security', 'AdminTheme', 'ContentBuilder'] as \$ns) { echo '|', str_replace(WP_CONTENT_DIR, '', (string) (\$l['Zavyn\\\\' . \$ns . '\\\\'][0] ?? '')); }");
check('Composer autoloader from wp-content/vendor serves all four packages from wp-content/plugins', $composer === 'vendor|/plugins/zavyn-core/src|/plugins/zavyn-security/src|/plugins/zavyn-admin-theme/src|/plugins/zavyn-content-builder/src', $composer);
check('WordPress is the pinned version (7.2)', ($v = wp('echo get_bloginfo("version");')) === '7.2', $v);

// --- Login (also an audit event) ----------------------------------------------------------------------------
$form = http('/wp-login.php')['body'];
check('login form asks for a username while email login is off', str_contains($form, '>Username</label>') && !str_contains($form, 'Username or Email Address'));
$login = http('/wp-login.php', ['log' => 'admin', 'pwd' => 'password', 'testcookie' => '1', 'redirect_to' => SITE . '/wp-admin/']);
check('admin can log in', $login['code'] === 302 && str_contains($login['location'], '/wp-admin/'), "HTTP {$login['code']}");

// --- 1. First-run notice ------------------------------------------------------------------------------------
$dash = http('/wp-admin/')['body'];
check('setup notice shows on first run', str_contains($dash, 'Welcome to Zavyn.'));
$apply = href($dash, 'action=zavyn_setup&do=apply');
$r = http($apply);
check('Apply recommended hardening redirects with applied', str_contains($r['location'], 'zavyn_setup=applied'), $r['location']);
check('setup notice gone after Apply', !str_contains(http('/wp-admin/')['body'], 'Welcome to Zavyn.'));

wp("delete_option('zavyn_setup_done');");
$dash = http('/wp-admin/')['body'];
check('setup notice back after reset', str_contains($dash, 'Welcome to Zavyn.'));
http(href($dash, 'action=zavyn_setup&do=dismiss'));
check('setup notice gone after Dismiss', !str_contains(http('/wp-admin/')['body'], 'Welcome to Zavyn.'));
check('dismiss stored', wp("echo (int) get_option('zavyn_setup_done');") === '1');

// --- 2. Settings export (free) and import (Pro) -------------------------------------------------------------
setPro(false);
wp("update_option('zavyn_license_key', 'not-a-key');"); // present in the DB, must still never be exported
$page = http('/wp-admin/admin.php?page=zavyn')['body'];
check('settings page loads', str_contains($page, 'Export settings'));
check('admin theme: one accent picker for the dark theme, one for the light theme', substr_count($page, 'For dark background') === 1 && substr_count($page, 'For light background') === 1);
check('free: import form hidden', str_contains($page, 'Importing settings is a Zavyn Pro feature.') && !str_contains($page, 'name="zavyn_import"'));

$export = http(href($page, 'action=zavyn_settings_export'));
$json = json_decode($export['body'], true);
$names = array_keys($json['options'] ?? []);
check('export returns JSON with zavyn_security', ($json['zavyn_export'] ?? null) === 1 && in_array('zavyn_security', $names, true), substr($export['body'], 0, 200));
check('export excludes licence key and audit options', !array_filter($names, static fn(string $n): bool => $n === 'zavyn_license_key' || str_starts_with($n, 'zavyn_security_audit')), implode(',', $names));

setPro(true);
$page = http('/wp-admin/admin.php?page=zavyn')['body'];
preg_match('/name="_wpnonce" value="([^"]+)"/', substr($page, (int) strpos($page, 'zavyn_settings_import')), $m);
$nonce = $m[1] ?? '';
check('Pro: import form shown', $nonce !== '' && str_contains($page, 'name="zavyn_import"'));

$json['options']['zavyn_security']['headers'] = 0;
$file = __DIR__ . '/.import.json';
file_put_contents($file, json_encode($json));
$import = static fn(): array => http('/wp-admin/admin-post.php', [
    'action' => 'zavyn_settings_import',
    '_wpnonce' => $nonce,
    'zavyn_import' => new CURLFile($file, 'application/json', 'export.json'),
], ['Referer: ' . SITE . '/wp-admin/admin.php?page=zavyn']);
$r = $import();
check('Pro: import accepted', str_contains($r['location'], 'zavyn_import=ok'), $r['location']);
check('Pro: imported value saved', wp("echo (int) get_option('zavyn_security')['headers'];") === '0');

setPro(false);
$r = $import();
check('free: import refused', str_contains($r['location'], 'zavyn_import=pro'), $r['location']);
@unlink($file);

// --- 3. SVG uploads (REST /wp/v2/media, the sideload path) --------------------------------------------------
$rest = trim(http('/wp-admin/admin-ajax.php?action=rest-nonce')['body']);
$upload = static fn(string $name, string $svg): array => http('/wp-json/wp/v2/media', null, [
    'X-WP-Nonce: ' . $rest,
    'Content-Type: image/svg+xml',
    'Content-Disposition: attachment; filename="' . $name . '"',
], $svg);
$clean = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 10 10"><rect width="10" height="10" fill="red"/></svg>';
$evil = '<svg xmlns="http://www.w3.org/2000/svg" onload="alert(1)"><script>alert(2)</script><rect width="1" height="1"/></svg>';
$xxe = '<?xml version="1.0"?><!DOCTYPE svg [<!ENTITY x SYSTEM "file:///etc/passwd">]><svg xmlns="http://www.w3.org/2000/svg">&x;</svg>';

check('SVG refused while SVG uploads are off', $upload('off.svg', $clean)['code'] >= 400);

wp(SAVE . "update_option('zavyn_security', array_merge(get_option('zavyn_security'), ['svg_uploads' => 1, 'svg_allowed_users_csv' => '1']));");
$r = $upload('clean.svg', $clean);
check('clean SVG accepted', $r['code'] === 201, "HTTP {$r['code']} " . substr($r['body'], 0, 200));

$r = $upload('evil.svg', $evil);
$src = (string) (json_decode($r['body'], true)['source_url'] ?? '');
$stored = $src !== '' ? http($src)['body'] : '';
check('script-bearing SVG stored without script or handlers', $r['code'] === 201 && $stored !== '' && stripos($stored, '<script') === false && stripos($stored, 'onload') === false, "HTTP {$r['code']} " . substr($stored ?: $r['body'], 0, 200));

$r = $upload('xxe.svg', $xxe);
check('SVG with entity declarations rejected', $r['code'] >= 400, "HTTP {$r['code']}");

// --- 4. Audit log and Debug Panel ---------------------------------------------------------------------------
http('/wp-login.php', ['log' => 'admin', 'pwd' => 'wrong', 'testcookie' => '1']);
$types = wp("echo implode(',', array_column(Zavyn\\Security\\Audit\\AuditLog::recent(), 'type'));");
check('audit log has login_ok and login_failed rows', str_contains($types, 'login_ok') && str_contains($types, 'login_failed'), $types);

$debug = http('/wp-admin/tools.php?page=zavyn-debug');
check('Debug Panel loads', $debug['code'] === 200 && str_contains($debug['body'], 'Zavyn Debug') && !str_contains($debug['body'], 'critical error'), "HTTP {$debug['code']}");

// --- 5. Licence gate on audit history -----------------------------------------------------------------------
$setMax = SAVE . "update_option('zavyn_security', array_merge(get_option('zavyn_security'), ['audit_max' => 200, 'svg_allowed_users_csv' => '1'])); echo get_option('zavyn_security')['audit_max'];";
setPro(false);
check('free: audit_max clamped to 50', wp($setMax) === '50');
$rows = wp("for (\$i = 0; \$i < 60; \$i++) { Zavyn\\Security\\Audit\\AuditLog::add('blocked', ['i' => \$i]); } echo count(Zavyn\\Security\\Audit\\AuditLog::recent());");
check('free: 60 events keep at most 50', $rows === '50', $rows);
$status = setPro(true);
$max = wp($setMax);
check('Pro: audit_max 200 kept', $max === '200', "audit_max=$max, licence activation=$status");
setPro(false);

// --- 6. Remote licence activation (stub EDD server) ----------------------------------------------------------
$lic = 'Zavyn\\Core\\Services\\License';
check('valid key activates over HTTP and grants Pro', setPro(true) === 'active' && wp("echo (int) $lic::isPro();") === '1');
check('deactivate ends Pro', wp("$lic::deactivate(); echo (int) $lic::isPro();") === '0');
check('expired key does not grant Pro', wp("echo $lic::activate('EXPIRED-0001')['status'], (int) $lic::isPro();") === 'expired0');
check('well-formed key alone does not grant Pro', wp("update_option('zavyn_license_key', '" . PRO_KEY . "'); delete_option('zavyn_license_state'); echo (int) $lic::isPro();") === '0');
setPro(false);

// --- 7. Licence box on the settings page and the daily re-check ----------------------------------------------
$licenceForm = static function (?string $key, bool $deactivate = false): string {
    $page = http('/wp-admin/admin.php?page=zavyn')['body'];
    preg_match('/name="_wpnonce" value="([^"]+)"/', substr($page, (int) strpos($page, 'value="zavyn_license"')), $m);
    $post = ['action' => 'zavyn_license', '_wpnonce' => $m[1] ?? '', 'zavyn_license_key' => (string) $key];
    $post[$deactivate ? 'deactivate' : 'activate'] = '1';
    http('/wp-admin/admin-post.php', $post, ['Referer: ' . SITE . '/wp-admin/admin.php?page=zavyn']);
    return http('/wp-admin/admin.php?page=zavyn')['body'];
};
$page = http('/wp-admin/admin.php?page=zavyn')['body'];
check('licence box asks for a key', str_contains($page, 'Zavyn Pro licence') && str_contains($page, 'Enter your licence key'));
$page = $licenceForm('EXPIRED-0002');
check('licence box: expired key shows expired', str_contains($page, 'This licence has expired.') && wp("echo (int) $lic::isPro();") === '0');
// The update list WordPress built while the site was free (fresh, so a normal check would keep it for 12 hours).
wp("set_site_transient('update_plugins', (object) ['last_checked' => time(), 'response' => [], 'no_update' => []]);");
$page = $licenceForm(PRO_KEY);
check('licence box: valid key activates', str_contains($page, 'Active.') && wp("echo (int) $lic::isPro();") === '1');
check('licence box never prints the stored key', !str_contains($page, PRO_KEY) && str_contains($page, 'MNOP'));
// A normal (not forced) update check right after activation offers the store versions (T-73).
$fresh = wp("wp_update_plugins(); echo isset(get_site_transient('update_plugins')->response['zavyn-core/zavyn-core.php']) ? 'offered' : 'none';");
check('licence box: activation refreshes the update list, no 12-hour wait', $fresh === 'offered', $fresh);
check('daily licence re-check scheduled', wp("echo (int) (bool) wp_next_scheduled($lic::CRON);") === '1');
// --- 8. Pro update channel (all four packages are regular plugins) --------------------------------------------
// Saving the transient runs pre_set_site_transient_update_plugins without a call to wordpress.org.
// Prints one "plugin-file version package" line per offered update, or "none".
$offer = static fn(string $before = ''): string => wp($before . "delete_site_transient('zavyn_updates'); set_site_transient('update_plugins', (object) ['last_checked' => time(), 'response' => [], 'no_update' => []]); \$r = get_site_transient('update_plugins')->response; ksort(\$r); \$out = []; foreach (\$r as \$f => \$i) { \$out[] = \$f . ' ' . \$i->new_version . ' ' . \$i->package; } echo \$out ? implode(PHP_EOL, \$out) : 'none';");
$o = $offer();
$offered = [];
foreach (explode("\n", $o) as $line) {
    [$plugin, $version, $package] = array_pad(explode(' ', $line, 3), 3, '');
    $slug = dirname($plugin);
    if ($version === '9.9.0' && str_starts_with($package, SITE . "/?zavyn_package=$slug&") && !str_contains($package, PRO_KEY)) {
        $offered[] = $plugin;
    }
}
$all = ['zavyn-admin-theme/zavyn-admin-theme.php', 'zavyn-content-builder/zavyn-content-builder.php', 'zavyn-core/zavyn-core.php', 'zavyn-security/zavyn-security.php'];
check('updates: Pro site offered 9.9.0 for all four plugins, package URL without the licence key', $offered === $all, $o);
// What the upgrader does with that package: upgrader_pre_download fetches the zip from the store with the key.
$download = static fn(string $plugin, string $hookPlugin): string => wp("require_once ABSPATH . 'wp-admin/includes/file.php'; \$p = get_site_transient('update_plugins')->response['$plugin']->package; \$f = apply_filters('upgrader_pre_download', false, \$p, null, ['plugin' => '$hookPlugin']); echo is_string(\$f) ? file_get_contents(\$f) : (is_wp_error(\$f) ? \$f->get_error_code() : 'none');");
$d = $download('zavyn-core/zavyn-core.php', 'zavyn-core/zavyn-core.php');
check('updates: download fetches the package from the store server-side', $d === 'ZAVYN-STUB-ZIP zavyn-core', $d);
check('updates: token for another plugin refused', $download('zavyn-core/zavyn-core.php', 'zavyn-security/zavyn-security.php') === 'zavyn_package_plugin');
check('updates: server-less site gets no offer', $offer("add_filter('zavyn/license/server_url', '__return_empty_string'); ") === 'none');

$page = $licenceForm(null, true);
check('updates: free site gets no offer', $offer() === 'none');
check('licence box: Deactivate ends Pro and the schedule', !str_contains($page, 'name="deactivate"') && wp("echo (int) $lic::isPro(), (int) (bool) wp_next_scheduled($lic::CRON);") === '00');

// --- 8b. update_option outside wp-admin goes through the provider sanitizers (no SAVE prefix here) ------------
$raw = wp("update_option('zavyn_admin_theme', array_merge((array) get_option('zavyn_admin_theme', []), ['default_admin_footer' => 'CLI<script>alert(1)</script>'])); update_option('zavyn_security', array_merge((array) get_option('zavyn_security', []), ['audit_max' => '50abc'])); echo get_option('zavyn_admin_theme')['default_admin_footer'], '|', var_export(get_option('zavyn_security')['audit_max'], true);");
check('update_option from WP-CLI is sanitized (footer HTML, audit_max type)', str_starts_with($raw, 'CLI') && !str_contains($raw, '<script') && str_ends_with($raw, '|50'), $raw);

// --- 8c. Diagnostics bundle (Pro, Debug panel) -----------------------------------------------------------------
$debug = http('/wp-admin/tools.php?page=zavyn-debug')['body'];
$settings = http('/wp-admin/admin.php?page=zavyn')['body'];
check('diagnostics: free settings page shows the Pro line, not a download', str_contains($settings, 'Support diagnostics') && str_contains($settings, 'is a Pro feature') && !str_contains($settings, 'zavyn_diagnostics_export'));
check('diagnostics: free Debug panel offers no download', str_contains($debug, 'is a Pro feature') && !str_contains($debug, 'zavyn_diagnostics_export'));
setPro(true);
preg_match('#href="([^"]*action=zavyn_diagnostics_export[^"]*)"#', http('/wp-admin/tools.php?page=zavyn-debug')['body'], $m);
$link = html_entity_decode($m[1] ?? '');
$r = http($link);
$bundle = json_decode($r['body'], true);
check('diagnostics: Pro downloads one JSON bundle with versions, kernel, flags, settings and audit',
    $r['code'] === 200 && is_array($bundle) && ($bundle['versions']['wordpress'] ?? '') === '7.2' && isset($bundle['versions']['php'], $bundle['kernel']['statuses'], $bundle['flags']['enabled'], $bundle['settings']['security'], $bundle['audit'][0]) && ($bundle['licence']['status'] ?? '') === 'active',
    "HTTP {$r['code']} " . substr($r['body'], 0, 200));
$ips = array_unique(array_column((array) ($bundle['audit'] ?? []), 'ip'));
check('diagnostics: no licence key, key hash or IP address in the bundle', !str_contains($r['body'], PRO_KEY) && !str_contains($r['body'], hash('sha256', PRO_KEY)) && $ips === ['[redacted]'], implode(',', $ips));
check('diagnostics: Content Builder settings included; failed-login usernames not', isset($bundle['settings']['content-builder']) && !in_array(false, array_map(static fn(array $e): bool => ($e['type'] ?? '') !== 'login_failed' || $e['user'] === '[redacted]', (array) ($bundle['audit'] ?? [])), true));
$settings = http('/wp-admin/admin.php?page=zavyn')['body'];
check('diagnostics: Pro settings page offers the download too (production has no Debug panel)', str_contains($settings, 'Support diagnostics') && str_contains($settings, 'action=zavyn_diagnostics_export'));
check('diagnostics: download logged to the audit log', wp("echo Zavyn\\Security\\Audit\\AuditLog::recent(1)[0]['type'];") === 'diagnostics_exported');
setPro(false);
$r = http($link);
check('diagnostics: endpoint refuses a free site even with a valid nonce', $r['code'] === 403 && !str_contains($r['body'], 'zavyn_diagnostics'), "HTTP {$r['code']}");

// --- 8d. Layout library (Pro add-on): saved while Pro, kept after Pro ends (Secure Custom Fields) ------------------
setPro(true);
$rows = "[['acf_fc_layout' => 'content__faq', 'content__faq' => [['content__faq__question' => 'Smoke question?', 'content__faq__answer' => '<p>Smoke answer.</p>']]],"
    . " ['acf_fc_layout' => 'content__pricing', 'content__pricing' => [['content__pricing__name' => 'Smoke plan', 'content__pricing__price' => '9', 'content__pricing__features' => \"One\\nTwo\", 'content__pricing__link' => ['url' => 'https://store.test', 'title' => 'Buy', 'target' => '']]]],"
    . " ['acf_fc_layout' => 'content__cta', 'content__cta__heading' => 'Smoke CTA', 'content__cta__text' => 'Go', 'content__cta__link' => ['url' => '/contact', 'title' => 'Contact', 'target' => '']]]";
$pageId = wp(SAVE . "update_option('zavyn_content_builder', ['cb_enabled_post_types' => ['page'], 'cb_layouts_by_post_type' => ['page' => array_keys(Zavyn\\ContentBuilder\\Acf\\FieldGroups::getLayoutChoicesFromJson())]]); \$id = wp_insert_post(['post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Layout library', 'post_name' => 'layout-library', 'post_content' => '[content_builder]']) /* the shortcode shows the blocks on the page (admin.spec.mjs opens it) */; update_field('field_5ee6ab5b7f5de', $rows, \$id); echo \$id;");
$render = static fn(): string => wp("echo do_shortcode('[content_builder id=$pageId]');");
$rendered = static fn(string $html): bool => str_contains($html, 'Smoke question?') && str_contains($html, '"@type":"FAQPage"') && str_contains($html, '<li>Two</li>') && str_contains($html, 'l-cta__heading">Smoke CTA<');
$editor = static fn(): string => http("/wp-admin/post.php?post=$pageId&action=edit")['body'];

$html = $render();
check('layout library: Pro page renders FAQ (with FAQPage data), pricing table and call to action', $rendered($html), substr($html, 0, 300));
$edit = $editor();
check('layout library: Pro editor offers the three layouts in the add menu', str_contains($edit, 'data-layout="content__cta"') && !str_contains($edit, 'zavyn-layout-library-lock'));

setPro(false);
$html = $render();
check('layout library: after Pro ends, the saved blocks still render', $rendered($html), substr($html, 0, 300));
$edit = $editor();
// Saved rows are div.layout; ACF also prints one hidden div.layout.acf-clone template per layout.
$saved = preg_match_all('/<div[^>]*class="layout(?![^"]*acf-clone)[^"]*"[^>]*data-layout="content__(faq|pricing|cta)"/', $edit);
check('layout library: after Pro ends, the editor still shows the saved blocks', $saved === 3, "$saved of 3");
check('layout library: after Pro ends, the add menu hides the three layouts', (bool) preg_match('#<style id="zavyn-layout-library-lock">[^<]*a\[data-layout="content__faq"\][^<]*a\[data-layout="content__pricing"\][^<]*a\[data-layout="content__cta"\]#', $edit));
$kept = wp("\$v = get_field('field_5ee6ab5b7f5de', $pageId, false); update_field('field_5ee6ab5b7f5de', \$v, $pageId); echo implode(',', array_column((array) get_field('content_builder', $pageId), 'acf_fc_layout'));");
check('layout library: after Pro ends, saving the page keeps the blocks', $kept === 'content__faq,content__pricing,content__cta', $kept);

// --- 8e. A layout unticked for the post type keeps its saved blocks (T-32) -----------------------------------------
// The page above was saved with content__cta ticked. Untick it, then save the way the page editor does: ACF form data
// says the screen is a page edit screen, which is what made the old acf/load_field filter drop the layout.
wp(SAVE . "update_option('zavyn_content_builder', ['cb_enabled_post_types' => ['page'], 'cb_layouts_by_post_type' => ['page' => array_values(array_diff(array_keys(Zavyn\\ContentBuilder\\Acf\\FieldGroups::getLayoutChoicesFromJson()), ['content__cta']))]]);");
$kept = wp("acf_set_form_data('screen', ['post_type' => 'page']); \$_GET['post'] = $pageId; \$v = get_field('field_5ee6ab5b7f5de', $pageId, false); update_field('field_5ee6ab5b7f5de', \$v, $pageId); echo implode(',', (array) get_post_meta($pageId, 'content_builder', true));");
check('unticked layout: saving the page in the editor keeps the stored block', $kept === 'content__faq,content__pricing,content__cta', $kept);
$html = $render();
check('unticked layout: the saved block still renders', str_contains($html, 'l-cta__heading">Smoke CTA<'), substr($html, 0, 300));
$edit = $editor();
check('unticked layout: the editor still shows the saved block', preg_match_all('/<div[^>]*class="layout(?![^"]*acf-clone)[^"]*"[^>]*data-layout="content__cta"/', $edit) === 1);
check('unticked layout: the add menu does not offer it, ticked ones stay', (bool) preg_match('#<style id="zavyn-layout-unticked">[^<]*a\[data-layout="content__cta"\]#', $edit) && !preg_match('#<style id="zavyn-layout-unticked">[^<]*a\[data-layout="content__faq"\]#', $edit));
wp(SAVE . "update_option('zavyn_content_builder', ['cb_enabled_post_types' => ['page'], 'cb_layouts_by_post_type' => ['page' => array_keys(Zavyn\\ContentBuilder\\Acf\\FieldGroups::getLayoutChoicesFromJson())]]);");

// --- 9. Handover profile ---------------------------------------------------------------------------------------
setPro(true);
wp(SAVE . "update_option('zavyn_admin_theme', array_merge((array) get_option('zavyn_admin_theme', []), ['default_admin_footer' => 'Built by Agency']));");
$page = http('/wp-admin/admin.php?page=zavyn')['body'];
$profile = json_decode(http(href($page, 'action=zavyn_handover_export'))['body'], true);
$names = array_keys($profile['options'] ?? []);
sort($names);
check('handover export: branding and hardening only, with preset', ($profile['profile'] ?? '') === 'handover' && ($profile['hardening'] ?? '') === 'recommended' && $names === ['zavyn_admin_theme', 'zavyn_security'], implode(',', $names));
check('handover apply box says what the hardening changes', str_contains(substr($page, (int) strpos($page, 'z-handover')), 'disables login with an email address'));

// Client site state: different footer, a hardening toggle off, first-run notice not yet dismissed.
wp(SAVE . "update_option('zavyn_admin_theme', array_merge(get_option('zavyn_admin_theme'), ['default_admin_footer' => 'Client'])); update_option('zavyn_security', array_merge(get_option('zavyn_security'), ['headers' => 0, 'svg_allowed_users_csv' => '1'])); delete_option('zavyn_setup_done');");
$profile['options']['zavyn_admin_theme']['default_admin_footer'] = 'Built by Agency<script>alert(1)</script>';
$profile['options']['zavyn_security']['headers'] = 0;
file_put_contents($file, json_encode($profile));
preg_match('/name="_wpnonce" value="([^"]+)"/', substr($page, (int) strpos($page, 'value="zavyn_handover_apply"')), $m);
$applyProfile = static fn(): array => http('/wp-admin/admin-post.php', [
    'action' => 'zavyn_handover_apply',
    '_wpnonce' => $m[1] ?? '',
    'zavyn_handover' => new CURLFile($file, 'application/json', 'handover.json'),
], ['Referer: ' . SITE . '/wp-admin/admin.php?page=zavyn']);
$r = $applyProfile();
check('handover apply accepted for Pro', str_contains($r['location'], 'zavyn_handover=ok'), $r['location']);
$after = wp("echo get_option('zavyn_admin_theme')['default_admin_footer'], '|', get_option('zavyn_security')['headers'], '|', (int) get_option('zavyn_setup_done');");
check('handover apply: footer sanitized, recommended hardening on, setup done', $after === 'Built by Agency|1|1', $after);
$types = wp("echo implode(',', array_column(Zavyn\\Security\\Audit\\AuditLog::recent(5), 'type'));");
check('handover apply logged to the audit log', str_contains($types, 'handover_applied'), $types);
// Security inactive: the security section and the hardening are skipped, and the notice says so (M5 risk 6).
wp("deactivate_plugins('zavyn-security/zavyn-security.php');");
$r = $applyProfile();
$partial = http(substr($r['location'], (int) strpos($r['location'], '/wp-admin/')))['body'];
wp("activate_plugin('zavyn-security/zavyn-security.php');");
check('handover apply with Security inactive says partly applied and names it', str_contains($r['location'], 'zavyn_handover=partial') && str_contains($partial, 'notice-warning') && str_contains($partial, 'partly applied') && str_contains($partial, 'not active on this site: Zavyn Security') && !str_contains($partial, 'Handover profile applied.'), $r['location']);
setPro(false);
$r = $applyProfile();
check('handover apply refused for free', str_contains($r['location'], 'zavyn_handover=pro'), $r['location']);
@unlink($file);

// --- 10. Agency white-label ----------------------------------------------------------------------------------------
$branded = static fn(string $html): bool => str_contains($html, "wp-menu-name'>Zavyn<") && str_contains($html, 'https://zawdam.dev');
$whiteLabel = static fn(int $on): string => wp(SAVE . "update_option('zavyn_admin_theme', array_merge(get_option('zavyn_admin_theme'), ['white_label' => $on, 'white_label_name' => 'Agency Tools'])); delete_option('zavyn_setup_done');");
setPro(true);
$page = http('/wp-admin/admin.php?page=zavyn')['body'];
check('white-label off by default on Pro: branded', $branded($page));
check('default footer: no vendor text on the left, plugin name and version on the right', !str_contains($page, 'FCG APPS') && preg_match('/Zavyn Admin Theme \d/', $page) === 1);
$whiteLabel(1);
$page = http('/wp-admin/admin.php?page=zavyn')['body'];
check('white-label on (Pro): agency name in menu and header', str_contains($page, "wp-menu-name'>Agency Tools<") && str_contains($page, '<h1>Agency Tools</h1>'));
check('white-label on (Pro): no Zavyn menu, logo link, setup notice or footer credit', !$branded($page) && !str_contains($page, "wp-menu-name'>Zavyn<") && !str_contains($page, 'Welcome to Zavyn.') && !str_contains($page, 'Zavyn Admin Theme'));
check('white-label on (Pro): debug menu and admin bar renamed', str_contains($page, 'Agency Tools Debug') && str_contains($page, 'ab-label">Agency Tools<'));
// Visible text and labels of every Zavyn admin screen: no "Zavyn" left (class names, ids and scripts are not text).
$visible = static function (string $html): string {
    $html = (string) preg_replace('#<(script|style)\b.*?</\1>#is', '', $html);
    preg_match_all('#(?:aria-label|title|placeholder|alt)="([^"]*)"#i', $html, $attrs);
    return strip_tags($html) . ' ' . implode(' ', $attrs[1]);
};
foreach (['/wp-admin/admin.php?page=zavyn', '/wp-admin/admin.php?page=zavyn-audit', '/wp-admin/tools.php?page=zavyn-debug', '/wp-admin/index.php'] as $path) {
    $text = $visible(http($path)['body']);
    // PHP class and method names in the Debug panel tables (Zavyn\Security\..., enqueueZavynStyles) are code, not branding.
    preg_match_all('#.{0,40}(?<![A-Za-z\\\\])Zavyn(?![A-Za-z\\\\]).{0,40}#u', html_entity_decode($text), $hits);
    check("white-label on (Pro): no Zavyn in the visible text of $path", $hits[0] === [], implode(' | ', array_map('trim', $hits[0])));
}
check('white-label on (Pro): licence box keeps working under a neutral title', str_contains($page, '<h2>Licence</h2>') && str_contains($page, 'name="deactivate"'));
setPro(false);
check('white-label on but free: branded', $branded(http('/wp-admin/admin.php?page=zavyn')['body']));
$whiteLabel(0);
wp("update_option('zavyn_setup_done', 1);");

// --- 10b. Simplified menu by role (Agency: the stub store sells at price_id 1, an agency price in smoke-mu.php) -------
$roles = static fn(string $csv): string => wp(SAVE . "update_option('zavyn_admin_theme', array_merge(get_option('zavyn_admin_theme'), ['simplified_menu_roles' => '$csv'])); echo get_option('zavyn_admin_theme')['simplified_menu_roles'];");
$menus = static fn(string $html): array => [str_contains($html, "wp-menu-name'>Zavyn<"), str_contains($html, 'page=zavyn-debug'), str_contains($html, 'wp-admin-bar-zavyn-debug')];
setPro(true);
check('simplified menu: role list stored sanitized', $roles(' Administrator ,editor,') === 'administrator,editor');
check('simplified menu (Agency): an administrator listed sees no Zavyn, Debug or admin-bar entry', $menus(http('/wp-admin/')['body']) === [false, false, false]);
$direct = http('/wp-admin/admin.php?page=zavyn');
check('simplified menu: hidden, not blocked (the settings URL still opens)', $direct['code'] === 200 && str_contains($direct['body'], 'name="zavyn_security[headers]"'), "HTTP {$direct['code']}");
wp("update_option('zavyn_smoke_agency_price', '999');");
check('simplified menu: Pro without the agency price keeps every menu', $menus(http('/wp-admin/')['body']) === [true, true, true]);
wp("delete_option('zavyn_smoke_agency_price');");
$roles('');
setPro(false);

// --- 10c. Hardening report emails (Agency). Mail is captured with pre_wp_mail and never sent ----------------------
setPro(true);
$page = http('/wp-admin/admin.php?page=zavyn')['body'];
check('report: settings box shows the privacy note', str_contains($page, 'z-report') && str_contains($page, 'Nothing is sent to Zavyn') && str_contains($page, 'one To line'));
preg_match('/name="_wpnonce" value="([^"]+)"/', substr($page, (int) strpos($page, 'value="zavyn_report_save"')), $m);
$r = http('/wp-admin/admin-post.php', [
    'action' => 'zavyn_report_save', '_wpnonce' => $m[1] ?? '', 'report_enabled' => '1', 'report_frequency' => 'weekly',
    'report_recipients' => "owner@client.test, not-an-address\nowner@client.test",
], ['Referer: ' . SITE . '/wp-admin/admin.php?page=zavyn']);
$saved = wp("echo implode(',', get_option('zavyn_report')['recipients']), '|', (int) (bool) wp_next_scheduled('zavyn_report_send');");
check('report: enabled from the form, recipients sanitized, event scheduled', str_contains($r['location'], 'zavyn_report=saved') && $saved === 'owner@client.test|1', $saved);
wp("wp_clear_scheduled_hook('zavyn_report_send');");
check('report: a lost event is scheduled again on the next request', wp("echo (int) (bool) wp_next_scheduled('zavyn_report_send');") === '1');
$mail = json_decode(wp("add_filter('pre_wp_mail', static function (\$null, array \$atts): bool { echo wp_json_encode(\$atts); return true; }, 10, 2); do_action('zavyn_report_send');"), true);
$body = (string) ($mail['message'] ?? '');
check('report: cron event mails the report to the recipient', ($mail['to'] ?? null) === ['owner@client.test'] && str_contains($body, 'Hardening report for') && str_contains($body, "Last security events\n- "), substr($body, 0, 300));
check('report: body has no licence key, IP address or username', $body !== '' && !str_contains($body, PRO_KEY) && !preg_match('/\b\d{1,3}(\.\d{1,3}){3}\b|[0-9a-f]{0,4}:[0-9a-f]{0,4}:[0-9a-f:]+/i', $body) && !preg_match('/\badmin\b/', $body) && !str_contains($body, '@'), $body);
$e = wp("\$e = Zavyn\\Security\\Audit\\AuditLog::recent(1)[0]; echo \$e['type'], '|', wp_json_encode(\$e['meta']);");
check('report: audit event report_sent with the recipient count only', $e === 'report_sent|{"recipients":"1"}', $e);
check('report: turning it off clears the event', wp("update_option('zavyn_report', ['enabled' => 0]); echo (int) (bool) wp_next_scheduled('zavyn_report_send');") === '0');
setPro(false);

// --- 11. Pro upgrade link (checkout URL from zavyn/pro/checkout_url, set here through smoke-mu.php) ---------------
$upgrade = static fn(): bool => str_contains(http('/wp-admin/admin.php?page=zavyn')['body'], 'href="https://store.test/zavyn-pro"');
check('upgrade link hidden when no checkout URL is set', !$upgrade() && !str_contains(http('/wp-admin/admin.php?page=zavyn')['body'], 'Get Zavyn Pro'));
wp("update_option('zavyn_smoke_checkout_url', 'https://store.test/zavyn-pro');");
check('upgrade link shown on a free site', $upgrade());
setPro(true);
check('upgrade link hidden on Pro', !$upgrade());
setPro(false);
wp("delete_option('zavyn_smoke_checkout_url');");

// --- 12. Audit log page on a production site (WP_ENV=production through smoke-mu.php) ----------------------------
wp("update_option('zavyn_smoke_env', 'production');");
$auditRows = static fn(string $html): int => substr_count(substr($html, (int) strpos($html, '<tbody>')), '<tr>');
$page = http('/wp-admin/admin.php?page=zavyn')['body'];
check('production: Security tab links to the audit log', str_contains($page, 'page=zavyn-audit') && str_contains($page, 'View the audit log'));
$debug = http('/wp-admin/tools.php?page=zavyn-debug');
check('production: Debug panel is not offered', $debug['code'] !== 200 || !str_contains($debug['body'], 'z-debug'));
$audit = http('/wp-admin/admin.php?page=zavyn-audit');
check('production: audit log page loads with readable events', $audit['code'] === 200 && str_contains($audit['body'], '<h1>Audit log</h1>') && str_contains($audit['body'], 'Blocked request'), "HTTP {$audit['code']}");
check('production free: at most 50 events shown', $auditRows($audit['body']) === 50, (string) $auditRows($audit['body']));
setPro(true);
wp(SAVE . "update_option('zavyn_security', array_merge(get_option('zavyn_security'), ['audit_max' => 200, 'svg_allowed_users_csv' => '1'])); for (\$i = 0; \$i < 70; \$i++) { Zavyn\\Security\\Audit\\AuditLog::add('blocked', ['i' => \$i]); }");
$n = $auditRows(http('/wp-admin/admin.php?page=zavyn-audit')['body']);
check('production Pro: longer history shown', $n > 50 && $n <= 200, (string) $n);
setPro(false);
$n = $auditRows(http('/wp-admin/admin.php?page=zavyn-audit')['body']);
check('production: back to free shows 50 again', $n === 50, (string) $n);
wp("delete_option('zavyn_smoke_env');");

// --- 13. Milestone 1 carry-overs (T-18) ------------------------------------------------------------------------
$guest = static function (string $path): array { // a visitor: no session cookies
    $ch = curl_init(SITE . $path);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 60]);
    $body = (string) curl_exec($ch);
    return ['code' => (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE), 'body' => $body];
};
check('user enumeration: no users sitemap', !str_contains($guest('/wp-sitemap.xml')['body'], 'wp-sitemap-users') && $guest('/wp-sitemap-users-1.xml')['code'] === 404);
$embed = json_decode($guest('/wp-json/oembed/1.0/embed?url=' . rawurlencode(SITE . '/?p=1'))['body'], true);
check('user enumeration: oEmbed has no author name or URL', is_array($embed) && isset($embed['title']) && !isset($embed['author_name']) && !isset($embed['author_url']), json_encode($embed));

$len = wp("Zavyn\\Security\\Audit\\AuditLog::add('blocked', ['user' => str_repeat('u', 500), 'uri' => '/' . str_repeat('x', 2000)]); \$e = Zavyn\\Security\\Audit\\AuditLog::recent(1)[0]; echo strlen(\$e['user']), ',', strlen(\$e['uri']);");
check('audit: user and URI fields are length-capped', $len === '100,255', $len);

wp("update_option('zavyn_smoke_client_ip', '203.0.113.9');");
http('/wp-login.php', ['log' => 'admin', 'pwd' => 'wrong', 'testcookie' => '1']);
$ip = wp("echo Zavyn\\Security\\Audit\\AuditLog::recent(1)[0]['ip'];");
check('client IP filter: audit and throttle use zavyn/security/client_ip', $ip === '203.0.113.9', $ip);
wp("delete_option('zavyn_smoke_client_ip'); global \$wpdb; \$wpdb->query(\"DELETE FROM {\$wpdb->options} WHERE option_name LIKE '\\\\_transient%zavyn\\\\_login%'\");");

// Global per-IP cap: 3 known users x 7 failures stays under the per-user limit (8) but reaches the IP cap (20).
wp("foreach (['smoke1', 'smoke2', 'smoke3'] as \$u) { if (!username_exists(\$u)) { wp_create_user(\$u, wp_generate_password(), \"\$u@example.test\"); } }");
foreach (['smoke1', 'smoke2', 'smoke3'] as $u) {
    for ($i = 0; $i < 7; $i++) {
        http('/wp-login.php', ['log' => $u, 'pwd' => 'wrong', 'testcookie' => '1']);
    }
}
$r = http('/wp-login.php', ['log' => 'admin', 'pwd' => 'password', 'testcookie' => '1']);
check('login throttle: IP locked after 20 failures across users, even for the right password', $r['code'] === 200 && str_contains($r['body'], 'Too many login attempts'), "HTTP {$r['code']}");
wp("global \$wpdb; \$wpdb->query(\"DELETE FROM {\$wpdb->options} WHERE option_name LIKE '\\\\_transient%zavyn\\\\_login%'\");");

// --- Demo import (scripts/demo/import-demo.php, mapped to wp-content/zavyn-demo) ----------------------------
/** @return array{int, string} exit status and output of the demo import */
$demo = static function (string $arg = ''): array {
    exec(WPENV . ' run cli wp eval-file wp-content/zavyn-demo/import-demo.php ' . $arg . ' 2>&1', $out, $status);
    return [$status, implode("\n", $out)];
};
$demoIds = static fn(): string => wp("echo implode(',', get_posts(['post_type' => 'page', 'post_status' => 'any', 'numberposts' => -1, 'meta_key' => '_zavyn_demo', 'fields' => 'ids'])), '|', count(get_posts(['post_type' => 'attachment', 'post_status' => 'inherit', 'numberposts' => -1, 'meta_key' => '_zavyn_demo']));");
setPro(true);
wp(SAVE . "update_option('zavyn_security', array_merge((array) get_option('zavyn_security', []), ['headers' => 0]));");
wp("delete_option('zavyn_content_builder');"); // a fresh site: Content Builder never configured
[$status, $out] = $demo();
check('demo import: runs with Pro and includes the Pro layouts', $status === 0 && str_contains($out, 'Pro layouts included'), $out);
[$pageIds, $images] = explode('|', $demoIds());
$cbState = wp("\$o = get_option('zavyn_content_builder'); echo in_array('page', \$o['cb_enabled_post_types'], true) ? 'on' : 'off', '|', count(\$o['cb_layouts_by_post_type']['page'] ?? []), '|', count(Zavyn\\ContentBuilder\\Acf\\FieldGroups::getLayoutChoicesFromJson());");
[$cbOn, $cbPage, $cbAll] = explode('|', $cbState);
$editScreen = http("/wp-admin/post.php?post=$pageIds&action=edit")['body'];
check('demo import: on a fresh site it enables pages with every layout, so the Add block menu hides none', $cbOn === 'on' && $cbPage === $cbAll && (int) $cbAll > 0 && str_contains($editScreen, 'data-layout="content__text"') && !str_contains($editScreen, 'zavyn-layout-unticked'), $cbState);
$url = wp("echo get_permalink($pageIds);");
$html = http($url)['body'];
check('demo import: the demo page renders on the front end with free and Pro layouts', str_contains($html, 'Zavyn Content Builder demo') && str_contains($html, 'l-accordion') && (bool) preg_match('#zavyn-demo[-0-9x]*\.png#', $html) && str_contains($html, '"@type":"FAQPage"') && str_contains($html, 'l-pricing') && str_contains($html, 'l-cta'), $url . ' ' . substr(strip_tags($html), 0, 200));
check('demo import: recommended hardening applied as a handover profile (sanitized, audit event)', wp("echo (int) get_option('zavyn_security')['headers'], '|', Zavyn\\Security\\Audit\\AuditLog::recent(1)[0]['type'];") === '1|handover_applied');
[$status] = $demo();
check('demo import: a re-run replaces its own page and image only', $status === 0 && count(explode(',', explode('|', $demoIds())[0])) === 1 && explode('|', $demoIds())[1] === $images && $images === '1', $demoIds());
$pageId = explode('|', $demoIds())[0];
wp("wp_update_post(['ID' => $pageId, 'post_title' => 'Edited by hand']); sleep(1);");
[$status, $out] = $demo();
check('demo import: refuses to replace a hand-edited demo page without the force argument', $status !== 0 && str_contains($out, 'was edited') && wp("echo get_the_title($pageId);") === 'Edited by hand', $out);
setPro(false);
[$status, $out] = $demo('force');
$html = http(wp("echo get_permalink(" . explode('|', $demoIds())[0] . ");"))['body'];
check('demo import: with force on a free site, the page is replaced and has a note instead of the Pro layouts', $status === 0 && str_contains($html, 'zavyn-demo-pro-note') && !str_contains($html, 'FAQPage') && !str_contains($html, 'l-pricing'), $out);

// --- PHP notices from Zavyn code during the run --------------------------------------------------------------
$log = wp("\$f = WP_CONTENT_DIR . '/debug.log'; if (is_file(\$f)) { foreach (file(\$f) as \$l) { if (stripos(\$l, 'zavyn') !== false) { echo \$l; } } }");
check('no PHP errors or notices from Zavyn in debug.log', $log === '', substr($log, 0, 600));

@unlink(__DIR__ . '/.cookies');
echo $fail > 0 ? "$fail smoke check(s) failed." . PHP_EOL : 'All smoke checks passed.' . PHP_EOL;
exit($fail > 0 ? 1 : 0);
