<?php
declare(strict_types=1);

namespace Zavyn\Core\Admin\Settings\Schema\DTO;

final class Tab
{
    public function __construct(
        public string $id,
        public string $label,
        public int $priority = 10,
        public ?string $panelId = null,
    ) {
        $this->id = trim($this->id);
        if ($this->id === '') {
            throw new \InvalidArgumentException('Tab id cannot be empty.');
        }
    }
}
