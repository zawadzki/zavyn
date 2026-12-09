<?php
declare(strict_types=1);

namespace Zavyn\Tests\Licensing;

use PHPUnit\Framework\Attributes\DataProvider;
use Zavyn\Core\Services\License;
use Zavyn\Core\Services\LicenseProvider;
use Zavyn\Tests\TestCase;

final class LicenseTest extends TestCase
{
    private const KEY = 'ABCD-EFGH-IJKL-MNOP';

    /** What the fake store answers next. */
    private string $answer = License::ACTIVE;

    protected function setUp(): void
    {
        parent::setUp();
        $this->filter('zavyn/features/defaults', static fn(array $d): array => $d + [
            'free_flag' => true,
            'pro_flag'  => ['default' => true, 'requires_pro' => true],
        ]);
        $this->filter('zavyn/license/provider', fn() => $this->store());
    }

    private function store(): LicenseProvider
    {
        $test = $this;
        return new class ($test) implements LicenseProvider {
            public function __construct(private LicenseTest $test) {}
            public function activate(string $key, string $siteUrl): array { return ['status' => $this->test->answer(), 'expires' => '2099-01-01', 'price_id' => '2']; }
            public function check(string $key, string $siteUrl): array { return ['status' => $this->test->answer()]; }
            public function deactivate(string $key, string $siteUrl): array { return ['status' => License::INACTIVE]; }
            public function latest(string $key, string $siteUrl, string $slug, string $name): ?array { return null; }
        };
    }

    public function answer(): string
    {
        return $this->answer;
    }

    public function testFreeSiteAllowsFreeAndUnknownFeaturesOnly(): void
    {
        self::assertFalse(License::isPro());
        self::assertTrue(License::allows('free_flag'));
        self::assertTrue(License::allows('not_declared'));
        self::assertFalse(License::allows('pro_flag'));
    }

    public function testActivationGrantsProAndStoresTheVerdict(): void
    {
        $state = License::activate('  ' . self::KEY . ' ');

        self::assertSame(self::KEY, License::key());
        self::assertSame(License::ACTIVE, $state['status']);
        self::assertSame('2099-01-01', $state['expires']);
        self::assertSame(hash('sha256', self::KEY), $state['key_hash']);
        self::assertTrue(License::isPro());
        self::assertTrue(License::allows('pro_flag'));
    }

    /** @return array<string,array{string}> */
    public static function refusals(): array
    {
        return [
            'expired'    => [License::EXPIRED],
            'site limit' => [License::SITE_LIMIT],
            'disabled'   => [License::DISABLED],
            'invalid'    => [License::INVALID],
            'inactive'   => [License::INACTIVE],
        ];
    }

    #[DataProvider('refusals')]
    public function testRefusedActivationIsNotPro(string $status): void
    {
        $this->answer = $status;
        $state = License::activate(self::KEY);

        self::assertSame($status, $state['status']);
        self::assertSame($status, $state['last_error']);
        self::assertSame(0, $state['ok_at']);
        self::assertFalse(License::allows('pro_flag'));
    }

    public function testUnreachableStoreKeepsProDuringTheGracePeriod(): void
    {
        License::activate(self::KEY);
        $this->answer = License::UNREACHABLE;

        $state = License::check();

        self::assertSame(License::ACTIVE, $state['status'], 'last verdict kept');
        self::assertSame(License::UNREACHABLE, $state['last_error']);
        self::assertTrue(License::isPro());
    }

    public function testProEndsWhenTheGracePeriodRunsOut(): void
    {
        $this->option(License::OPTION, self::KEY);
        $this->option(License::STATE_OPTION, ['status' => License::ACTIVE, 'key_hash' => hash('sha256', self::KEY), 'ok_at' => time() - License::GRACE + 60]);
        self::assertTrue(License::isPro(), 'one minute of grace left');

        $this->option(License::STATE_OPTION, ['status' => License::ACTIVE, 'key_hash' => hash('sha256', self::KEY), 'ok_at' => time() - License::GRACE - 1]);
        self::assertFalse(License::isPro());
    }

    public function testUnreachableStoreDoesNotExtendTheGracePeriod(): void
    {
        $this->option(License::OPTION, self::KEY);
        $okAt = time() - License::GRACE - 1;
        $this->option(License::STATE_OPTION, ['status' => License::ACTIVE, 'key_hash' => hash('sha256', self::KEY), 'ok_at' => $okAt]);
        $this->answer = License::UNREACHABLE;

        self::assertSame($okAt, License::check()['ok_at']);
        self::assertFalse(License::isPro());
    }

    public function testAnActiveVerdictForAnotherKeyIsNotPro(): void
    {
        License::activate(self::KEY);
        $this->option(License::OPTION, 'WXYZ-EFGH-IJKL-MNOP');

        self::assertFalse(License::isPro());
    }

    public function testDeactivateEndsPro(): void
    {
        License::activate(self::KEY);

        self::assertSame(License::INACTIVE, License::deactivate()['status']);
        self::assertSame([], License::state());
        self::assertFalse(License::isPro());
        self::assertSame(self::KEY, License::key(), 'the key stays stored');
    }

    public function testActivateAndDeactivateDropTheCachedUpdateList(): void
    {
        $fill = static function (): void {
            $GLOBALS['wp_test']['site_transients'] = ['update_plugins' => (object) ['response' => []], 'zavyn_updates' => ['key' => 'x'], 'other' => 1];
        };

        $fill();
        License::activate(self::KEY);
        self::assertSame(['other' => 1], $GLOBALS['wp_test']['site_transients'], 'activate: WordPress checks for updates again');

        $fill();
        License::deactivate();
        self::assertSame(['other' => 1], $GLOBALS['wp_test']['site_transients'], 'deactivate: the Pro offers go away');
    }

    public function testNoLicenceServerMeansNoPro(): void
    {
        $this->filter('zavyn/license/provider', static fn() => null);

        self::assertSame(License::NO_SERVER, License::activate(self::KEY)['status']);
        $this->option(License::STATE_OPTION, ['status' => License::ACTIVE, 'key_hash' => hash('sha256', self::KEY), 'ok_at' => time()]);
        self::assertFalse(License::isPro(), 'a stored verdict alone is not enough');
    }

    public function testAgencyNeedsProAndAnAgencyPriceId(): void
    {
        self::assertSame('2', License::activate(self::KEY)['price_id'], 'the store price is kept');
        self::assertTrue(License::isPro());
        self::assertFalse(License::allows(License::AGENCY), 'no agency price IDs set: no site is Agency');

        $this->filter('zavyn/license/agency_price_ids', static fn(): array => [3]);
        self::assertFalse(License::allows(License::AGENCY), 'Pro at another price');

        $this->filter('zavyn/license/agency_price_ids', static fn(): array => [2, 3]); // ints from config match the string
        self::assertTrue(License::allows(License::AGENCY));

        License::deactivate();
        self::assertFalse(License::allows(License::AGENCY), 'Agency ends with Pro');
    }

    public function testEmptyKeyIsInvalid(): void
    {
        self::assertSame(License::INVALID, License::activate('   ')['status']);
        self::assertFalse(License::isPro());
    }
}
