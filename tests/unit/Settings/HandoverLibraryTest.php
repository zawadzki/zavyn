<?php
declare(strict_types=1);

namespace Zavyn\Tests\Settings;

use Zavyn\Core\Admin\Notices\SetupNotice;
use Zavyn\Core\Admin\Settings\Store\HandoverLibrary;
use Zavyn\Core\Admin\Settings\Store\HandoverProfile;
use Zavyn\Core\Services\License;
use Zavyn\Security\Admin\Settings\SecurityOptions;

/** Agency library of saved handover profiles: create, list, apply, delete, sanitize on save, and the gate. */
final class HandoverLibraryTest extends SettingsTestCase
{
    /** @var list<array{0:list<string>, 1:string}> written sections and profile name per handover event */
    private array $events = [];

    protected function setUp(): void
    {
        parent::setUp();
        HandoverLibrary::registerOption();
        add_action('zavyn/setup/apply_recommended', [SecurityOptions::class, 'applyRecommended']);
        add_action('zavyn/handover/applied', function (array $written, bool $hardening, array $skipped, string $name): void {
            $this->events[] = [$written, $name];
        });
    }

    public function testTheGateIsOffWithoutAgencyPriceIds(): void
    {
        $this->pro(true);
        $this->option(License::STATE_OPTION, ['price_id' => '2']);
        self::assertFalse(License::allows(License::AGENCY));

        $this->filter('zavyn/license/agency_price_ids', static fn(): array => ['2']);
        self::assertTrue(License::allows(License::AGENCY));

        $this->pro(false);
        self::assertFalse(License::allows(License::AGENCY), 'an agency price without an active licence is not Agency');
    }

    public function testCreateListApplyDelete(): void
    {
        $this->option('zavyn_admin_theme', ['default_admin_footer' => 'Agency A']);
        $this->option('zavyn_security', ['headers' => 0]);
        $a = HandoverLibrary::save('  Client <b>A</b> ', HandoverProfile::current());
        $b = HandoverLibrary::save('From a file', ['zavyn_export' => 1, 'profile' => 'handover', 'hardening' => 'recommended', 'options' => [
            'zavyn_admin_theme' => ['default_admin_footer' => 'Agency B'],
        ]]);

        self::assertNotNull($a);
        self::assertNotNull($b);
        $all = HandoverLibrary::all();
        self::assertSame([$b, $a], array_keys($all), 'newest first');
        self::assertSame('Client A', $all[$a]['name'], 'name sanitized');
        self::assertSame(['zavyn_admin_theme', 'zavyn_security'], array_keys($all[$a]['profile']['options']));

        // Another site's settings change; applying A brings them back through the sanitizers, with the hardening.
        $this->option('zavyn_admin_theme', ['default_admin_footer' => 'Changed<script>x</script>']);
        $this->option('zavyn_security', ['headers' => 0]);
        self::assertSame([], HandoverLibrary::apply($a));
        self::assertSame('Agency A', get_option('zavyn_admin_theme')['default_admin_footer']);
        self::assertSame(1, get_option('zavyn_security')['headers'], 'recommended hardening applied');
        self::assertSame(1, get_option(SetupNotice::OPTION));
        self::assertSame([[['zavyn_admin_theme', 'zavyn_security'], 'Client A']], $this->events, 'audit event carries the profile name');

        self::assertNull(HandoverLibrary::apply('nope'));
        self::assertTrue(HandoverLibrary::delete($a));
        self::assertFalse(HandoverLibrary::delete($a));
        self::assertSame([$b], array_keys(HandoverLibrary::all()));
    }

    public function testSaveSanitizesTheStoredLibrary(): void
    {
        self::assertNull(HandoverLibrary::save('   ', HandoverProfile::current()), 'a name is required');

        update_option(HandoverLibrary::OPTION, [
            'ok'      => ['name' => 'Kept', 'created' => 5, 'profile' => ['hardening' => 'all-off', 'options' => [
                'zavyn_security' => ['headers' => 1], 'zavyn_license_key' => ['x'], 'zavyn_admin_theme' => 'not an array',
            ]]],
            'noname'  => ['name' => '', 'profile' => []],
            'noprof'  => ['name' => 'No profile'],
            'Bad Id!' => 'not an entry',
        ]);

        self::assertSame(['ok' => ['name' => 'Kept', 'created' => 5, 'profile' => [
            'zavyn_export' => 1, 'profile' => 'handover', 'hardening' => 'none', 'options' => ['zavyn_security' => ['headers' => 1]],
        ]]], get_option(HandoverLibrary::OPTION));
    }

    public function testTheLibraryIsCapped(): void
    {
        for ($i = 0; $i < HandoverLibrary::MAX; $i++) {
            self::assertNotNull(HandoverLibrary::save("P$i", HandoverProfile::current()));
        }
        self::assertNull(HandoverLibrary::save('One too many', HandoverProfile::current()));
        self::assertCount(HandoverLibrary::MAX, HandoverLibrary::all());
    }
}
