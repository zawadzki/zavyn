<?php
declare(strict_types=1);

namespace Zavyn\Tests\Settings;

use Zavyn\AdminTheme\Admin\Settings\AdminThemeProvider;
use Zavyn\ContentBuilder\Admin\Settings\ContentBuilderProvider;
use Zavyn\Core\Admin\Notices\SetupNotice;
use Zavyn\Core\Admin\Settings\Store\HandoverProfile;
use Zavyn\Core\Admin\Settings\Store\SettingsTransfer;
use Zavyn\Security\Admin\Settings\SecurityOptions;

/** The parts of export() and apply() that choose what moves: the same calls with HandoverProfile::OPTIONS. */
final class HandoverProfileTest extends SettingsTestCase
{
    public function testProfileHoldsBrandingAndHardeningOnly(): void
    {
        self::assertSame(['zavyn_admin_theme', 'zavyn_security'], HandoverProfile::OPTIONS);

        $this->option('zavyn_security', ['headers' => 1, 'svg_allowed_users' => [3]]);
        $this->option('zavyn_admin_theme', ['default_admin_footer' => 'Agency', 'default_avatar_id' => 4]);
        $this->option('zavyn_content_builder', ['cb_enabled_post_types' => ['page']]);
        $this->option('zavyn_license_key', 'ABCD-EFGH-IJKL-MNOP');

        $out = SettingsTransfer::exportOptions(HandoverProfile::OPTIONS);

        self::assertSame(['zavyn_admin_theme', 'zavyn_security'], array_keys($out));
        self::assertSame(['default_admin_footer' => 'Agency'], $out['zavyn_admin_theme']);
        self::assertSame(['headers' => 1], $out['zavyn_security']);
    }

    public function testApplyWritesOnlyProfileOptionsThroughTheirSanitizers(): void
    {
        $this->option('zavyn_content_builder', ['cb_enabled_post_types' => ['post']]);

        $written = SettingsTransfer::importOptions([
            'zavyn_admin_theme'     => ['default_admin_footer' => 'Agency<script>x</script>', 'white_label' => 'on'],
            'zavyn_security'        => ['headers' => 1],
            'zavyn_content_builder' => ['cb_enabled_post_types' => ['page']],
            'zavyn_license_key'     => 'STOLEN',
        ], HandoverProfile::OPTIONS);

        self::assertSame(['zavyn_admin_theme', 'zavyn_security'], $written);
        self::assertSame(1, get_option('zavyn_admin_theme')['white_label']);
        self::assertStringNotContainsString('<script', get_option('zavyn_admin_theme')['default_admin_footer']);
        self::assertSame(['post'], get_option('zavyn_content_builder')['cb_enabled_post_types'], 'not part of a handover');
        self::assertFalse(get_option('zavyn_license_key'));
    }

    /** @return array<string,mixed> */
    private function profile(): array
    {
        return ['zavyn_export' => 1, 'profile' => 'handover', 'hardening' => 'recommended', 'options' => [
            'zavyn_admin_theme' => ['default_admin_footer' => 'Agency'],
            'zavyn_security'    => ['headers' => 1],
        ]];
    }

    public function testAFullApplySaysApplied(): void
    {
        add_action('zavyn/setup/apply_recommended', [SecurityOptions::class, 'applyRecommended']);

        $skipped = HandoverProfile::applyProfile($this->profile());

        self::assertSame([], $skipped);
        self::assertSame(['zavyn_handover' => 'ok'], HandoverProfile::resultArgs('zavyn_handover', $skipped, 'ok'));
        self::assertSame(['success', 'Handover profile applied.'], HandoverProfile::message('ok'));
    }

    public function testASkippedSectionSaysPartlyAppliedAndNamesThePlugin(): void
    {
        $this->providers = [AdminThemeProvider::class, ContentBuilderProvider::class]; // Security not active on this site

        $skipped = HandoverProfile::applyProfile($this->profile());
        $args = HandoverProfile::resultArgs('zavyn_handover', $skipped, 'ok');
        $_GET[HandoverProfile::SKIPPED_ARG] = $args[HandoverProfile::SKIPPED_ARG] . ',bogus<b>';
        $message = HandoverProfile::message($args['zavyn_handover'], HandoverProfile::skippedFromQuery());
        unset($_GET[HandoverProfile::SKIPPED_ARG]);

        self::assertSame(['zavyn_security'], $skipped);
        self::assertSame(['zavyn_handover' => 'partial', HandoverProfile::SKIPPED_ARG => 'zavyn_security'], $args);
        self::assertSame('warning', $message[0] ?? null);
        self::assertStringContainsString('partly applied', $message[1]);
        self::assertStringEndsWith(': Zavyn Security', $message[1], 'names the plugin, drops unknown values');
        self::assertFalse(get_option(SetupNotice::OPTION), 'not fully set up');
    }
}
