<?php
declare(strict_types=1);

namespace Zavyn\Core\Admin;

use Zavyn\Core\Package;
use Zavyn\Core\Services\Capabilities;
use Zavyn\Core\Services\License;
use Zavyn\Core\Admin\Settings\Render\SettingsPage;

final class Menu
{
    public const DEBUG_SLUG = 'zavyn-debug';

    public static function register(): void
    {
        add_action('admin_menu', [self::class, 'addParentMenu'], 9);
        add_action('admin_menu', [self::class, 'simplify'], 999);
    }

    public static function addParentMenu(): void
    {
        if (!is_admin() || !Capabilities::canManageZavyn()) {
            return;
        }

        add_menu_page(
            Branding::name(),
            Branding::name(),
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

    /**
     * Agency: users with a role listed in zavyn/menu/simplified_roles (Admin Theme's setting) do not see the Zavyn
     * settings and Debug menus. Hidden, not blocked: remove_menu_page() keeps the pages registered, so a direct URL
     * still opens them for users whose capabilities allow it.
     */
    public static function simplify(): void
    {
        if (self::simplified()) {
            remove_menu_page(Package::PARENT_SLUG);
            remove_submenu_page('tools.php', self::DEBUG_SLUG);
        }
    }

    /** True for the current user when the Agency licence allows it and one of their roles is listed. */
    public static function simplified(): bool
    {
        if (!License::allows(License::AGENCY) || !is_user_logged_in()) {
            return false;
        }
        return self::hidesFor((array) wp_get_current_user()->roles, (array) apply_filters('zavyn/menu/simplified_roles', []));
    }

    /** @param list<string> $userRoles @param list<string> $simplifiedRoles */
    public static function hidesFor(array $userRoles, array $simplifiedRoles): bool
    {
        return array_intersect(array_map('strval', $userRoles), array_map('strval', $simplifiedRoles)) !== [];
    }
}
