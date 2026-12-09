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

// --- 2. Settings export and import ---------------------------------------------------------------------------
$page = http('/wp-admin/admin.php?page=zavyn')['body'];
check('settings page loads', str_contains($page, 'Export settings'));
check('admin theme: one accent picker for the dark theme, one for the light theme', substr_count($page, 'For dark background') === 1 && substr_count($page, 'For light background') === 1);

$export = http(href($page, 'action=zavyn_settings_export'));
$json = json_decode($export['body'], true);
$names = array_keys($json['options'] ?? []);
check('export returns JSON with zavyn_security', ($json['zavyn_export'] ?? null) === 1 && in_array('zavyn_security', $names, true), substr($export['body'], 0, 200));
check('export excludes audit options', !array_filter($names, static fn(string $n): bool => str_starts_with($n, 'zavyn_security_audit')), implode(',', $names));

preg_match('/name="_wpnonce" value="([^"]+)"/', substr($page, (int) strpos($page, 'zavyn_settings_import')), $m);
$nonce = $m[1] ?? '';
check('import form shown', $nonce !== '' && str_contains($page, 'name="zavyn_import"'));

$json['options']['zavyn_security']['headers'] = 0;
$file = __DIR__ . '/.import.json';
file_put_contents($file, json_encode($json));
$r = http('/wp-admin/admin-post.php', [
    'action' => 'zavyn_settings_import',
    '_wpnonce' => $nonce,
    'zavyn_import' => new CURLFile($file, 'application/json', 'export.json'),
], ['Referer: ' . SITE . '/wp-admin/admin.php?page=zavyn']);
check('import accepted', str_contains($r['location'], 'zavyn_import=ok'), $r['location']);
check('imported value saved', wp("echo (int) get_option('zavyn_security')['headers'];") === '0');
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

// --- 5. Audit history size (10 to 200) -----------------------------------------------------------------------
$setMax = SAVE . "update_option('zavyn_security', array_merge(get_option('zavyn_security'), ['audit_max' => 200, 'svg_allowed_users_csv' => '1'])); echo get_option('zavyn_security')['audit_max'];";
check('audit_max 200 kept', wp($setMax) === '200');
$rows = wp("for (\$i = 0; \$i < 210; \$i++) { Zavyn\\Security\\Audit\\AuditLog::add('blocked', ['i' => \$i]); } echo count(Zavyn\\Security\\Audit\\AuditLog::recent());");
check('210 events keep at most 200', $rows === '200', $rows);

// --- 8b. update_option outside wp-admin goes through the provider sanitizers (no SAVE prefix here) ------------
$raw = wp("update_option('zavyn_admin_theme', array_merge((array) get_option('zavyn_admin_theme', []), ['default_admin_footer' => 'CLI<script>alert(1)</script>'])); update_option('zavyn_security', array_merge((array) get_option('zavyn_security', []), ['audit_max' => '50abc'])); echo get_option('zavyn_admin_theme')['default_admin_footer'], '|', var_export(get_option('zavyn_security')['audit_max'], true);");
check('update_option from WP-CLI is sanitized (footer HTML, audit_max type)', str_starts_with($raw, 'CLI') && !str_contains($raw, '<script') && str_ends_with($raw, '|50'), $raw);

// --- 8c. Diagnostics bundle (settings page and Debug panel) ----------------------------------------------------
$settings = http('/wp-admin/admin.php?page=zavyn')['body'];
check('diagnostics: settings page offers the download (production has no Debug panel)', str_contains($settings, 'Support diagnostics') && str_contains($settings, 'action=zavyn_diagnostics_export'));
preg_match('#href="([^"]*action=zavyn_diagnostics_export[^"]*)"#', http('/wp-admin/tools.php?page=zavyn-debug')['body'], $m);
$link = html_entity_decode($m[1] ?? '');
$r = http($link);
$bundle = json_decode($r['body'], true);
check('diagnostics: Debug panel downloads one JSON bundle with versions, kernel, flags, settings and audit, no licence part',
    $r['code'] === 200 && is_array($bundle) && ($bundle['versions']['wordpress'] ?? '') === '7.2' && isset($bundle['versions']['php'], $bundle['kernel']['statuses'], $bundle['flags']['enabled'], $bundle['settings']['security'], $bundle['audit'][0]) && !isset($bundle['licence']),
    "HTTP {$r['code']} " . substr($r['body'], 0, 200));
