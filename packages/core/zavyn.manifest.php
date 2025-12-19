<?php
declare(strict_types=1);

use Zavyn\Core\Kernel;

return [
    'id'          => 'core',
    'name'        => 'Zavyn Core',
    'description' => 'Core framework and kernel for Zavyn suite.',
    'package'     => 'zavyn/core',
    'version'     => ZAVYN_CORE_VERSION ?? null,
    'module'      => null,
    'priority'    => 0,
    'requires'    => [],
    'provides'    => ['kernel', 'core'],
    'enabled'     => true,
    'tags'        => ['core', 'kernel'],
];
