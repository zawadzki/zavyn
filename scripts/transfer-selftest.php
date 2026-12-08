<?php
// Self-test for site-specific keys in settings export/import. Run: php scripts/transfer-selftest.php (exit 1 on failure).
declare(strict_types=1);

require __DIR__ . '/../packages/core/src/Admin/Settings/Store/SettingsTransfer.php';

use Zavyn\Core\Admin\Settings\Store\SettingsTransfer;

$fail = 0;
$check = static function (string $label, bool $ok) use (&$fail): void {
    echo ($ok ? 'ok   ' : 'FAIL ') . $label . PHP_EOL;
    $fail += $ok ? 0 : 1;
};

$site = (new ReflectionMethod(SettingsTransfer::class, 'withSiteValues'))->getClosure(null);

$file = ['svg_uploads' => 1, 'svg_allowed_users' => [7, 8], 'svg_allowed_users_csv' => '7,8', 'headers' => 1];

$export = $site('zavyn_security', $file, []);
$check('export drops SVG user ids', !array_key_exists('svg_allowed_users', $export) && !array_key_exists('svg_allowed_users_csv', $export) && $export['headers'] === 1);

$import = $site('zavyn_security', $file, ['svg_allowed_users' => [2]]);
$check('import keeps target SVG users, drops file CSV', $import['svg_allowed_users'] === [2] && !array_key_exists('svg_allowed_users_csv', $import));

$theme = $site('zavyn_admin_theme', ['login_logo_id' => 99, 'default_avatar_id' => 98, 'accent' => '#000'], ['login_logo_id' => 5]);
$check('import keeps target logo, drops file avatar id', $theme['login_logo_id'] === 5 && !array_key_exists('default_avatar_id', $theme) && $theme['accent'] === '#000');

$other = $site('zavyn_content_builder', ['x' => 1], []);
$check('other options pass through', $other === ['x' => 1]);

exit($fail > 0 ? 1 : 0);
