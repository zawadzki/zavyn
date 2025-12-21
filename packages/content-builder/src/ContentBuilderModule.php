<?php
declare(strict_types=1);

namespace Zavyn\ContentBuilder;

use Zavyn\ContentBuilder\Package as ContentBuilderPackage;
use Zavyn\ContentBuilder\Acf\FieldGroups;
use Zavyn\ContentBuilder\Admin\Settings\ContentBuilderProvider;
use Zavyn\ContentBuilder\Cpt\NewsPostType;
use Zavyn\ContentBuilder\I18n\AcfTranslations;
use Zavyn\ContentBuilder\Shortcode\ContentBuilderShortcode;
use Zavyn\Core\Admin\Settings\Kernel\ProvidersRegistry;
use Zavyn\Core\Contracts\ZavynModule;
use Zavyn\Core\Kernel;
use Zavyn\Core\Services\Features;
use Zavyn\Core\Support\Hooks;

final class ContentBuilderModule implements ZavynModule
{
    public static function register(): void
    {
        $kernel = Kernel::instance();
        $hooks  = new Hooks($kernel);

        // Feature defaults
        $hooks->filter(
            Package::ID,
            'zavyn/features/defaults',
            [self::class, 'registerFeatureDefaults'],
            10,
            1
        );

        add_action('zavyn/settings/register_providers', static function (ProvidersRegistry $r): void {
            $r->addProvider(ContentBuilderProvider::class);
        }, 10);

        // Always register ACF JSON + location/layout filters (even when disabled)
        FieldGroups::register($hooks);

        // Gate the module by feature flag
        if (!Features::enabled('content_builder_enabled', true)) {
            return;
        }

        // If ACF/SCF missing, show notice and do not boot editor/runtime integration
        if (!self::hasAcfOrScf()) {
            $hooks->action(Package::ID, 'admin_notices', [self::class, 'noticeMissingAcf'], 10, 0);
            return;
        }

        // Module wiring
        Setup::register($hooks);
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
        return $defaults + [
                'content_builder_enabled' => true,
            ];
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
        if (!is_admin()) {
            return;
        }
        if (!current_user_can('activate_plugins')) {
            return;
        }

        echo '<div class="notice notice-warning"><p>';
        echo esc_html__(
            'Zavyn Content Builder requires Advanced Custom Fields or Secure Custom Fields.',
            ContentBuilderPackage::TD
        );
        echo '</p></div>';
    }
}
