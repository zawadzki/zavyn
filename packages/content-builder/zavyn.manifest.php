<?php
declare(strict_types=1);

use Zavyn\ContentBuilder\ContentBuilderModule;

return [
    'id'          => 'content-builder',
    'name'        => 'Zavyn Content Builder',
    'description' => 'ACF-powered content builder module.',
    'package'     => 'zavyn/content-builder',
    'version'     => '0.1.0',
    'module'      => ContentBuilderModule::class,
    'priority'    => 20,
    'requires'    => ['core'],
    'provides'    => ['content-builder'],
    'enabled'     => true,
    'tags'        => ['content'],
];
