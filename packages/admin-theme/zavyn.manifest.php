<?php
declare(strict_types=1);

use Zavyn\AdminTheme\AdminThemeModule;

return [
    'id'          => 'admin-theme',
    'name'        => 'Zavyn Admin Theme',
    'description' => 'WP-Admin UI customization and styling.',
    'package'     => 'zavyn/admin-theme',
    'version'     => '1.0.0-rc.2',
    'module'      => AdminThemeModule::class,
    'priority'    => 20,
    'requires'    => ['core'],
    'optional'    => [],
    'requiresAny' => [],
    'provides'    => ['admin-theme'],
    'enabled'     => true,
    'tags'        => ['admin'],
];
