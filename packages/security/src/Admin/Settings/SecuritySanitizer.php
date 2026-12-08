<?php
declare(strict_types=1);

namespace Zavyn\Security\Admin\Settings;

use Zavyn\Security\Audit\AuditLog;
use Zavyn\Security\Package as SecurityPackage;

final class SecuritySanitizer
{
    /** @return array<string,mixed> */
    public static function sanitize(mixed $input): array
    {
        $input = is_array($input) ? $input : [];

        // Start from defaults + existing to ensure new keys are present
        $existing = get_option(SecurityPackage::OPTION, []);
        $existing = is_array($existing) ? $existing : [];

        $base = array_merge(
            (array) SecurityPackage::DEFAULTS,
            $existing
        );

        // Audit events moved to their own options (AuditLog); drop the legacy copy from settings.
        unset($base['audit_events'], $base['audit_clear_at']);

        // Normalize toggles to 0/1
        $boolKeys = [
            'svg_uploads',
            'xmlrpc_harden',
            'xmlrpc_block_pingbacks',
            'xmlrpc_limited_mode',
            'disable_email_login',
            'login_throttle',
            'headers',
            'csp_report',
            'user_enumeration',
            'audit_enabled',
        ];

        $out = [];
        foreach ($boolKeys as $k) {
            $out[$k] = !empty($input[$k]) ? 1 : 0;
        }

        // Audit max (clamp 10–50 free, 10–200 Pro). If missing in input, keep current
        $rawMax = $input['audit_max'] ?? $base['audit_max'] ?? AuditLog::FREE_MAX;
        $out['audit_max'] = AuditLog::clampMax((int) $rawMax);

        // CSV -> ids (supports either "1,2,3" or ["1","2"])
        // Form posts the CSV field; a stored/imported option (and WP's second sanitize pass on add_option) has the id list.
        $raw = $input['svg_allowed_users_csv'] ?? $input['svg_allowed_users'] ?? '';
        if (is_array($raw)) {
            $raw = implode(',', array_map('strval', $raw));
        }
        $csv = trim((string) $raw);

        $ids = $csv !== ''
            ? preg_split('/\s*,\s*/', $csv, -1, PREG_SPLIT_NO_EMPTY)
            : [];

        $ids = is_array($ids) ? $ids : [];
        $ids = array_values(array_unique(array_filter(array_map(
            static fn($v): int => is_numeric($v) ? (int) $v : 0,
            $ids
        ), static fn(int $v): bool => $v > 0)));

        // Only keep allowed users when svg enabled
        $out['svg_allowed_users'] = ($out['svg_uploads'] === 1) ? $ids : [];

        return array_merge($base, $out);
    }
}
