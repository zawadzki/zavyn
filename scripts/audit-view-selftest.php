<?php
// Self-test for what the audit log page shows: the stored audit_max (10 to 200) sizes the list, labels are readable.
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

    // 120 stored event rows, as a site with audit_max 200 would have.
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

    $GLOBALS['zt_options']['zavyn_security'] = ['audit_enabled' => 1, 'audit_max' => 200];

    $events = AuditLog::recent();
    $check('audit_max 200: page shows all 120, newest first', count($events) === 120 && $events[0]['seq'] === 120);

    $GLOBALS['zt_options']['zavyn_security']['audit_max'] = 30;
    $check('audit_max 30: page shows 30', count(AuditLog::recent()) === 30);

    $check('labels: known types are readable, unknown pass through', AuditPage::label('login_failed') === 'Failed login' && AuditPage::label('handover_applied') === 'Handover profile applied' && AuditPage::label('custom') === 'custom');

    exit($fail > 0 ? 1 : 0);
}
