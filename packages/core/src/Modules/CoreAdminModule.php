<?php
declare(strict_types=1);

namespace Zavyn\Core\Modules;

use Zavyn\Core\Contracts\ZavynModule;
use Zavyn\Core\Admin\Ajax\UserSearch;
use Zavyn\Core\Admin\Menu;
use Zavyn\Core\Admin\SettingsStore;
use Zavyn\Core\Admin\Notices\IntegrityNotices;
use Zavyn\Core\Setup;

final class CoreAdminModule implements ZavynModule
{
    public static function register(): void
    {
        if (!is_admin()) return;

        UserSearch::register();
        Setup::register();
        SettingsStore::register();
        Menu::register();
        IntegrityNotices::register();
    }

    public static function boot(): void {}
}
