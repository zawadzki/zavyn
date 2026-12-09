<?php
declare(strict_types=1);

namespace Zavyn\Tests;

use Zavyn\Core\Services\Features;

abstract class TestCase extends \PHPUnit\Framework\TestCase
{
    protected function setUp(): void
    {
        $GLOBALS['wp_test'] = ['options' => [], 'filters' => [], 'actions' => [], 'mimes' => [], 'post_types' => []];
        Features::resetCache();
    }

    protected function option(string $name, mixed $value): void
    {
        $GLOBALS['wp_test']['options'][$name] = $value;
    }

    protected function filter(string $hook, callable $cb): void
    {
        $GLOBALS['wp_test']['filters'][$hook] = $cb;
        Features::resetCache();
    }
}
