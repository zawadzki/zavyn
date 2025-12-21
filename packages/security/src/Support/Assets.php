<?php
declare(strict_types=1);

namespace Zavyn\Security\Support;

use Zavyn\Core\Support\PackageAssets;
use Zavyn\Security\Package as SecurityPackage;

final class Assets extends PackageAssets
{
    protected static function baseUrl(): string
    {
        return SecurityPackage::url();
    }

    protected static function baseDir(): string
    {
        return SecurityPackage::dir();
    }

    protected static function fallbackVersion(): string
    {
        return (string) SecurityPackage::version();
    }
}
