<?php
declare(strict_types=1);

use Zavyn\AdminTheme\AdminThemeModule;

return [
    'id'          => 'admin-theme',
    'name'        => 'Zavyn Admin Theme',
    'description' => 'WP-Admin UI customization and styling.',
    'package'     => 'zavyn/admin-theme',
    'version'     => '0.1.2',
    'module'      => AdminThemeModule::class,
    'priority'    => 20,
    'requires'    => ['core'],
    'provides'    => ['admin-ui'],
    'enabled'     => true,
    'tags'        => ['ui'],
];
