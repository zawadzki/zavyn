<?php
declare(strict_types=1);

namespace Zavyn\ContentBuilder;

use Zavyn\Core\Kernel;
use Zavyn\Core\Support\Hooks;
use Zavyn\Core\Contracts\ZavynModule;
use Zavyn\ContentBuilder\Acf\FieldGroups;
use Zavyn\ContentBuilder\I18n\AcfTranslations;

final class ContentBuilderModule implements ZavynModule
{
    private static bool $booted = false;

    public static function register(): void
    {
        $kernel = Kernel::instance();
        $hooks  = new Hooks($kernel);

        // Always register ACF JSON + location/layout filters.
        FieldGroups::register($hooks);

        // If ACF/SCF is available now, boot.
        if (self::hasAcfOrScf()) {
            self::bootOnce();
            return;
        }

        // No ACF: show admin notice
        $hooks->action(Package::ID, 'admin_notices', [self::class, 'noticeMissingAcf'], 10, 0);
    }

    public static function boot(): void
    {
        // runtime-only hooks could go here later
    }

    private static function bootOnce(): void
    {
        if (self::$booted) return;
        self::$booted = true;

        Setup::register();
        AcfTranslations::boot();
    }

    private static function hasAcfOrScf(): bool
    {
        return function_exists('get_field')
            || function_exists('acf_add_local_field_group')
            || class_exists('ACF')
            || class_exists('SCF')
            || class_exists('\\SCF\\SCF');
    }

    public static function noticeMissingAcf(): void
    {
        if (!is_admin()) return;

        echo '<div class="notice notice-warning"><p>';
        echo esc_html__('Zavyn Content Builder requires Advanced Custom Fields or Secure Custom Fields.', Package::TD);
        echo '</p></div>';
    }
}
