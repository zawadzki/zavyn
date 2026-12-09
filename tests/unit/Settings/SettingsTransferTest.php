<?php
declare(strict_types=1);

namespace Zavyn\Tests\Settings;

use Zavyn\Core\Admin\Settings\Contracts\SettingsProvider;
use Zavyn\Core\Admin\Settings\Schema\DTO\SettingsMeta;
use Zavyn\Core\Admin\Settings\Store\SettingsTransfer;

final class SettingsTransferTest extends SettingsTestCase
{
    public function testExportCoversEveryProviderOption(): void
    {
        self::assertSame(['zavyn_security', 'zavyn_admin_theme', 'zavyn_content_builder'], SettingsTransfer::optionNames());
    }

    public function testAuditOptionsAreNeverTransferred(): void
    {
        $this->providers[] = AuditRowsProvider::class;

        self::assertNotContains('zavyn_security_audit_seq', SettingsTransfer::optionNames());

        $this->option('zavyn_security_audit_seq', 7);
        self::assertSame([], SettingsTransfer::exportOptions(['zavyn_security_audit_seq']));
        self::assertSame([], SettingsTransfer::importOptions(['zavyn_security_audit_seq' => 1], ['zavyn_security_audit_seq']));
        self::assertSame(7, get_option('zavyn_security_audit_seq'));
    }

    public function testExportLeavesOutNeverSavedOptionsAndSiteSpecificIds(): void
    {
        $this->option('zavyn_security', ['headers' => 1, 'svg_allowed_users' => [3], 'svg_allowed_users_csv' => '3']);
        $this->option('zavyn_admin_theme', ['accent' => '#000000', 'login_logo_id' => 9, 'default_avatar_id' => 4]);

        $out = SettingsTransfer::exportOptions(SettingsTransfer::optionNames());

        self::assertSame(['zavyn_security', 'zavyn_admin_theme'], array_keys($out), 'zavyn_content_builder was never saved');
        self::assertSame(['headers' => 1], $out['zavyn_security']);
        self::assertSame(['accent' => '#000000'], $out['zavyn_admin_theme']);
    }

    public function testImportRunsEveryValueThroughItsProviderSanitizer(): void
    {
        $written = SettingsTransfer::importOptions([
            'zavyn_security'    => ['headers' => 'yes', 'audit_max' => 999],
            'zavyn_admin_theme' => ['accent' => 'javascript:alert(1)', 'default_admin_footer' => 'Hi<script>x</script>'],
            'zavyn_other'       => ['evil' => 1],
        ], SettingsTransfer::optionNames());

        self::assertSame(['zavyn_security', 'zavyn_admin_theme'], $written);
        self::assertSame(1, get_option('zavyn_security')['headers']);
        self::assertSame(200, get_option('zavyn_security')['audit_max'], 'clamp applied on import');
        self::assertSame('#9999d7', get_option('zavyn_admin_theme')['accent']);
        self::assertStringNotContainsString('<script', get_option('zavyn_admin_theme')['default_admin_footer']);
        self::assertFalse(get_option('zavyn_other'));
    }

    public function testImportKeepsThisSitesUsersAndImages(): void
    {
        $this->option('zavyn_security', ['svg_uploads' => 1, 'svg_allowed_users' => [2]]);
        $this->option('zavyn_admin_theme', ['login_logo_id' => 11]);

        SettingsTransfer::importOptions([
            'zavyn_security'    => ['svg_uploads' => 1, 'svg_allowed_users' => [99], 'svg_allowed_users_csv' => '99'],
            'zavyn_admin_theme' => ['login_logo_id' => 55, 'default_avatar_id' => 56],
        ], SettingsTransfer::optionNames());

        self::assertSame([2], get_option('zavyn_security')['svg_allowed_users']);
        self::assertSame(11, get_option('zavyn_admin_theme')['login_logo_id']);
        self::assertSame(0, get_option('zavyn_admin_theme')['default_avatar_id'], 'not set here, so not taken from the file');
    }

    public function testImportSkipsMalformedEntries(): void
    {
        self::assertSame([], SettingsTransfer::importOptions(['zavyn_security' => 'headers=1'], SettingsTransfer::optionNames()));
        self::assertFalse(get_option('zavyn_security'));
    }
}

/** A provider that tries to register an audit log option. */
final class AuditRowsProvider implements SettingsProvider
{
    public static function settings(): SettingsMeta
    {
        return new SettingsMeta(option: 'zavyn_security_audit_seq', group: 'g', page: 'p', defaults: [], sanitize: static fn($v) => $v);
    }
    public static function tabs(): array { return []; }
    public static function sections(): array { return []; }
    public static function fields(): array { return []; }
}
