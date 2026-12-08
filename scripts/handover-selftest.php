<?php
// Self-test for the handover profile option set and the SettingsTransfer export/import it reuses.
// Run: php scripts/handover-selftest.php (exit 1 on failure).
declare(strict_types=1);

namespace ZavynStubs {
    // Stub providers, one per option; settings() is static on the real providers too.
    final class Security { public static function settings(): object { return (object) ['option' => 'zavyn_security']; } }
    final class Theme { public static function settings(): object { return (object) ['option' => 'zavyn_admin_theme']; } }
    final class Builder { public static function settings(): object { return (object) ['option' => 'zavyn_content_builder']; } }
    final class Key { public static function settings(): object { return (object) ['option' => 'zavyn_license_key']; } }
    final class Audit { public static function settings(): object { return (object) ['option' => 'zavyn_security_audit_seq']; } }
}

namespace Zavyn\Core\Admin\Settings\Kernel {
    final class SettingsManager
    {
        /** @return list<class-string> */
        public static function providers(): array
        {
            return [\ZavynStubs\Security::class, \ZavynStubs\Theme::class, \ZavynStubs\Builder::class, \ZavynStubs\Key::class, \ZavynStubs\Audit::class];
        }
    }

    final class SettingsRegistrar
    {
        public static function registerOptions(): void {}
    }
}

namespace {
    $GLOBALS['zt_options'] = [];
    function get_option(string $name, mixed $default = false): mixed { return $GLOBALS['zt_options'][$name] ?? $default; }
    function update_option(string $name, mixed $value): bool { $GLOBALS['zt_options'][$name] = $value; return true; }

    require __DIR__ . '/../packages/core/src/Services/License.php';
    require __DIR__ . '/../packages/core/src/Admin/Settings/Store/SettingsTransfer.php';
    require __DIR__ . '/../packages/core/src/Admin/Settings/Store/HandoverProfile.php';
}

namespace ZavynSelfTest {
    use Zavyn\Core\Admin\Settings\Store\HandoverProfile;
    use Zavyn\Core\Admin\Settings\Store\SettingsTransfer;

    $fail = 0;
    $check = static function (string $label, bool $ok) use (&$fail): void {
        echo ($ok ? 'ok   ' : 'FAIL ') . $label . PHP_EOL;
        $fail += $ok ? 0 : 1;
    };

    $GLOBALS['zt_options'] = [
        'zavyn_security'           => ['headers' => 1, 'svg_allowed_users' => [3], 'svg_allowed_users_csv' => '3'],
        'zavyn_admin_theme'        => ['accent' => '#123456', 'login_logo_id' => 9],
        'zavyn_content_builder'    => ['news' => 1],
        'zavyn_license_key'        => 'ABCD-1234-EFGH-5678',
        'zavyn_security_audit_seq' => 7,
    ];

    $profile = SettingsTransfer::exportOptions(HandoverProfile::OPTIONS);
    $check('profile holds branding and hardening only', array_keys($profile) === ['zavyn_admin_theme', 'zavyn_security']);
    $check('profile drops site-specific keys', !isset($profile['zavyn_security']['svg_allowed_users']) && !isset($profile['zavyn_admin_theme']['login_logo_id']));

    // Apply on a "client site" with its own values, from a file that also carries options a profile must not write.
    $GLOBALS['zt_options'] = [
        'zavyn_security'        => ['headers' => 0, 'svg_allowed_users' => [5]],
        'zavyn_admin_theme'     => ['accent' => '#000000', 'login_logo_id' => 2],
        'zavyn_content_builder' => ['news' => 0],
        'zavyn_license_key'     => 'CLIENT-KEY',
    ];
    $file = $profile + ['zavyn_content_builder' => ['news' => 1], 'zavyn_license_key' => ['x'], 'zavyn_security_audit_seq' => ['x']];
    $written = SettingsTransfer::importOptions($file, HandoverProfile::OPTIONS);
    $o = $GLOBALS['zt_options'];
    $check('apply writes branding and hardening', $written === ['zavyn_admin_theme', 'zavyn_security'] && $o['zavyn_security']['headers'] === 1 && $o['zavyn_admin_theme']['accent'] === '#123456');
    $check('apply keeps client site-specific values', $o['zavyn_security']['svg_allowed_users'] === [5] && $o['zavyn_admin_theme']['login_logo_id'] === 2);
    $check('apply leaves other modules, licence key and audit alone', $o['zavyn_content_builder'] === ['news' => 0] && $o['zavyn_license_key'] === 'CLIENT-KEY' && !isset($o['zavyn_security_audit_seq']));

    exit($fail > 0 ? 1 : 0);
}
