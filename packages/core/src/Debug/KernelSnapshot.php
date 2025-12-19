<?php
declare(strict_types=1);

namespace Zavyn\Core\Debug;

use Zavyn\Core\Kernel;

final class KernelSnapshot
{
    /** @return array<string,mixed> */
    public static function collect(): array
    {
        $k = Kernel::instance();

        $manifests = array_map(function ($m) {
            return [
                'id' => $m->id,
                'name' => $m->name,
                'module' => $m->moduleClass,
                'priority' => $m->priority,
                'requires' => $m->requires,
                'provides' => $m->provides,
                'enabled' => $m->enabled,
                'tags' => $m->tags,
                'source' => $m->source,
            ];
        }, $k->manifests());

        return [
            'kernel' => [
                'state'     => $k->state(),
                'disabled'  => $k->disabledModules(),
                'modules'   => $k->modules(),
                'meta'      => $k->meta(),
                'events'    => $k->events(),
                'manifests' => $manifests,
            ],
        ];
    }
}
