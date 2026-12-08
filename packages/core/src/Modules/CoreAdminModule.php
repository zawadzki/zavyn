<?php
declare(strict_types=1);

namespace Zavyn\Core\Modules;

use Zavyn\Core\Admin\Settings\Store\SettingsStore;
use Zavyn\Core\Admin\Settings\Store\HandoverProfile;
use Zavyn\Core\Admin\Settings\Store\SettingsTransfer;
use Zavyn\Core\Admin\Branding;
use Zavyn\Core\Admin\Header;
use Zavyn\Core\Admin\LicensePanel;
use Zavyn\Core\Services\License;
use Zavyn\Core\Services\Updates;
use Zavyn\Core\Admin\Menu;
use Zavyn\Core\Admin\Notices\IntegrityNotices;
use Zavyn\Core\Admin\Notices\SetupNotice;
use Zavyn\Core\Contracts\ZavynModule;

final class CoreAdminModule implements ZavynModule
{
    public static function register(): void
    {
        // Before the guard: wp-cron requests are not admin requests, and WordPress checks for updates from cron.
        License::registerCron();
        Updates::register();
        Branding::register(); // declares white_label as Pro wherever Branding is read

        if (!is_admin()) return;

        LicensePanel::register();
        SettingsStore::register();
        SettingsTransfer::register();
        HandoverProfile::register();
        Header::register();
        Menu::register();
        IntegrityNotices::register();
        SetupNotice::register();
    }

    public static function boot(): void {}
}