$ips = array_unique(array_column((array) ($bundle['audit'] ?? []), 'ip'));
check('diagnostics: no IP address in the bundle', $ips === ['[redacted]'], implode(',', $ips));
check('diagnostics: Content Builder settings included; failed-login usernames not', isset($bundle['settings']['content-builder']) && !in_array(false, array_map(static fn(array $e): bool => ($e['type'] ?? '') !== 'login_failed' || $e['user'] === '[redacted]', (array) ($bundle['audit'] ?? [])), true));
check('diagnostics: download logged to the audit log', wp("echo Zavyn\\Security\\Audit\\AuditLog::recent(1)[0]['type'];") === 'diagnostics_exported');

// --- 8d. Layout library: FAQ, pricing table and call to action (Secure Custom Fields) ------------------------------
$rows = "[['acf_fc_layout' => 'content__faq', 'content__faq' => [['content__faq__question' => 'Smoke question?', 'content__faq__answer' => '<p>Smoke answer.</p>']]],"
    . " ['acf_fc_layout' => 'content__pricing', 'content__pricing' => [['content__pricing__name' => 'Smoke plan', 'content__pricing__price' => '9', 'content__pricing__features' => \"One\\nTwo\", 'content__pricing__link' => ['url' => 'https://store.test', 'title' => 'Buy', 'target' => '']]]],"
    . " ['acf_fc_layout' => 'content__cta', 'content__cta__heading' => 'Smoke CTA', 'content__cta__text' => 'Go', 'content__cta__link' => ['url' => '/contact', 'title' => 'Contact', 'target' => '']]]";
$pageId = wp(SAVE . "update_option('zavyn_content_builder', ['cb_enabled_post_types' => ['page'], 'cb_layouts_by_post_type' => ['page' => array_keys(Zavyn\\ContentBuilder\\Acf\\FieldGroups::getLayoutChoicesFromJson())]]); \$id = wp_insert_post(['post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Layout library', 'post_name' => 'layout-library', 'post_content' => '[content_builder]']) /* the shortcode shows the blocks on the page (admin.spec.mjs opens it) */; update_field('field_5ee6ab5b7f5de', $rows, \$id); echo \$id;");
$render = static fn(): string => wp("echo do_shortcode('[content_builder id=$pageId]');");
$rendered = static fn(string $html): bool => str_contains($html, 'Smoke question?') && str_contains($html, '"@type":"FAQPage"') && str_contains($html, '<li>Two</li>') && str_contains($html, 'l-cta__heading">Smoke CTA<');
$editor = static fn(): string => http("/wp-admin/post.php?post=$pageId&action=edit")['body'];

$html = $render();
check('layout library: page renders FAQ (with FAQPage data), pricing table and call to action', $rendered($html), substr($html, 0, 300));
$edit = $editor();
check('layout library: editor offers the three layouts in the add menu', str_contains($edit, 'data-layout="content__cta"') && !str_contains($edit, 'zavyn-layout-library-lock'));
// Saved rows are div.layout; ACF also prints one hidden div.layout.acf-clone template per layout.
$saved = preg_match_all('/<div[^>]*class="layout(?![^"]*acf-clone)[^"]*"[^>]*data-layout="content__(faq|pricing|cta)"/', $edit);
check('layout library: the editor shows the saved blocks', $saved === 3, "$saved of 3");
$kept = wp("\$v = get_field('field_5ee6ab5b7f5de', $pageId, false); update_field('field_5ee6ab5b7f5de', \$v, $pageId); echo implode(',', array_column((array) get_field('content_builder', $pageId), 'acf_fc_layout'));");
check('layout library: saving the page keeps the blocks', $kept === 'content__faq,content__pricing,content__cta', $kept);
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
check('handover apply accepted', str_contains($r['location'], 'zavyn_handover=ok'), $r['location']);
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
@unlink($file);

