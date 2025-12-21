<?php
declare(strict_types=1);

namespace Zavyn\Core\Admin\Settings\Schema\DTO;

final class Field
{
    /**
     * @param array<string,mixed> $args
     */
    public function __construct(
        public string $id,
        public string $sectionId,
        public string $label,
        public string $type,
        public mixed $default = null,
        public array $args = [],
        public int $priority = 10,
    ) {
        $this->id        = trim($this->id);
        $this->sectionId = trim($this->sectionId);
        $this->type      = trim($this->type);

        if ($this->id === '') {
            throw new \InvalidArgumentException('Field id cannot be empty.');
        }
        if ($this->sectionId === '') {
            throw new \InvalidArgumentException('Field sectionId cannot be empty.');
        }
        if ($this->type === '') {
            throw new \InvalidArgumentException('Field type cannot be empty.');
        }
    }
}
