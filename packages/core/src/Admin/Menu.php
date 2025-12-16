<?php
declare(strict_types=1);

namespace Zavyn\Core\Admin;

final class Menu
{
    public const PARENT_SLUG = 'zavyn';

    public static function register(): void
    {
        // Needs to run in admin only
        add_action('admin_menu', [self::class, 'addParentMenu'], 9);
    }

    public static function addParentMenu(): void
    {
        if (!is_admin()) {
            return;
        }

        // Admins only
        if (!current_user_can('administrator')) {
            return;
        }

        add_menu_page(
            __('Zavyn', 'zavyn-core'),
            __('Zavyn', 'zavyn-core'),
            'administrator',
            self::PARENT_SLUG,
            [self::class, 'renderHub'],
            'dashicons-admin-generic',
            999
        );

        add_submenu_page(
            self::PARENT_SLUG,
            __('Settings', 'zavyn-core'),
            __('Settings', 'zavyn-core'),
            'administrator',
            self::PARENT_SLUG,
            [self::class, 'renderHub'],
            0
        );

        do_action('zavyn/admin/menu', self::PARENT_SLUG);
    }

    public static function renderHub(): void
    {
        if (!current_user_can('administrator')) {
            return;
        }

        echo '<div class="z-wrap">';
        echo '<div class="z-wrap-header">';
        echo '<h1 class="z-title"><i class="wp-menu-image dashicons-before dashicons-admin-generic"></i>' . esc_html__('Zavyn', 'zavyn-core') . '</h1>';
        echo '<p class="z-settings-description">' . esc_html__('Settings hub.', 'zavyn-core') . '</p>';
        echo '</div>';
        do_action('zavyn/admin/settings/panels');
        echo '</div>';
    }
}
