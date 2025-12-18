<?php
declare(strict_types=1);

namespace Zavyn\Core\Debug\Collectors;

use Zavyn\Core\Services\Features;

final class FlagsCollector
{
    public static function collect(): array
    {
        return [
            'defaults' => Features::defaults(),
            'enabled'  => Features::resolved(),
            'stored'   => Features::all(),
        ];
    }
}
