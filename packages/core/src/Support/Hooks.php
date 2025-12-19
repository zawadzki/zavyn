<?php
declare(strict_types=1);

namespace Zavyn\Core\Support;

use Zavyn\Core\Kernel;

final class Hooks
{
    public function __construct(private Kernel $kernel) {}

    public function action(string $moduleId, string $tag, callable $cb, int $priority = 10, int $args = 1): void
    {
        if (!$this->isRuntimeEnabled($moduleId)) return;

        add_action($tag, $cb, $priority, $args);
        $this->kernel->setMetaHook($moduleId, 'action', $tag, $priority, $cb, $args); // see below
    }

    public function filter(string $moduleId, string $tag, callable $cb, int $priority = 10, int $args = 1): void
    {
        if (!$this->isRuntimeEnabled($moduleId)) return;

        add_filter($tag, $cb, $priority, $args);
        $this->kernel->setMetaHook($moduleId, 'filter', $tag, $priority, $cb, $args);
    }

    private function isRuntimeEnabled(string $moduleId): bool
    {
        // module is disabled => never attach
        return !isset($this->kernel->disabledModules()[$moduleId]);
    }
}
