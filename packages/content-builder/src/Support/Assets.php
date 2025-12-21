<?php
declare(strict_types=1);

namespace Zavyn\ContentBuilder\Support;

use Zavyn\Core\Support\PackageAssets;
use Zavyn\ContentBuilder\Package as ContentBuilderPackage;

final class Assets extends PackageAssets
{
    protected static function baseUrl(): string
    {
        return ContentBuilderPackage::url();
    }

    protected static function baseDir(): string
    {
        return ContentBuilderPackage::dir();
    }

    protected static function fallbackVersion(): string
    {
        return ContentBuilderPackage::version();
    }
}
