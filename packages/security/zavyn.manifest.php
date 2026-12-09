<?php
declare(strict_types=1);

use Zavyn\Security\SecurityModule;

return [
    'id'          => 'security',
    'name'        => 'Zavyn Security',
    'description' => 'XmlRpcProtection toggles and security defaults.',
    'package'     => 'zavyn/security',
    'version'     => '1.0.0-rc.1',
    'module'      => SecurityModule::class,
    'priority'    => 10,
    'requires'    => ['core'],
    'optional'    => [],
    'requiresAny' => [],
    'provides'    => ['security', 'hardening'],
    'enabled'     => true,
    'tags'        => ['security'],
];
