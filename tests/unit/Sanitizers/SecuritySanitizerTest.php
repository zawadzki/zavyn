<?php
declare(strict_types=1);

namespace Zavyn\Tests\Sanitizers;

use Zavyn\Security\Admin\Settings\SecuritySanitizer;
use Zavyn\Security\Audit\AuditLog;
use Zavyn\Security\Package;
use Zavyn\Tests\TestCase;

final class SecuritySanitizerTest extends TestCase
{
    private const TOGGLES = ['svg_uploads', 'xmlrpc_harden', 'xmlrpc_block_pingbacks', 'xmlrpc_limited_mode', 'disable_email_login',
        'login_throttle', 'headers', 'csp_report', 'user_enumeration', 'audit_enabled'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->pro(false, AuditLog::PRO_FEATURE);
    }

    public function testTogglesAreZeroOrOneAndMissingMeansOff(): void
    {
        $out = SecuritySanitizer::sanitize(['headers' => 'on', 'login_throttle' => true, 'csp_report' => '0']);

        foreach (self::TOGGLES as $k) {
            self::assertContains($out[$k], [0, 1], $k);
        }
        self::assertSame(1, $out['headers']);
        self::assertSame(1, $out['login_throttle']);
        self::assertSame(0, $out['csp_report']);
        self::assertSame(0, $out['xmlrpc_harden'], 'a toggle missing from the input is saved as off (whole array expected)');
    }

    public function testNonArrayInputTurnsTogglesOffAndKeepsDefaultsForTheRest(): void
    {
        $out = SecuritySanitizer::sanitize(null);

        self::assertSame(0, $out['headers']);
        self::assertSame(Package::DEFAULTS['audit_max'], $out['audit_max']);
        self::assertSame([], $out['svg_allowed_users']);
    }

    public function testAuditMaxIsClampedToTheFreeRange(): void
    {
        self::assertSame(50, SecuritySanitizer::sanitize(['audit_max' => 200])['audit_max']);
        self::assertSame(10, SecuritySanitizer::sanitize(['audit_max' => 1])['audit_max']);
        self::assertSame(30, SecuritySanitizer::sanitize(['audit_max' => '30'])['audit_max']);
        self::assertSame(50, SecuritySanitizer::sanitize(['audit_max' => '50abc'])['audit_max']);
    }

    public function testProKeepsTheLongerAuditHistory(): void
    {
        $this->pro(true, AuditLog::PRO_FEATURE);

        self::assertSame(200, SecuritySanitizer::sanitize(['audit_max' => 200])['audit_max']);
        self::assertSame(200, SecuritySanitizer::sanitize(['audit_max' => 999])['audit_max']);
    }

    public function testMissingAuditMaxKeepsTheStoredValue(): void
    {
        $this->option(Package::OPTION, ['audit_max' => 25]);

        self::assertSame(25, SecuritySanitizer::sanitize([])['audit_max']);
    }

    public function testSvgUsersFromCsvAreDistinctPositiveIds(): void
    {
        $out = SecuritySanitizer::sanitize(['svg_uploads' => 1, 'svg_allowed_users_csv' => ' 3, 1,3, x, -2, 0,,7 ']);

        self::assertSame([3, 1, 7], $out['svg_allowed_users']);
    }

    public function testSvgUsersFromAStoredListAreAccepted(): void
    {
        // add_option runs the sanitizer a second time on the stored shape (T-07/T-08).
        $first = SecuritySanitizer::sanitize(['svg_uploads' => 1, 'svg_allowed_users_csv' => '4,5']);

        self::assertSame([4, 5], SecuritySanitizer::sanitize($first)['svg_allowed_users']);
    }

    public function testSvgUsersAreDroppedWhileSvgUploadsAreOff(): void
    {
        self::assertSame([], SecuritySanitizer::sanitize(['svg_uploads' => 0, 'svg_allowed_users_csv' => '1,2'])['svg_allowed_users']);
    }

    public function testLegacyAuditEventsAreRemovedAndUnknownKeysKept(): void
    {
        $this->option(Package::OPTION, ['audit_events' => [['x']], 'audit_clear_at' => 1, 'custom' => 'kept']);

        $out = SecuritySanitizer::sanitize([]);

        self::assertArrayNotHasKey('audit_events', $out);
        self::assertArrayNotHasKey('audit_clear_at', $out);
        self::assertSame('kept', $out['custom']);
    }
}
