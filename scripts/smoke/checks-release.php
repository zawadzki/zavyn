<?php
// Release zip smoke checks, run by scripts/smoke.sh after it swapped the four plugin folders for the contents of the
// scripts/release.sh zips and set zavyn_smoke_release (smoke-mu.php then hides wp-content/vendor from core), the way
// a site without Composer runs Zavyn: each plugin autoloads from its own vendor/.
declare(strict_types=1);

require __DIR__ . '/lib.php';

@unlink(__DIR__ . '/.cookies');

$autoload = wp("echo str_replace(WP_CONTENT_DIR, '', ZAVYN_VENDOR_AUTOLOAD);");
check('release zips: core loads the autoloader shipped in its zip', $autoload === '/plugins/zavyn-core/vendor/autoload.php', $autoload);

$loaded = wp("echo implode(',', array_map(static fn(string \$f): string => str_replace(WP_CONTENT_DIR, '', \$f), array_values(array_filter(get_included_files(), static fn(string \$f): bool => str_ends_with(\$f, '/vendor/autoload.php')))));");
check('release zips: each plugin uses its own vendor/, never wp-content/vendor', $loaded !== '' && !str_contains($loaded, ',/vendor/') && !str_starts_with($loaded, '/vendor/')
    && count(array_filter(['zavyn-core', 'zavyn-security', 'zavyn-admin-theme', 'zavyn-content-builder'], static fn(string $s): bool => str_contains($loaded, "/plugins/$s/vendor/autoload.php"))) === 4, $loaded);

$mods = wp("\$k = Zavyn\\Core\\Kernel::instance(); echo implode(',', array_keys(\$k->modules())) . '|' . implode(',', array_keys(\$k->disabledModules()));");
check('release zips: kernel boots security, admin-theme and content-builder with none disabled', (bool) preg_match('/^(?=.*security)(?=.*admin-theme)(?=.*content-builder)[^|]*\|$/', $mods), $mods);

http('/wp-login.php');
http('/wp-login.php', ['log' => 'admin', 'pwd' => 'password', 'testcookie' => '1', 'redirect_to' => SITE . '/wp-admin/']);
$r = http('/wp-admin/admin.php?page=zavyn');
check('release zips: settings page loads without an autoload error', $r['code'] === 200 && str_contains($r['body'], 'Export settings') && !str_contains($r['body'], 'Composer autoload not found'), "HTTP {$r['code']}");

@unlink(__DIR__ . '/.cookies');
echo $fail > 0 ? "$fail release check(s) failed." . PHP_EOL : 'All release checks passed.' . PHP_EOL;
exit($fail > 0 ? 1 : 0);
