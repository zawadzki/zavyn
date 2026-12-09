<?php
declare(strict_types=1);

use Zavyn\ContentBuilder\ContentBuilderModule;

return [
    'id'          => 'content-builder',
    'name'        => 'Zavyn Content Builder',
    'description' => 'ACF-powered content builder module.',
    'package'     => 'zavyn/content-builder',
    'version'     => '1.0.0-rc.3',
    'module'      => ContentBuilderModule::class,
    'priority'    => 30,
    'requires'    => ['core'],
    'requiresAny' => ['acf', 'scf'],
    'optional'    => ['acf', 'scf'],
    'provides'    => ['content-builder', 'acf-json'],
    'enabled'     => true,
    'tags'        => ['content', 'acf'],
];
