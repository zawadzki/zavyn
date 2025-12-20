<?php
declare(strict_types=1);

namespace Zavyn\ContentBuilder;

use Zavyn\Core\Admin\Settings\SettingSpec;
use Zavyn\Core\Admin\Settings\SettingsRegistry;
use Zavyn\Core\Contracts\ZavynModule;
use Zavyn\Core\Kernel;
use Zavyn\Core\Services\Features;
use Zavyn\Core\Support\Hooks;
use Zavyn\ContentBuilder\Acf\FieldGroups;
use Zavyn\ContentBuilder\Cpt\NewsPostType;
use Zavyn\ContentBuilder\I18n\AcfTranslations;
use Zavyn\ContentBuilder\Settings\ContentBuilderSettings;
use Zavyn\ContentBuilder\Settings\ContentBuilderSettingsFields;
use Zavyn\ContentBuilder\Shortcode\ContentBuilderShortcode;

final class ContentBuilderModule implements ZavynModule
{
    public static function register(): void
    {
        $kernel = Kernel::instance();
        $hooks  = new Hooks($kernel);

        // Feature defaults
        $hooks->filter(Package::ID, 'zavyn/features/defaults', [self::class, 'registerFeatureDefaults'], 10, 1);

        // Always register ACF JSON + location/layout filters
        FieldGroups::register($hooks);

        // Gate the whole module by feature flag
        if (!Features::enabled('content_builder_enabled', true)) {
            return;
        }

        // Settings contract
        SettingsRegistry::register(new SettingSpec(
            key: Package::KEY,
            option: Package::OPTION,
            group: Package::GROUP_SLUG,
            page: Package::PAGE_SLUG,
            section: Package::SECTION_ID,
            capability: 'manage_options',
            defaults: Package::DEFAULTS,
            sanitize: [ContentBuilderSettingsFields::class, 'sanitize'],
            autoload: false,
            type: 'array',
        ));

        // If ACF/SCF missing, show notice
        if (!self::hasAcfOrScf()) {
            $hooks->action(Package::ID, 'admin_notices', [self::class, 'noticeMissingAcf'], 10, 0);
            return;
        }

        // Module wiring
        Setup::register($hooks);
        ContentBuilderSettings::register($hooks);
        NewsPostType::register($hooks);
        ContentBuilderShortcode::register($hooks);

        AcfTranslations::register($hooks);
    }

    public static function boot(): void
    {
        // reserved
    }

    /** @param array<string,mixed> $defaults @return array<string,mixed> */
    public static function registerFeatureDefaults(array $defaults): array
    {
        $mine = [
            'content_builder_enabled' => true,
        ];

        return $defaults + $mine;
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
        if (!current_user_can('activate_plugins')) return;

        echo '<div class="notice notice-warning"><p>';
        echo esc_html__('Zavyn Content Builder requires Advanced Custom Fields or Secure Custom Fields.', Package::TD);
        echo '</p></div>';
    }
}
