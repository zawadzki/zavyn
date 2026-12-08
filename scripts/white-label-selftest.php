<?php
// Self-test for the white-label switch: free and Pro, on and off. Run: php scripts/white-label-selftest.php (exit 1 on failure).
declare(strict_types=1);

namespace {
    $GLOBALS['zt_options'] = [];
    $GLOBALS['zt_filters'] = [];
    function get_option(string $name, mixed $default = false): mixed { return $GLOBALS['zt_options'][$name] ?? $default; }
    function __(string $text, string $domain = ''): string { return $text; }
    function add_filter(string $hook, callable $cb): void { $GLOBALS['zt_filters'][$hook][] = $cb; }
    function apply_filters(string $hook, mixed $value, mixed ...$args): mixed
    {
        foreach ($GLOBALS['zt_filters'][$hook] ?? [] as $cb) {
            $value = $cb($value, ...$args);
        }
        return $value;
    }

    require __DIR__ . '/../packages/core/src/Package.php';
    require __DIR__ . '/../packages/core/src/Services/Features.php';
    require __DIR__ . '/../packages/core/src/Services/LicenseProvider.php';
    require __DIR__ . '/../packages/core/src/Services/License.php';
    require __DIR__ . '/../packages/core/src/Admin/Branding.php';
}

namespace ZavynSelfTest {
    use Zavyn\Core\Admin\Branding;

    $fail = 0;
    $check = static function (string $label, bool $ok) use (&$fail): void {
        echo ($ok ? 'ok   ' : 'FAIL ') . $label . PHP_EOL;
        $fail += $ok ? 0 : 1;
    };

    $pro = false;
    $on = false;
    $name = '';
    add_filter('zavyn/license/is_pro', static function () use (&$pro): bool { return $pro; });
    add_filter('zavyn/white_label', static function (bool $v) use (&$on): bool { return $v || $on; }); // as Admin Theme does
    add_filter('zavyn/white_label/name', static function () use (&$name): string { return $name; });

    Branding::register();

    $check('free, off: branded', !Branding::whiteLabel() && Branding::name() === 'Zavyn');
    $on = true;
    $check('free, on: still branded (Pro feature)', !Branding::whiteLabel() && Branding::name() === 'Zavyn');
    $pro = true;
    $on = false;
    $check('Pro, off: branded (off by default)', !Branding::whiteLabel() && Branding::name() === 'Zavyn');
    $on = true;
    $check('Pro, on: white-labelled with default name', Branding::whiteLabel() && Branding::name() === 'Site settings');
    $name = 'Agency Tools';
    $check('Pro, on: agency name used', Branding::name() === 'Agency Tools');
    $on = false;
    $GLOBALS['zt_options']['zavyn_features'] = ['white_label' => true];
    \Zavyn\Core\Services\Features::resetCache();
    $check('Pro: white_label feature flag also turns it on', Branding::whiteLabel());
    $pro = false;
    $check('licence lapses: branded again', !Branding::whiteLabel() && Branding::name() === 'Zavyn');

    exit($fail > 0 ? 1 : 0);
}
