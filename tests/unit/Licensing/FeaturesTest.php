<?php
declare(strict_types=1);

namespace Zavyn\Tests\Licensing;

use Zavyn\Core\Services\Features;
use Zavyn\Core\Services\License;
use Zavyn\Tests\TestCase;

final class FeaturesTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->filter('zavyn/features/defaults', static fn(array $d): array => $d + [
            'on_flag'  => true,
            'off_flag' => false,
            'pro_on'   => ['default' => true, 'requires_pro' => true],
            'pro_off'  => ['default' => false, 'requires_pro' => true],
        ]);
    }

    public function testDefaultsApplyUntilSavedAndProDefaultsAreUnwrapped(): void
    {
        self::assertTrue(Features::enabled('on_flag'));
        self::assertFalse(Features::enabled('off_flag'));
        self::assertTrue(Features::enabled('pro_on'));
        self::assertFalse(Features::enabled('pro_off'));
        self::assertSame(true, Features::value('pro_on'));
        self::assertSame(['on_flag' => true, 'off_flag' => false, 'pro_on' => true, 'pro_off' => false], Features::resolved());
    }

    public function testSavedValuesWinOverDefaults(): void
    {
        $this->option(Features::OPTION, ['on_flag' => 0, 'off_flag' => '1']);

        self::assertFalse(Features::enabled('on_flag'));
        self::assertTrue(Features::enabled('off_flag'));
    }

    public function testUnknownFlagUsesTheCallersDefault(): void
    {
        self::assertFalse(Features::enabled('nope'));
        self::assertTrue(Features::enabled('nope', true));
        self::assertSame('x', Features::value('nope', 'x'));
    }

    public function testUpdateMergesAndSaves(): void
    {
        $this->option(Features::OPTION, ['on_flag' => true]);
        Features::update(['off_flag' => true]);

        self::assertSame(['on_flag' => true, 'off_flag' => true], get_option(Features::OPTION));
        self::assertTrue(Features::enabled('off_flag'));
    }

    public function testAnEnabledProFlagIsStillGatedByTheLicence(): void
    {
        $this->option(Features::OPTION, ['pro_off' => true]);

        self::assertTrue(Features::enabled('pro_off'), 'the flag is on');
        self::assertFalse(License::allows('pro_off'), 'but a free site may not use it');
    }
}
