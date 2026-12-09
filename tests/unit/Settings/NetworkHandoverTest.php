<?php
declare(strict_types=1);

namespace Zavyn\Tests\Settings;

use Zavyn\AdminTheme\Admin\Settings\AdminThemeProvider;
use Zavyn\ContentBuilder\Admin\Settings\ContentBuilderProvider;
use Zavyn\Core\Admin\Notices\SetupNotice;
use Zavyn\Core\Admin\Settings\Store\HandoverLibrary;
use Zavyn\Core\Admin\Settings\Store\HandoverProfile;
use Zavyn\Core\Admin\Settings\Store\NetworkHandover;
use Zavyn\Core\Services\License;
use Zavyn\Core\Services\LicenseProvider;
use Zavyn\Security\Admin\Settings\SecurityOptions;
use Zavyn\Security\Audit\AuditLog;

/** Site 1 is the main site, sites 2 and 4 have a Pro licence of their own, site 3 is free. */
final class NetworkHandoverTest extends SettingsTestCase
{
    /** @var list<int> */
    private array $events = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->filter('zavyn/license/is_pro', static fn(bool $local): bool => $local); // each site's own licence decides
        $this->filter('zavyn/features/defaults', static fn(array $d): array => $d + [
            HandoverProfile::PRO_FEATURE => ['default' => true, 'requires_pro' => true],
            AuditLog::PRO_FEATURE        => ['default' => true, 'requires_pro' => true],
        ]);
        $this->filter('zavyn/license/provider', static fn() => new class implements LicenseProvider {
            public function activate(string $key, string $siteUrl): array { return ['status' => License::ACTIVE]; }
            public function check(string $key, string $siteUrl): array { return ['status' => License::ACTIVE]; }
            public function deactivate(string $key, string $siteUrl): array { return ['status' => License::INACTIVE]; }
            public function latest(string $key, string $siteUrl, string $slug, string $name): ?array { return null; }
        });
        add_action('zavyn/setup/apply_recommended', [SecurityOptions::class, 'applyRecommended']);
        add_action('zavyn/handover/applied', function (): void {
            $this->events[] = $GLOBALS['wp_test']['blog'] ?? 1;
        });

