<?php
declare(strict_types=1);

namespace Zavyn\Core\Modules;

use Zavyn\Core\Admin\Settings\Kernel\SettingsRegistrar;
use Zavyn\Core\Admin\Settings\Store\SettingsStore;
use Zavyn\Core\Admin\Settings\Store\HandoverLibrary;
use Zavyn\Core\Admin\Settings\Store\HandoverProfile;
use Zavyn\Core\Admin\Settings\Store\NetworkHandover;
use Zavyn\Core\Admin\Settings\Store\SettingsTransfer;
use Zavyn\Core\Admin\Branding;
use Zavyn\Core\Admin\Settings\Kernel\ProvidersRegistry;
use Zavyn\Core\Admin\Settings\ModulesProvider;
use Zavyn\Core\Admin\Header;
use Zavyn\Core\Admin\SiteCareWidget;
use Zavyn\Core\Services\ReportEmail;
use Zavyn\Core\Admin\Menu;
use Zavyn\Core\Admin\Notices\IntegrityNotices;
use Zavyn\Core\Admin\Notices\SetupNotice;
use Zavyn\Core\Debug\Diagnostics;
use Zavyn\Core\Module\ModuleInterface;

final class CoreAdminModule implements ModuleInterface
{
    public static function register(): void
    {
        Branding::register(); // declares the white_label feature default
        // Attach every provider sanitizer on all requests, so update_option() from WP-CLI, cron, REST or another
        // plugin is checked the same way as the settings form (admin_init only runs in wp-admin).
        add_action('init', [SettingsRegistrar::class, 'registerOptions'], 1);
        add_action('init', [HandoverLibrary::class, 'registerOption'], 1);
        ReportEmail::register(); // sent by WP-Cron, which runs outside wp-admin
        add_action('init', [ReportEmail::class, 'registerOption'], 1);

        if (!is_admin()) return;

        SiteCareWidget::register();
        SettingsStore::register();
        SettingsTransfer::register();
        HandoverProfile::register();
        HandoverLibrary::register();
        NetworkHandover::register();
        Diagnostics::register();
        add_action('zavyn/settings/register_providers', static function (ProvidersRegistry $r): void {
            $r->addProvider(ModulesProvider::class);
        }, 5);
        Header::register();
        Menu::register();
        IntegrityNotices::register();
        SetupNotice::register();
    }

    public static function boot(): void {}
}
