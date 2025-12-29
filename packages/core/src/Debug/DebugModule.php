<?php
declare(strict_types=1);

namespace Zavyn\Core\Debug;

use Zavyn\Core\Module\ModuleInterface;
use Zavyn\Core\Environment;

final class DebugModule implements ModuleInterface
{
    public static function register(): void
    {
        if (!Environment::isDevelopment()) {
            return;
        }

        add_action('admin_bar_menu', [DebugPanel::class, 'registerAdminBar'], 100);
        add_action('admin_menu', [DebugPanel::class, 'registerPage']);
    }

    public static function boot(): void
    {
        // no-op for now
    }
}
