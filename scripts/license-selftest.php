<?php
// Self-test for License + Pro feature defaults. Run: php scripts/license-selftest.php (exit 1 on failure).
declare(strict_types=1);

namespace {
    // Minimal WordPress stubs: one option store and one filter per hook.
    $GLOBALS['zt_options'] = [];
    $GLOBALS['zt_filters'] = [];
    function get_option(string $name, mixed $default = false): mixed { return $GLOBALS['zt_options'][$name] ?? $default; }
    function apply_filters(string $hook, mixed $value, mixed ...$args): mixed
    {
        return isset($GLOBALS['zt_filters'][$hook]) ? ($GLOBALS['zt_filters'][$hook])($value, ...$args) : $value;
    }

    require __DIR__ . '/../packages/core/src/Services/Features.php';
    require __DIR__ . '/../packages/core/src/Services/License.php';
    require __DIR__ . '/../packages/security/src/Audit/AuditLog.php';
}

namespace ZavynSelfTest {
    use Zavyn\Core\Services\Features;
    use Zavyn\Core\Services\License;
    use Zavyn\Security\Audit\AuditLog;

    $fail = 0;
    $check = static function (string $label, bool $ok) use (&$fail): void {
        echo ($ok ? 'ok   ' : 'FAIL ') . $label . PHP_EOL;
        $fail += $ok ? 0 : 1;
    };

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

    $GLOBALS['zt_options'][License::OPTION] = 'not a key';
    $check('malformed key: not pro', License::isPro() === false);

    $GLOBALS['zt_options'][License::OPTION] = ' ABCD-1234-EFGH-5678 ';
    $check('well-formed key: pro', License::isPro() && License::allows('pro_flag'));
    $check('pro: audit size clamped to 10..200', AuditLog::clampMax(200) === 200 && AuditLog::clampMax(500) === 200 && AuditLog::clampMax(1) === 10);

    $GLOBALS['zt_filters']['zavyn/license/is_pro'] = static fn(bool $local, string $key): bool => false;
    $check('filter can revoke pro', !License::isPro() && !License::allows('pro_flag'));
    $check('revoked pro: stored 200 shrinks to 50', AuditLog::clampMax(200) === 50);

    $GLOBALS['zt_options'][License::OPTION] = '';
    $GLOBALS['zt_filters']['zavyn/license/is_pro'] = static fn(bool $local, string $key): bool => true;
    $check('filter can grant pro', License::isPro() && License::allows('pro_flag'));

    exit($fail > 0 ? 1 : 0);
}
