<?php
declare(strict_types=1);

namespace Zavyn\Core\Admin;

use Zavyn\Core\Services\Capabilities;

final class Menu
{
    public const PARENT_SLUG = 'zavyn';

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
            __('Zavyn', 'zavyn-core'),
            __('Zavyn', 'zavyn-core'),
            'administrator',
            self::PARENT_SLUG,
            [SettingsHub::class, 'render'],
            'dashicons-admin-generic',
            999
        );

        add_submenu_page(
            self::PARENT_SLUG,
            __('SettingsStore', 'zavyn-core'),
            __('SettingsStore', 'zavyn-core'),
            'administrator',
            self::PARENT_SLUG,
            [SettingsHub::class, 'render'],
            0
        );

        do_action('zavyn/admin/menu', self::PARENT_SLUG);
    }
}
