<?php
declare(strict_types=1);

namespace Zavyn\Security\Admin\Settings;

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

        // Audit max (clamp 10–200). If missing in input, keep current
        $rawMax = $input['audit_max'] ?? $base['audit_max'] ?? 50;
        $out['audit_max'] = max(10, min(200, (int) $rawMax));

        // Preserve internal audit buffer regardless of form input
        $storedClearAt = (int) ($base['audit_clear_at'] ?? 0);
        $inClearAt     = (int) ($input['audit_clear_at'] ?? 0);

        // Preserve internal fields by default
        $out['audit_clear_at'] = $storedClearAt;
        $out['audit_events']   = (array) ($base['audit_events'] ?? []);

        // If code has bumped the marker, allow empty buffer to persist
        if ($inClearAt > $storedClearAt) {
            $out['audit_clear_at'] = $inClearAt;
            $out['audit_events']   = [];
        }

        // CSV -> ids (supports either "1,2,3" or ["1","2"])
        $raw = $input['svg_allowed_users_csv'] ?? '';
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