// --- 10. White-label ----------------------------------------------------------------------------------------------
$branded = static fn(string $html): bool => str_contains($html, "wp-menu-name'>Zavyn<") && str_contains($html, 'https://zawdam.dev');
$whiteLabel = static fn(int $on): string => wp(SAVE . "update_option('zavyn_admin_theme', array_merge(get_option('zavyn_admin_theme'), ['white_label' => $on, 'white_label_name' => 'Agency Tools'])); delete_option('zavyn_setup_done');");
$page = http('/wp-admin/admin.php?page=zavyn')['body'];
check('white-label off by default: branded', $branded($page));
check('footer: the configured text on the left (no other company name), plugin name and version on the right', str_contains($page, wp("echo esc_html(get_option('zavyn_admin_theme')['default_admin_footer'] ?? '');")) && preg_match('/Zavyn Admin Theme \d/', $page) === 1);
$whiteLabel(1);
$page = http('/wp-admin/admin.php?page=zavyn')['body'];
check('white-label on: agency name in menu and header', str_contains($page, "wp-menu-name'>Agency Tools<") && str_contains($page, '<h1>Agency Tools</h1>'));
check('white-label on: no Zavyn menu, logo link, setup notice or footer credit', !$branded($page) && !str_contains($page, "wp-menu-name'>Zavyn<") && !str_contains($page, 'Welcome to Zavyn.') && !str_contains($page, 'Zavyn Admin Theme'));
check('white-label on: debug menu and admin bar renamed', str_contains($page, 'Agency Tools Debug') && str_contains($page, 'ab-label">Agency Tools<'));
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
    check("white-label on: no Zavyn in the visible text of $path", $hits[0] === [], implode(' | ', array_map('trim', $hits[0])));
}
$whiteLabel(0);
check('white-label off again: branded', $branded(http('/wp-admin/admin.php?page=zavyn')['body']));
wp("update_option('zavyn_setup_done', 1);");

// --- 10b. Simplified menu by role ----------------------------------------------------------------------------------
$roles = static fn(string $csv): string => wp(SAVE . "update_option('zavyn_admin_theme', array_merge(get_option('zavyn_admin_theme'), ['simplified_menu_roles' => '$csv'])); echo get_option('zavyn_admin_theme')['simplified_menu_roles'];");
$menus = static fn(string $html): array => [str_contains($html, "wp-menu-name'>Zavyn<"), str_contains($html, 'page=zavyn-debug'), str_contains($html, 'wp-admin-bar-zavyn-debug')];
check('simplified menu: role list stored sanitized', $roles(' Administrator ,editor,') === 'administrator,editor');
check('simplified menu: an administrator listed sees no Zavyn, Debug or admin-bar entry', $menus(http('/wp-admin/')['body']) === [false, false, false]);
$direct = http('/wp-admin/admin.php?page=zavyn');
check('simplified menu: hidden, not blocked (the settings URL still opens)', $direct['code'] === 200 && str_contains($direct['body'], 'name="zavyn_security[headers]"'), "HTTP {$direct['code']}");
$roles('');
check('simplified menu: no roles listed, every menu back', $menus(http('/wp-admin/')['body']) === [true, true, true]);

// --- 10b2. Site care widget lists every Security switch, On or Off as set (walkthrough finding 8) -----------------
// Expected: each toggle on the Security tab with its stored state; seen: the widget's Hardening list.
// Limit XML-RPC methods is on by default since 0.1.4: turn it off here so an Off switch is in the list.
wp(SAVE . "\$o = get_option('zavyn_security'); update_option('zavyn_security', array_merge(\$o, ['xmlrpc_limited_mode' => 0, 'svg_allowed_users_csv' => implode(',', (array) (\$o['svg_allowed_users'] ?? []))]));");
$care = wp("\$want = []; foreach (Zavyn\\Security\\Admin\\Settings\\SecurityProvider::fields() as \$f) { if (\$f->type === 'toggle') { \$want[] = html_entity_decode(\$f->label, ENT_QUOTES) . ': ' . (Zavyn\\Security\\Admin\\Settings\\SecurityOptions::enabled(\$f->id) ? 'On' : 'Off'); } } wp_set_current_user(1); ob_start(); Zavyn\\Core\\Admin\\SiteCareWidget::render(); preg_match('#<h3>Hardening</h3><ul>(.*?)</ul>#s', ob_get_clean(), \$m); preg_match_all('#<li>(.*?)</li>#s', \$m[1] ?? '', \$li); \$seen = array_map(static fn(string \$s): string => html_entity_decode(strip_tags(\$s), ENT_QUOTES), \$li[1]); echo wp_json_encode([\$want, \$seen]);");
[$want, $seen] = json_decode($care, true) ?? [[], []];
check('site care: every Security switch is listed with the state it has', count($want) === 10 && $seen === $want && in_array('Limit XML-RPC methods: Off', $seen, true), $care);

