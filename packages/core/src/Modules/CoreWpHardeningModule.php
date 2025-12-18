<?php
declare(strict_types=1);

namespace Zavyn\Core\Modules;

use Zavyn\Core\Contracts\ZavynModule;
use Zavyn\Core\Wp\Security\AuthPolicy;
use Zavyn\Core\Wp\Security\Hardening;
use Zavyn\Core\Wp\Security\SvgUploads;
use Zavyn\Core\Wp\Security\UploadMimes;

final class CoreWpHardeningModule implements ZavynModule
{
    public static function register(): void
    {
        UploadMimes::register();
        SvgUploads::register();
        AuthPolicy::register();
        Hardening::register();
    }

    public static function boot(): void {}
}
