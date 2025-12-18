<?php
declare(strict_types=1);

namespace Zavyn\ContentBuilder;

use Zavyn\ContentBuilder\Package;
use Zavyn\ContentBuilder\Acf\FieldGroups;
use Zavyn\ContentBuilder\I18n\AcfTranslations;

final class Plugin
{
    private static bool $inited = false;

    // ACF JSON filters can be registered immediately
    public static function registerAcfJson(): void
    {
        FieldGroups::register();
    }

    // Attach hooks that will initialize ContentBuilder when ACF becomes available
    public static function maybeInitHooks(): void
    {
        // If ACF already loaded, init immediately
        if (self::hasAcfOrScf()) {
            self::initOnce();
            return;
        }

        // Wait for ACF init
        add_action('acf/init', static function (): void {
            if (Plugin::$inited) {
                return;
            }

            if (!Plugin::hasAcfOrScf()) {
                add_action('admin_notices', [Plugin::class, 'noticeMissingAcf']);
                return;
            }

            Plugin::initOnce();
        }, 20);
    }

    private static function initOnce(): void
    {
        if (self::$inited) return;
        self::$inited = true;

        Setup::register();
        AcfTranslations::boot();
    }

    private static function hasAcfOrScf(): bool
    {
        if (function_exists('get_field') || function_exists('acf_add_local_field_group')) {
            return true;
        }

        return class_exists('ACF') || class_exists('SCF') || class_exists('\\SCF\\SCF');
    }

    public static function noticeMissingAcf(): void
    {
        if (!is_admin()) {
            return;
        }

        echo '<div class="notice notice-warning"><p>';
        echo esc_html__('Zavyn Content Builder requires Advanced Custom Fields or Secure Custom Fields.', Package::TD);
        echo '</p></div>';
    }
}
