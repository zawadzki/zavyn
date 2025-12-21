<?php
declare(strict_types=1);

namespace Zavyn\Core\Admin;

use Zavyn\Core\Package;
use Zavyn\Core\Services\Capabilities;
use Zavyn\Core\Admin\Settings\Render\SettingsPage;

final class Menu
{


    public static function register(): void
    {
        add_action('admin_menu', [self::class, 'addParentMenu'], 9);
    }

    public static function addParentMenu(): void
    {
        if (!is_admin() || !Capabilities::canManageZavyn()) {
            return;
        }

        add_menu_page(
            __('Zavyn', Package::TD),
            __('Zavyn', Package::TD),
            'administrator',
            Package::PARENT_SLUG,
            [SettingsPage::class, 'render'],
            'dashicons-admin-generic',
            999
        );

        add_submenu_page(
            Package::PARENT_SLUG,
            __('Settings', Package::TD),
            __('Settings', Package::TD),
            'administrator',
            Package::PARENT_SLUG,
            [SettingsPage::class, 'render'],
            0
        );

        do_action('zavyn/admin/menu', Package::PARENT_SLUG);
    }
}