        $GLOBALS['wp_test']['blog'] = 1;
        $GLOBALS['wp_test']['blogs'] = [
            2 => $this->proSite('KEY2-AAAA-BBBB-CCCC') + ['zavyn_security' => ['audit_max' => 30, 'svg_uploads' => 1, 'svg_allowed_users' => [7]]],
            3 => ['zavyn_admin_theme' => ['default_admin_footer' => 'Client three']],
            4 => $this->proSite('KEY4-AAAA-BBBB-CCCC'),
        ];
        $this->option('zavyn_admin_theme', ['default_admin_footer' => 'Main site']);
    }

    /** @return array<string,mixed> options of a site whose own licence is active */
    private function proSite(string $key): array
    {
        return [
            License::OPTION       => $key,
            License::STATE_OPTION => ['status' => License::ACTIVE, 'key_hash' => hash('sha256', $key), 'ok_at' => time()],
        ];
    }

    /** @return array<string,mixed> */
    private function profile(): array
    {
        return [
            'zavyn_export' => 1,
            'profile'      => 'handover',
            'hardening'    => 'recommended',
            'options'      => [
                'zavyn_admin_theme' => ['default_admin_footer' => 'Built by Agency<script>x</script>', 'white_label' => 1, 'login_logo_id' => 99],
                'zavyn_security'    => ['headers' => 0, 'audit_max' => 500, 'svg_uploads' => 1, 'svg_allowed_users' => [1]],
            ],
        ];
    }

    private function siteOption(int $site, string $name): mixed
    {
        return $GLOBALS['wp_test']['blogs'][$site][$name] ?? false;
    }

    public function testProSitesGetTheProfileAndFreeSitesAreSkipped(): void
    {
        $result = NetworkHandover::applyToSites($this->profile(), [2, 3, 4]);

        self::assertSame(['applied' => [2, 4], 'partial' => [], 'skipped' => [3]], $result);
        self::assertSame([2, 4], $this->events, 'one handover event per applied site, written while switched to it');
        self::assertSame(['default_admin_footer' => 'Client three'], $this->siteOption(3, 'zavyn_admin_theme'), 'free site untouched');
        self::assertFalse($this->siteOption(3, SetupNotice::OPTION));
    }

    public function testEachSitesOwnSanitizersAndValuesApply(): void
    {
        NetworkHandover::applyToSites($this->profile(), [2]);

        $theme = $this->siteOption(2, 'zavyn_admin_theme');
        $security = $this->siteOption(2, 'zavyn_security');
        self::assertStringStartsWith('Built by Agency', $theme['default_admin_footer']);
        self::assertStringNotContainsString('<script', $theme['default_admin_footer']);
        self::assertSame(1, $theme['white_label']);
        self::assertArrayNotHasKey('login_logo_id', array_filter($theme), 'image IDs are not taken from the file');
        self::assertSame(200, $security['audit_max'], 'clamped by site 2, which is Pro');
        self::assertSame([7], $security['svg_allowed_users'], 'site 2 keeps its own SVG users');
        self::assertSame(1, $security['headers'], 'recommended hardening applied on top of the profile');
        self::assertSame(1, $this->siteOption(2, SetupNotice::OPTION));
    }

    public function testASectionWhosePluginDoesNotRunIsSkippedAndTheSiteIsOnlyPartlyApplied(): void
    {
        $this->providers = [AdminThemeProvider::class, ContentBuilderProvider::class]; // Security not network-activated
        $logged = [];
        add_action('zavyn/handover/applied', static function (array $written, bool $hardening, array $skipped) use (&$logged): void {
            $logged[] = [$written, $skipped];
        }, 10, 3);

        $result = NetworkHandover::applyToSites($this->profile(), [2, 3]);

        self::assertSame(['applied' => [], 'partial' => [2 => ['zavyn_security']], 'skipped' => [3]], $result);
        self::assertSame([[['zavyn_admin_theme'], ['zavyn_security']]], $logged, 'one event for site 2, with the skipped section');
        self::assertStringStartsWith('Built by Agency', $this->siteOption(2, 'zavyn_admin_theme')['default_admin_footer']);
        self::assertSame(30, $this->siteOption(2, 'zavyn_security')['audit_max'], 'security values left as they were');
        self::assertFalse($this->siteOption(2, SetupNotice::OPTION), 'partly applied: not set up, the first-run notice still shows');
    }

    public function testHardeningWithoutSecurityRunningIsSkippedNotApplied(): void
    {
        $this->providers = [AdminThemeProvider::class, ContentBuilderProvider::class]; // Security not network-activated
        unset($GLOBALS['wp_test']['actions']['zavyn/setup/apply_recommended']);
        $profile = $this->profile();
        unset($profile['options']['zavyn_security']); // hardening only, no security section

        $result = NetworkHandover::applyToSites($profile, [2]);

        self::assertSame(['applied' => [], 'partial' => [2 => ['zavyn_security']], 'skipped' => []], $result);
        self::assertFalse($this->siteOption(2, SetupNotice::OPTION));
    }

    public function testSectionsAreTheHandoverOptionsTheProfileCarries(): void
    {
        self::assertSame(['zavyn_admin_theme', 'zavyn_security'], HandoverProfile::sections($this->profile()));
        self::assertSame(['zavyn_security'], HandoverProfile::sections(['options' => ['zavyn_security' => [], 'zavyn_admin_theme' => 'x', 'zavyn_content_builder' => []]]));
        self::assertSame([], HandoverProfile::sections([]));
    }

    /** Site 1 (the main site) gets an Agency licence of its own and a saved profile in its library. */
    private function agencyMainSite(): string
    {
        $this->filter('zavyn/license/agency_price_ids', static fn(): array => ['2']);
        HandoverLibrary::registerOption();
        $this->option(License::OPTION, 'KEY1-AAAA-BBBB-CCCC');
        $this->option(License::STATE_OPTION, ['status' => License::ACTIVE, 'key_hash' => hash('sha256', 'KEY1-AAAA-BBBB-CCCC'), 'ok_at' => time(), 'price_id' => '2']);
        return (string) HandoverLibrary::save('Agency default', $this->profile());
    }

    public function testASavedProfileFromTheMainSiteLibraryAppliesToTwoSitesAndNamesTheProfile(): void
    {
        $id = $this->agencyMainSite();
        $names = [];
        add_action('zavyn/handover/applied', static function (array $written, bool $hardening, array $skipped, string $name) use (&$names): void {
            $names[] = $name;
        }, 10, 4);
        $GLOBALS['wp_test']['blog'] = 3; // the network admin screen may run on any site: the library is the main site's
        $GLOBALS['wp_test']['blogs'][1] = $GLOBALS['wp_test']['options'];
        $GLOBALS['wp_test']['options'] = $GLOBALS['wp_test']['blogs'][3];

        $library = NetworkHandover::library();
        self::assertSame(['Agency default'], array_column($library, 'name'));
        self::assertSame(3, $GLOBALS['wp_test']['blog'], 'switched back');

        $result = NetworkHandover::applyToSites($library[$id]['profile'], [2, 4], $library[$id]['name']);

        self::assertSame(['applied' => [2, 4], 'partial' => [], 'skipped' => []], $result);
        self::assertSame(['Agency default', 'Agency default'], $names, 'each site\'s audit event names the profile');
        self::assertStringStartsWith('Built by Agency', $this->siteOption(4, 'zavyn_admin_theme')['default_admin_footer']);
    }

    public function testWithoutAgencyOnTheMainSiteThereIsNoLibrary(): void
    {
        $this->agencyMainSite();
        $this->filter('zavyn/license/agency_price_ids', static fn(): array => []); // the gate is off

        self::assertSame([], NetworkHandover::library());
    }

    public function testTheNetworkAdminsSiteIsRestoredAndUntouched(): void
    {
        NetworkHandover::applyToSites($this->profile(), [2, 3]);

        self::assertSame(1, $GLOBALS['wp_test']['blog']);
        self::assertSame(['default_admin_footer' => 'Main site'], get_option('zavyn_admin_theme'));
        self::assertFalse(License::isPro(), 'the main site has no licence of its own');
    }
}