// --- 10c. Hardening report emails. Mail is captured with pre_wp_mail and never sent ------------------------------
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
check('report: every Security switch is listed, the off ones as Off', substr_count($body, ': On') + substr_count($body, ': Off') === 10 && str_contains($body, '- Limit XML-RPC methods: Off'), substr($body, 0, 600));
check('report: body has no licence, IP address or username', $body !== '' && !str_contains($body, 'Licence') && !preg_match('/\b\d{1,3}(\.\d{1,3}){3}\b|[0-9a-f]{0,4}:[0-9a-f]{0,4}:[0-9a-f:]+/i', $body) && !preg_match('/\badmin\b/', $body) && !str_contains($body, '@'), $body);
$e = wp("\$e = Zavyn\\Security\\Audit\\AuditLog::recent(1)[0]; echo \$e['type'], '|', wp_json_encode(\$e['meta']);");
check('report: audit event report_sent with the recipient count only', $e === 'report_sent|{"recipients":"1"}', $e);
check('report: turning it off clears the event', wp("update_option('zavyn_report', ['enabled' => 0]); echo (int) (bool) wp_next_scheduled('zavyn_report_send');") === '0');

// --- 11. No licence box, store link or tier wording on the settings page (every tab is in the page) -----------
$page = http('/wp-admin/admin.php?page=zavyn')['body'];
$tiers = array_values(array_filter(['zavyn_license', 'Get Zavyn Pro', 'Zavyn Pro', '(Pro)', '(Agency)', 'Pro licence', 'Agency licence', 'Licence and tools'], static fn(string $w): bool => str_contains($page, $w)));
check('settings page: no licence box, upgrade link or Pro and Agency wording on any tab', $tiers === [], implode(', ', $tiers));

