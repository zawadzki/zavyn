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
use Zavyn\Core\Admin\Header;
use Zavyn\Core\Admin\LicensePanel;
use Zavyn\Core\Admin\SiteCareWidget;
use Zavyn\Core\Services\License;
use Zavyn\Core\Services\ReportEmail;
use Zavyn\Core\Services\Updates;
use Zavyn\Core\Admin\Menu;
use Zavyn\Core\Admin\Notices\IntegrityNotices;
use Zavyn\Core\Admin\Notices\SetupNotice;
use Zavyn\Core\Contracts\ZavynModule;
use Zavyn\Core\Debug\Diagnostics;

final class CoreAdminModule implements ZavynModule
{
    public static function register(): void
    {
        // Before the guard: wp-cron requests are not admin requests, and WordPress checks for updates from cron.
        License::registerCron();
        Updates::register();
        Branding::register(); // declares white_label as Pro wherever Branding is read
        // Attach every provider sanitizer on all requests, so update_option() from WP-CLI, cron, REST or another
        // plugin is checked the same way as the settings form (admin_init only runs in wp-admin).
        add_action('init', [SettingsRegistrar::class, 'registerOptions'], 1);
        add_action('init', [HandoverLibrary::class, 'registerOption'], 1);
        ReportEmail::register(); // sent by WP-Cron, which runs outside wp-admin
        add_action('init', [ReportEmail::class, 'registerOption'], 1);

        if (!is_admin()) return;

        LicensePanel::register();
        SiteCareWidget::register();
        SettingsStore::register();
        SettingsTransfer::register();
        HandoverProfile::register();
        HandoverLibrary::register();
        NetworkHandover::register();
        Diagnostics::register();
        Header::register();
        Menu::register();
        IntegrityNotices::register();
        SetupNotice::register();
    }

    public static function boot(): void {}
}
