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

    /** Pro or free through the zavyn/license/is_pro filter, with $proFeatures declared as requires_pro. */
    protected function pro(bool $on, string ...$proFeatures): void
    {
        $this->filter('zavyn/license/is_pro', static fn(): bool => $on);
        $this->filter('zavyn/features/defaults', static fn(array $d): array => $d + array_fill_keys(
            $proFeatures,
            ['default' => true, 'requires_pro' => true]
        ));
    }
}
