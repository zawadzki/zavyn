<?php
declare(strict_types=1);

namespace Zavyn\Tests\Admin;

use Zavyn\Core\Admin\SiteCareWidget;
use Zavyn\Security\Admin\SiteCare;
use Zavyn\Tests\TestCase;

/** Site-care widget: the core update line from WordPress's cached check, and Security's hardening rows. */
final class SiteCareTest extends TestCase
{
    public function testCoreUpdateComesFromTheCachedCheckOnly(): void
    {
        self::assertSame('WordPress has not checked for updates yet.', SiteCareWidget::coreUpdate(false, '7.2'));

        $latest = (object) ['updates' => [(object) ['response' => 'latest', 'current' => '7.2']]];
        self::assertSame('WordPress 7.2 is up to date.', SiteCareWidget::coreUpdate($latest, '7.2'));

        $offer = (object) ['updates' => [(object) ['response' => 'upgrade', 'current' => '7.3'], (object) ['response' => 'upgrade', 'current' => '7.2.1']]];
        self::assertSame('WordPress 7.3 is available. This site runs 7.2.', SiteCareWidget::coreUpdate($offer, '7.2'));

        $stale = (object) ['updates' => [(object) ['response' => 'upgrade', 'current' => '7.2']]]; // already installed
        self::assertSame('WordPress 7.2 is up to date.', SiteCareWidget::coreUpdate($stale, '7.2'));
    }

    public function testHardeningListsEverySwitchWithItsState(): void
    {
        $this->option('zavyn_security', ['headers' => 0, 'login_throttle' => 1, 'svg_uploads' => 1]);

        $rows = array_column(SiteCare::hardening([]), 'on', 'label');

        self::assertFalse($rows['Security headers']);
        self::assertTrue($rows['Login throttle']);
        self::assertTrue($rows['XML-RPC hardening'], 'unset values fall back to the default (on)');
        self::assertTrue($rows['Allow SVG uploads'], 'a switch that is off by default is listed too');
        self::assertFalse($rows['Limit XML-RPC methods'], 'unset and off by default: listed as off');
        self::assertCount(10, $rows, 'every Security switch');
    }
}
