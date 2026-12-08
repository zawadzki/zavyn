<?php
declare(strict_types=1);

namespace Zavyn\Tests\Sanitizers;

use PHPUnit\Framework\Attributes\DataProvider;
use Zavyn\AdminTheme\Admin\Settings\AdminThemeSanitizer;
use Zavyn\AdminTheme\Package;
use Zavyn\Tests\TestCase;

final class AdminThemeSanitizerTest extends TestCase
{
    public function testNonArrayInputGivesDefaults(): void
    {
        $out = AdminThemeSanitizer::sanitize('nope');

        self::assertSame(Package::DEFAULTS['accent'], $out['accent']);
        self::assertSame(Package::DEFAULTS['accent_filter'], $out['accent_filter']);
        self::assertSame(0, $out['white_label']);
        self::assertSame('', $out['default_admin_footer']);
    }

    /** @return array<string,array{string,string}> */
    public static function hexes(): array
    {
        return [
            'short form expanded'   => ['#AbC', '#aabbcc'],
            'long form lowercased'  => [' #A1B2C3 ', '#a1b2c3'],
            'no hash falls back'    => ['a1b2c3', Package::DEFAULTS['accent']],
            'css injection falls back' => ['#fff;background:url(x)', Package::DEFAULTS['accent']],
            'empty falls back'      => ['', Package::DEFAULTS['accent']],
        ];
    }

    #[DataProvider('hexes')]
    public function testAccentHex(string $in, string $expected): void
    {
        self::assertSame($expected, AdminThemeSanitizer::sanitize(['accent' => $in])['accent']);
    }

    public function testLatteAccentFallsBackToItsOwnDefault(): void
    {
        self::assertSame(Package::DEFAULTS['latte_accent'], AdminThemeSanitizer::sanitize(['latte_accent' => 'red'])['latte_accent']);
    }

    public function testFooterHtmlIsFilteredAndFilterTextHasNoTags(): void
    {
        $out = AdminThemeSanitizer::sanitize([
            'default_admin_footer' => 'Built by <strong>Agency</strong><script>alert(1)</script>',
            'accent_filter' => 'invert(1)<b>x</b>',
        ]);

        self::assertStringStartsWith('Built by <strong>Agency</strong>', $out['default_admin_footer']);
        self::assertStringNotContainsString('<script', $out['default_admin_footer']);
        self::assertSame('invert(1)x', $out['accent_filter']);
    }

    public function testAvatarMustBeAnImageAttachment(): void
    {
        $GLOBALS['wp_test']['mimes'] = [5 => 'image/png', 6 => 'application/pdf'];

        self::assertSame(5, AdminThemeSanitizer::sanitize(['default_avatar_id' => '5'])['default_avatar_id']);
        self::assertSame(0, AdminThemeSanitizer::sanitize(['default_avatar_id' => 6])['default_avatar_id']);
        self::assertSame(0, AdminThemeSanitizer::sanitize(['default_avatar_id' => 99])['default_avatar_id']);
        self::assertSame(7, AdminThemeSanitizer::sanitize(['login_logo_id' => '-7'])['login_logo_id']);
    }

    public function testTogglesAreZeroOrOne(): void
    {
        $out = AdminThemeSanitizer::sanitize(['white_label' => 'yes', 'default_avatar_force' => '']);

        self::assertSame(1, $out['white_label']);
        self::assertSame(0, $out['default_avatar_force']);
    }

    public function testWhiteLabelNameIsPlainTextUpTo40Characters(): void
    {
        $name = AdminThemeSanitizer::sanitize(['white_label_name' => '<em>Agency</em> ' . str_repeat('ż', 60)])['white_label_name'];

        self::assertSame(40, mb_strlen($name));
        self::assertStringStartsWith('Agency ż', $name);
    }

    public function testUnknownStoredKeysAreKept(): void
    {
        $this->option(Package::OPTION, ['legacy_key' => 'kept', 'accent' => '#000000']);

        $out = AdminThemeSanitizer::sanitize(['accent' => '#ffffff']);

        self::assertSame('kept', $out['legacy_key']);
        self::assertSame('#ffffff', $out['accent']);
    }
}
