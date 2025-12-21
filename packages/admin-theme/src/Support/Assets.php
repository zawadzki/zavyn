<?php
declare(strict_types=1);

namespace Zavyn\AdminTheme\Support;

use Zavyn\Core\Support\PackageAssets;
use Zavyn\AdminTheme\Package as AdminThemePackage;

final class Assets extends PackageAssets
{
    protected static function baseUrl(): string
    {
        return AdminThemePackage::url();
    }

    protected static function baseDir(): string
    {
        return AdminThemePackage::dir();
    }

    protected static function fallbackVersion(): string
    {
        return (string) AdminThemePackage::version();
    }
}
