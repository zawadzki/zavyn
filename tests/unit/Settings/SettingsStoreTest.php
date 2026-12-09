<?php
declare(strict_types=1);

namespace Zavyn\Tests\Settings;

use Zavyn\AdminTheme\Admin\Settings\AdminThemeSanitizer;
use Zavyn\ContentBuilder\Admin\Settings\ContentBuilderSanitizer;
use Zavyn\Core\Admin\Settings\Store\SettingsStore;
use Zavyn\Core\Package;
use Zavyn\Security\Admin\Settings\SecuritySanitizer;

final class SettingsStoreTest extends SettingsTestCase
{
    public function testBootRegistersTheHubAndEveryProviderOptionWithItsSanitizer(): void
    {
        SettingsStore::boot();

        $hub = $GLOBALS['wp_settings'][Package::PARENT_SLUG] ?? null;
        self::assertIsArray($hub);
        self::assertSame([], ($hub['sanitize_callback'])('not an array'));

        foreach ([
            'zavyn_security'        => [SecuritySanitizer::class, 'sanitize'],
            'zavyn_admin_theme'     => [AdminThemeSanitizer::class, 'sanitize'],
            'zavyn_content_builder' => [ContentBuilderSanitizer::class, 'sanitize'],
        ] as $option => $sanitizer) {
            self::assertSame($sanitizer, $GLOBALS['wp_settings'][$option]['sanitize_callback'] ?? null, $option);
            self::assertFalse($GLOBALS['wp_settings'][$option]['show_in_rest'], $option);
        }
    }

    public function testCodeThatWritesSettingsGetsThemSanitized(): void
    {
        update_option('zavyn_security', ['headers' => 'on', 'audit_max' => '500']);

        self::assertSame(1, get_option('zavyn_security')['headers']);
        self::assertSame(200, get_option('zavyn_security')['audit_max']);
    }
}
