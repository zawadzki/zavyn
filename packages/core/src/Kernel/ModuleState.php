<?php
declare(strict_types=1);

namespace Zavyn\Core\Kernel;

final class ModuleState
{
    public const ACTIVE   = 'active';
    public const DEGRADED = 'degraded';
    public const INACTIVE = 'inactive';
}
