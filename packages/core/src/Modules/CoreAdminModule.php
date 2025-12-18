<?php
declare(strict_types=1);

namespace Zavyn\Core\Modules;

use Zavyn\Core\Debug\DebugModule;
use Zavyn\Core\Setup;
use Zavyn\Core\Admin\SettingsStore;
use Zavyn\Core\Admin\Header;
use Zavyn\Core\Admin\Menu;
use Zavyn\Core\Admin\Notices\IntegrityNotices;
use Zavyn\Core\Contracts\ZavynModule;

final class CoreAdminModule implements ZavynModule
{
    public static function register(): void
    {
        if (!is_admin()) return;

        Setup::register();
        SettingsStore::register();
        Header::register();
        Menu::register();
        IntegrityNotices::register();
    }

    public static function boot(): void {}
}
