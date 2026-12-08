<?php
// Self-test for what the audit log page shows: free sees at most 50 events, Pro up to 200, labels are readable.
// Run: php scripts/audit-view-selftest.php (exit 1 on failure).
declare(strict_types=1);

namespace {
    $GLOBALS['zt_options'] = [];
    $GLOBALS['zt_filters'] = [];
    function get_option(string $name, mixed $default = false): mixed { return $GLOBALS['zt_options'][$name] ?? $default; }
    function __(string $text, string $domain = ''): string { return $text; }
    function maybe_unserialize(mixed $v): mixed { return $v; }
    function apply_filters(string $hook, mixed $value, mixed ...$args): mixed
    {
        return isset($GLOBALS['zt_filters'][$hook]) ? ($GLOBALS['zt_filters'][$hook])($value, ...$args) : $value;
    }

    // 120 stored event rows, as a site that was Pro with audit_max 200 would have.
    $GLOBALS['wpdb'] = new class {
        public string $options = 'wp_options';
        public function esc_like(string $s): string { return $s; }
        public function prepare(string $q, mixed ...$a): string { return $q; }
        public function get_col(string $q): array
        {
            return array_map(static fn(int $i): array => ['seq' => $i, 'type' => 'blocked'], range(1, 120));
        }
    };

    require __DIR__ . '/../packages/core/src/Services/Features.php';
    require __DIR__ . '/../packages/core/src/Services/LicenseProvider.php';
    require __DIR__ . '/../packages/core/src/Services/License.php';
    require __DIR__ . '/../packages/security/src/Package.php';
    require __DIR__ . '/../packages/security/src/Audit/AuditLog.php';
    require __DIR__ . '/../packages/security/src/Admin/AuditPage.php';
}

namespace ZavynSelfTest {
    use Zavyn\Security\Admin\AuditPage;
    use Zavyn\Security\Audit\AuditLog;

    $fail = 0;
    $check = static function (string $label, bool $ok) use (&$fail): void {
        echo ($ok ? 'ok   ' : 'FAIL ') . $label . PHP_EOL;
        $fail += $ok ? 0 : 1;
    };

    $GLOBALS['zt_filters']['zavyn/features/defaults'] = static fn(array $d): array => $d + [
        AuditLog::PRO_FEATURE => ['default' => true, 'requires_pro' => true], // as SecurityModule declares it
    ];
    $GLOBALS['zt_options']['zavyn_security'] = ['audit_enabled' => 1, 'audit_max' => 200];

    $events = AuditLog::recent();
    $check('free: page shows the newest 50 of 120 stored events', count($events) === 50 && $events[0]['seq'] === 120);

    $GLOBALS['zt_filters']['zavyn/license/is_pro'] = static fn(): bool => true;
    $check('Pro: page shows all 120 (up to 200)', count(AuditLog::recent()) === 120);

    $GLOBALS['zt_options']['zavyn_security']['audit_max'] = 30;
    $check('Pro with audit_max 30: page shows 30', count(AuditLog::recent()) === 30);

    $check('labels: known types are readable, unknown pass through', AuditPage::label('login_failed') === 'Failed login' && AuditPage::label('handover_applied') === 'Handover profile applied' && AuditPage::label('custom') === 'custom');

    exit($fail > 0 ? 1 : 0);
}
