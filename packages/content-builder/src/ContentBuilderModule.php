<?php
declare(strict_types=1);

namespace Zavyn\ContentBuilder;

use Zavyn\Core\Contracts\ZavynModule;

final class ContentBuilderModule implements ZavynModule
{
    public static function register(): void
    {
        // Register ACF JSON filters early (safe even if ACF isn't active yet)
        Plugin::registerAcfJson();

        // Then start your delayed ACF/SCF bootstrap logic
        Plugin::maybeInitHooks();
    }

    public static function boot(): void {}
}
