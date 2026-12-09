<?php
declare(strict_types=1);

namespace Zavyn\Core\Debug;

use Zavyn\Core\Module\ModuleInterface;
use Zavyn\Core\Environment;
use Zavyn\Core\Services\Capabilities;

final class DebugModule implements ModuleInterface
{
    private const DISABLE_CONST = 'ZAVYN_DEBUG_PANEL_DISABLED';
    private const MODULES_OPTION = 'zavyn_modules';

    public static function register(): void
    {
        // hard kill-switch
        if (defined(self::DISABLE_CONST) && constant(self::DISABLE_CONST)) {
            return;
        }

        if (Environment::isDevelopment()) {
            self::hookUi();
            return;
        }

        // production: only for managers and only if module toggle is enabled
        if (!is_user_logged_in() || !Capabilities::canManageZavyn()) {
            return;
        }

        if (!self::isDebugModuleEnabled()) {
            return;
        }

        self::hookUi();
    }

    public static function boot(): void
    {
        // no-op
    }

    private static function hookUi(): void
    {
        add_action('admin_bar_menu', [DebugPanel::class, 'registerAdminBar'], 100);
        add_action('admin_menu', [DebugPanel::class, 'registerPage']);
    }

    private static function isDebugModuleEnabled(): bool
    {
        $mods = get_option(self::MODULES_OPTION);
        if (!is_array($mods)) {
            return false;
        }

        return !empty($mods['debug']);
    }
}