// --- 12. Audit log page on a production site (WP_ENV=production through smoke-mu.php) ----------------------------
wp("update_option('zavyn_smoke_env', 'production');");
$auditRows = static fn(string $html): int => substr_count(substr($html, (int) strpos($html, '<tbody>')), '<tr>');
$page = http('/wp-admin/admin.php?page=zavyn')['body'];
check('production: Security tab links to the audit log', str_contains($page, 'page=zavyn-audit') && str_contains($page, 'View the audit log'));
$debug = http('/wp-admin/tools.php?page=zavyn-debug');
check('production: Debug panel is not offered', $debug['code'] !== 200 || !str_contains($debug['body'], 'z-debug'));
$audit = http('/wp-admin/admin.php?page=zavyn-audit');
check('production: audit log page loads with readable events', $audit['code'] === 200 && str_contains($audit['body'], '<h1>Audit log</h1>') && str_contains($audit['body'], 'Blocked request'), "HTTP {$audit['code']}");
check('production: audit_max 50 shows 50 events', $auditRows($audit['body']) === 50, (string) $auditRows($audit['body']));
wp(SAVE . "update_option('zavyn_security', array_merge(get_option('zavyn_security'), ['audit_max' => 200, 'svg_allowed_users_csv' => '1'])); for (\$i = 0; \$i < 70; \$i++) { Zavyn\\Security\\Audit\\AuditLog::add('blocked', ['i' => \$i]); }");
$n = $auditRows(http('/wp-admin/admin.php?page=zavyn-audit')['body']);
check('production: audit_max 200 shows the longer history', $n > 50 && $n <= 200, (string) $n);
wp(SAVE . "update_option('zavyn_security', array_merge(get_option('zavyn_security'), ['audit_max' => 50, 'svg_allowed_users_csv' => '1']));");
$n = $auditRows(http('/wp-admin/admin.php?page=zavyn-audit')['body']);
check('production: audit_max 50 again shows 50', $n === 50, (string) $n);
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
wp(SAVE . "update_option('zavyn_security', array_merge((array) get_option('zavyn_security', []), ['headers' => 0]));");
wp("delete_option('zavyn_content_builder');"); // a fresh site: Content Builder never configured
[$status, $out] = $demo();
check('demo import: runs', $status === 0 && str_contains($out, 'Recommended hardening applied'), $out);
[$pageIds, $images] = explode('|', $demoIds());
$cbState = wp("\$o = get_option('zavyn_content_builder'); echo in_array('page', \$o['cb_enabled_post_types'], true) ? 'on' : 'off', '|', count(\$o['cb_layouts_by_post_type']['page'] ?? []), '|', count(Zavyn\\ContentBuilder\\Acf\\FieldGroups::getLayoutChoicesFromJson());");
[$cbOn, $cbPage, $cbAll] = explode('|', $cbState);
$editScreen = http("/wp-admin/post.php?post=$pageIds&action=edit")['body'];
check('demo import: on a fresh site it enables pages with every layout, so the Add block menu hides none', $cbOn === 'on' && $cbPage === $cbAll && (int) $cbAll > 0 && str_contains($editScreen, 'data-layout="content__text"') && !str_contains($editScreen, 'zavyn-layout-unticked'), $cbState);
$url = wp("echo get_permalink($pageIds);");
$html = http($url)['body'];
check('demo import: the demo page renders on the front end with every layout', str_contains($html, 'Zavyn Content Builder demo') && str_contains($html, 'l-accordion') && (bool) preg_match('#zavyn-demo[-0-9x]*\.png#', $html) && str_contains($html, '"@type":"FAQPage"') && str_contains($html, 'l-pricing') && str_contains($html, 'l-cta'), $url . ' ' . substr(strip_tags($html), 0, 200));
check('demo import: recommended hardening applied as a handover profile (sanitized, audit event)', wp("echo (int) get_option('zavyn_security')['headers'], '|', Zavyn\\Security\\Audit\\AuditLog::recent(1)[0]['type'];") === '1|handover_applied');
[$status] = $demo();
check('demo import: a re-run replaces its own page and image only', $status === 0 && count(explode(',', explode('|', $demoIds())[0])) === 1 && explode('|', $demoIds())[1] === $images && $images === '1', $demoIds());
$pageId = explode('|', $demoIds())[0];
wp("wp_update_post(['ID' => $pageId, 'post_title' => 'Edited by hand']); sleep(1);");
[$status, $out] = $demo();
check('demo import: refuses to replace a hand-edited demo page without the force argument', $status !== 0 && str_contains($out, 'was edited') && wp("echo get_the_title($pageId);") === 'Edited by hand', $out);
[$status, $out] = $demo('force');
check('demo import: with force, the hand-edited page is replaced', $status === 0 && wp("echo get_the_title(" . explode('|', $demoIds())[0] . ");") !== 'Edited by hand', $out);

// --- Privacy: no HTTP request from Zavyn code during the whole run (logged by smoke-mu.php) -------------------
$calls = wp("echo implode(PHP_EOL, (array) get_option('zavyn_smoke_http', []));");
check('privacy: no outbound HTTP request was made from Zavyn code during the run', $calls === '', $calls);
// The logger itself: a request from a file under a Zavyn plugin folder is recorded.
$probe = wp("\$f = WP_PLUGIN_DIR . '/zavyn-core/smoke-probe.php'; file_put_contents(\$f, '<?php wp_remote_get(\"http://127.0.0.1:9/zavyn-probe\", [\"timeout\" => 1]);'); include \$f; unlink(\$f); \$l = (array) get_option('zavyn_smoke_http', []); delete_option('zavyn_smoke_http'); echo count(\$l), '|', \$l[0] ?? '';");
check('privacy: the request logger notices a call from a Zavyn plugin file', str_starts_with($probe, '1|http://127.0.0.1:9/zavyn-probe from '), $probe);

// --- PHP notices from Zavyn code during the run --------------------------------------------------------------
$log = wp("\$f = WP_CONTENT_DIR . '/debug.log'; if (is_file(\$f)) { foreach (file(\$f) as \$l) { if (stripos(\$l, 'zavyn') !== false) { echo \$l; } } }");
check('no PHP errors or notices from Zavyn in debug.log', $log === '', substr($log, 0, 600));

@unlink(__DIR__ . '/.cookies');
echo $fail > 0 ? "$fail smoke check(s) failed." . PHP_EOL : 'All smoke checks passed.' . PHP_EOL;
exit($fail > 0 ? 1 : 0);
