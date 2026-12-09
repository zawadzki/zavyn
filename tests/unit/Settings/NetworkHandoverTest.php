<?php
declare(strict_types=1);

namespace Zavyn\Tests\Settings;

use Zavyn\AdminTheme\Admin\Settings\AdminThemeProvider;
use Zavyn\ContentBuilder\Admin\Settings\ContentBuilderProvider;
use Zavyn\Core\Admin\Notices\SetupNotice;
use Zavyn\Core\Admin\Settings\Store\HandoverLibrary;
use Zavyn\Core\Admin\Settings\Store\HandoverProfile;
use Zavyn\Core\Admin\Settings\Store\NetworkHandover;
use Zavyn\Security\Admin\Settings\SecurityOptions;

/** Site 1 is the main site; sites 2, 3 and 4 are client sites. */
final class NetworkHandoverTest extends SettingsTestCase
{
    /** @var list<int> */
    private array $events = [];

    protected function setUp(): void
    {
        parent::setUp();
        add_action('zavyn/setup/apply_recommended', [SecurityOptions::class, 'applyRecommended']);
        add_action('zavyn/handover/applied', function (): void {
            $this->events[] = $GLOBALS['wp_test']['blog'] ?? 1;
        });

        $GLOBALS['wp_test']['blog'] = 1;
        $GLOBALS['wp_test']['blogs'] = [
            2 => ['zavyn_security' => ['audit_max' => 30, 'svg_uploads' => 1, 'svg_allowed_users' => [7]]],
            3 => ['zavyn_admin_theme' => ['default_admin_footer' => 'Client three']],
            4 => [],
        ];
        $this->option('zavyn_admin_theme', ['default_admin_footer' => 'Main site']);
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

    public function testEveryChosenSiteGetsTheProfile(): void
    {
        $result = NetworkHandover::applyToSites($this->profile(), [2, 4]);

        self::assertSame(['applied' => [2, 4], 'partial' => []], $result);
        self::assertSame([2, 4], $this->events, 'one handover event per applied site, written while switched to it');
        self::assertSame(['default_admin_footer' => 'Client three'], $this->siteOption(3, 'zavyn_admin_theme'), 'site not chosen untouched');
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
        self::assertSame(200, $security['audit_max'], 'clamped by site 2');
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

        $result = NetworkHandover::applyToSites($this->profile(), [2]);

        self::assertSame(['applied' => [], 'partial' => [2 => ['zavyn_security']]], $result);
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

        self::assertSame(['applied' => [], 'partial' => [2 => ['zavyn_security']]], $result);
        self::assertFalse($this->siteOption(2, SetupNotice::OPTION));
    }

    public function testSectionsAreTheHandoverOptionsTheProfileCarries(): void
    {
        self::assertSame(['zavyn_admin_theme', 'zavyn_security'], HandoverProfile::sections($this->profile()));
        self::assertSame(['zavyn_security'], HandoverProfile::sections(['options' => ['zavyn_security' => [], 'zavyn_admin_theme' => 'x', 'zavyn_content_builder' => []]]));
        self::assertSame([], HandoverProfile::sections([]));
    }

    public function testASavedProfileFromTheMainSiteLibraryAppliesToTwoSitesAndNamesTheProfile(): void
    {
        HandoverLibrary::registerOption();
        $id = (string) HandoverLibrary::save('Agency default', $this->profile());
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

        self::assertSame(['applied' => [2, 4], 'partial' => []], $result);
        self::assertSame(['Agency default', 'Agency default'], $names, 'each site\'s audit event names the profile');
        self::assertStringStartsWith('Built by Agency', $this->siteOption(4, 'zavyn_admin_theme')['default_admin_footer']);
    }

    public function testTheNetworkAdminsSiteIsRestoredAndUntouched(): void
    {
        NetworkHandover::applyToSites($this->profile(), [2, 3]);

        self::assertSame(1, $GLOBALS['wp_test']['blog']);
        self::assertSame(['default_admin_footer' => 'Main site'], get_option('zavyn_admin_theme'));
    }
}
