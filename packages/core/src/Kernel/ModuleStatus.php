<?php
declare(strict_types=1);

namespace Zavyn\Core\Kernel;

final class ModuleStatus
{
    /**
     * @param list<string> $missing
     * @param list<string> $blockedBy
     * @param list<string> $conflicts
     * @param list<string> $warnings
     */
    public function __construct(
        public readonly string $id,
        public readonly string $state,
        public readonly ?string $reason = null,
        public readonly array $missing = [],
        public readonly array $blockedBy = [],
        public readonly array $conflicts = [],
        public readonly array $warnings = [],
    ) {}
}
