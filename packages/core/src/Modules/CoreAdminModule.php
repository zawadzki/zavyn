<?php
declare(strict_types=1);

namespace Zavyn\Core\Modules;

use Zavyn\Core\Admin\Settings\Store\SettingsStore;
use Zavyn\Core\Admin\Settings\Kernel\ProvidersRegistry;
use Zavyn\Core\Admin\Settings\ModulesProvider;
use Zavyn\Core\Admin\Header;
use Zavyn\Core\Admin\Menu;
use Zavyn\Core\Admin\Notices\IntegrityNotices;
use Zavyn\Core\Module\ModuleInterface;

final class CoreAdminModule implements ModuleInterface
{
    public static function register(): void
    {
        if (!is_admin()) return;

        SettingsStore::register();
        add_action('zavyn/settings/register_providers', static function (ProvidersRegistry $r): void {
            $r->addProvider(ModulesProvider::class);
        }, 5);
        Header::register();
        Menu::register();
        IntegrityNotices::register();
    }

    public static function boot(): void {}
}
