<?php
declare(strict_types=1);

namespace Zavyn\Tests\Admin;

use Zavyn\Core\Services\License;
use Zavyn\Core\Services\ReportEmail;
use Zavyn\Security\Admin\SiteCare;
use Zavyn\Tests\TestCase;

/** Agency hardening report email: content limits from the privacy review, recipients, schedule and the gate. */
final class ReportEmailTest extends TestCase
{
    private const KEY = 'ABCD-EFGH-IJKL-MNOP';

    /** @var list<array<string,mixed>> mail captured by pre_wp_mail */
    private array $mail = [];
    /** @var list<int> recipient counts of zavyn/report/sent */
    private array $sent = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->filter('pre_wp_mail', function (mixed $null, array $atts): bool {
            $this->mail[] = $atts;
            return true;
        });
        add_action('zavyn/report/sent', function (int $count): void {
            $this->sent[] = $count;
        });
        $this->option(License::OPTION, self::KEY);
        $this->option('zavyn_security', ['headers' => 0, 'login_throttle' => 1]);
        $this->filter('zavyn/site_care/hardening', [SiteCare::class, 'hardening']);
        $this->filter('zavyn/site_care/events', static fn(): array => [
            ['time' => 1700000000, 'label' => 'Failed login', 'user' => 'alice-admin', 'ip' => '203.0.113.7', 'uri' => '/wp-login.php'],
        ]);
        $this->option(ReportEmail::OPTION, ['enabled' => 1, 'frequency' => 'weekly', 'recipients' => ['owner@client.test']]);
    }

    private function agency(bool $on): void
    {
        $this->pro($on);
        $this->option(License::STATE_OPTION, ['price_id' => '2']);
        $this->filter('zavyn/license/agency_price_ids', static fn(): array => ['2']);
    }

    public function testRecipientsAreValidatedDeduplicatedAndCappedAtThree(): void
    {
        $s = ReportEmail::sanitize(['enabled' => 'yes', 'frequency' => 'daily', 'recipients' => "a@x.test, not-an-email\nb@x.test;a@x.test c@x.test d@x.test"]);

        self::assertSame(['enabled' => 1, 'frequency' => 'weekly', 'recipients' => ['a@x.test', 'b@x.test', 'c@x.test']], $s);
        self::assertSame(ReportEmail::DEFAULTS, ReportEmail::sanitize('junk'), 'off by default');
    }

    public function testBodyHasTheAllowedItemsOnlyNoKeyIpUsernameOrAccount(): void
    {
        $this->agency(true);
        $body = ReportEmail::body();

        self::assertStringContainsString('Hardening report for Client & Co (https://site.test/)', $body);
        self::assertStringContainsString('- Security headers: Off', $body);
        self::assertStringContainsString('- Login throttle: On', $body);
        self::assertStringContainsString("Licence\nAgency: ", $body);
        self::assertStringContainsString('WordPress has not checked for updates yet.', $body);
        self::assertStringContainsString('- 2023-11-14 22:13 Failed login', $body);
        foreach ([self::KEY, 'ABCD', '203.0.113.7', 'alice-admin', '/wp-login.php', 'owner@client.test', '@'] as $secret) {
            self::assertStringNotContainsString($secret, $body);
        }
    }

    public function testSendMailsTheRecipientsAndReportsTheCountOnly(): void
    {
        $this->agency(true);
        $this->option(ReportEmail::OPTION, ['enabled' => 1, 'recipients' => ['a@x.test', 'b@x.test']]);

        self::assertTrue(ReportEmail::send());
        self::assertCount(1, $this->mail);
        self::assertSame(['a@x.test', 'b@x.test'], $this->mail[0]['to']);
        self::assertSame('[Client & Co] Hardening report', $this->mail[0]['subject']);
        self::assertSame([2], $this->sent, 'report_sent carries the count, not the addresses');
    }

    public function testNothingIsSentWithoutAgencyWhenOffOrWithoutRecipients(): void
    {
        $this->agency(false);
        self::assertFalse(ReportEmail::send(), 'gate off');

        $this->agency(true);
        $this->option(ReportEmail::OPTION, ['enabled' => 0, 'recipients' => ['a@x.test']]);
        self::assertFalse(ReportEmail::send(), 'off');
        $this->option(ReportEmail::OPTION, ['enabled' => 1, 'recipients' => []]);
        self::assertFalse(ReportEmail::send(), 'no recipients');

        self::assertSame([], $this->mail);
        self::assertSame([], $this->sent);
    }

    public function testScheduleFollowsTheSettingAndOffClearsIt(): void
    {
        $this->option(ReportEmail::OPTION, ['enabled' => 1, 'frequency' => 'monthly', 'recipients' => ['a@x.test']]);
        ReportEmail::schedule();
        self::assertSame('zavyn_monthly', $GLOBALS['wp_test']['cron'][ReportEmail::CRON][1] ?? null);
        self::assertGreaterThan(time() + 2500000, $GLOBALS['wp_test']['cron'][ReportEmail::CRON][0]);

        $GLOBALS['wp_test']['cron'][ReportEmail::CRON][0] = 1000;
        ReportEmail::schedule();
        self::assertSame([1000, 'zavyn_monthly'], $GLOBALS['wp_test']['cron'][ReportEmail::CRON], 'same frequency: the current period is kept');

        $this->option(ReportEmail::OPTION, ['enabled' => 1, 'frequency' => 'weekly', 'recipients' => ['a@x.test']]);
        ReportEmail::schedule();
        self::assertSame('weekly', $GLOBALS['wp_test']['cron'][ReportEmail::CRON][1], 'a new frequency starts a new period');

        $this->option(ReportEmail::OPTION, ['enabled' => 0, 'recipients' => ['a@x.test']]);
        ReportEmail::schedule();
        self::assertArrayNotHasKey(ReportEmail::CRON, $GLOBALS['wp_test']['cron'] ?? []);
    }

    public function testTheScreenNamesAMissingOrOverdueEvent(): void
    {
        self::assertSame('missing', ReportEmail::cronProblem(), 'on, with recipients, but no event');

        ReportEmail::schedule();
        self::assertSame('', ReportEmail::cronProblem());

        $GLOBALS['wp_test']['cron'][ReportEmail::CRON][0] = time() - 2 * 604800 - 60;
        self::assertSame('overdue', ReportEmail::cronProblem(), 'more than two weekly periods late');

        $this->option(ReportEmail::OPTION, ['enabled' => 0]);
        self::assertSame('', ReportEmail::cronProblem(), 'no notice while the report is off');
    }
}
