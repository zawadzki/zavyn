<?php
declare(strict_types=1);

namespace Zavyn\Tests\Licensing;

use Zavyn\Core\Services\Features;
use Zavyn\Tests\TestCase;

final class FeaturesTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->filter('zavyn/features/defaults', static fn(array $d): array => $d + [
            'on_flag'  => true,
            'off_flag' => false,
        ]);
    }

    public function testDefaultsApplyUntilSaved(): void
    {
        self::assertTrue(Features::enabled('on_flag'));
        self::assertFalse(Features::enabled('off_flag'));
        self::assertSame(['on_flag' => true, 'off_flag' => false], Features::resolved());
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
}
