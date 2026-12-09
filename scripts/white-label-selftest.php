<?php
// Self-test for the white-label switch: on and off, name and feature flag. Run: php scripts/white-label-selftest.php (exit 1 on failure).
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
    require __DIR__ . '/../packages/core/src/Admin/Branding.php';
}

namespace ZavynSelfTest {
    use Zavyn\Core\Admin\Branding;

    $fail = 0;
    $check = static function (string $label, bool $ok) use (&$fail): void {
        echo ($ok ? 'ok   ' : 'FAIL ') . $label . PHP_EOL;
        $fail += $ok ? 0 : 1;
    };

    $on = false;
    $name = '';
    add_filter('zavyn/white_label', static function (bool $v) use (&$on): bool { return $v || $on; }); // as Admin Theme does
    add_filter('zavyn/white_label/name', static function () use (&$name): string { return $name; });

    Branding::register();

    $check('off: branded (off by default)', !Branding::whiteLabel() && Branding::name() === 'Zavyn');

    $on = true;
    $check('on: white-labelled with default name', Branding::whiteLabel() && Branding::name() === 'Site settings');
    $name = 'Agency Tools';
    $check('on: agency name used', Branding::name() === 'Agency Tools');
    $on = false;
    $GLOBALS['zt_options']['zavyn_features'] = ['white_label' => true];
    \Zavyn\Core\Services\Features::resetCache();
    $check('white_label feature flag also turns it on', Branding::whiteLabel());

    exit($fail > 0 ? 1 : 0);
}
