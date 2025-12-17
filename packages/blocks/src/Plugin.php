<?php
declare(strict_types=1);

namespace Zavyn\Blocks;

use Zavyn\Blocks\Acf\FieldGroups;
use Zavyn\Blocks\I18n\AcfTranslations;

final class Plugin
{
    private static bool $booted = false;
    private static bool $inited = false;

    public static function boot(): void
    {
        if (self::$booted) {
            return;
        }
        self::$booted = true;

        // register ACF JSON filters early
        FieldGroups::register();

        add_action('plugins_loaded', [self::class, 'maybeInit'], 20);
        if (did_action('plugins_loaded') > 0) {
            self::maybeInit();
        }
    }

    public static function maybeInit(): void
    {
        if (self::$inited) {
            return;
        }

        if (self::hasAcfOrScf()) {
            self::$inited = true;
            self::init();
            return;
        }

        // Wait for ACF init (works for both ACF and SCF in practice)
        add_action('acf/init', static function (): void {
            static $noticeHooked = false;

            if (Plugin::$inited) {
                return;
            }

            if (!Plugin::hasAcfOrScf()) {
                if (!$noticeHooked) {
                    $noticeHooked = true;
                    add_action('admin_notices', [Plugin::class, 'noticeMissingAcf']);
                }
                return;
            }

            Plugin::$inited = true;
            Plugin::init();
        }, 20);
    }

    private static function init(): void
    {
        Setup::register();
        AcfTranslations::boot();
    }

    private static function hasAcfOrScf(): bool
    {
        if (function_exists('get_field') || function_exists('acf_add_local_field_group')) {
            return true;
        }

        return class_exists('ACF') || class_exists('SCF') || class_exists('\SCF\SCF');
    }

    public static function noticeMissingAcf(): void
    {
        if (!is_admin()) {
            return;
        }

        echo '<div class="notice notice-warning"><p>';
        echo esc_html__('Zavyn Blocks requires Advanced Custom Fields or Secure Custom Fields.', 'zavyn-blocks');
        echo '</p></div>';
    }
}
