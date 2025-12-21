<?php
declare(strict_types=1);

namespace Zavyn\Core\Admin\Settings\Schema\DTO;

final class Section
{
    public function __construct(
        public string $id,
        public string $tabId,
        public string $title,
        public string $description = '',
        public int $priority = 10,
    ) {
        $this->id    = trim($this->id);
        $this->tabId = trim($this->tabId);

        if ($this->id === '') {
            throw new \InvalidArgumentException('Section id cannot be empty.');
        }
        if ($this->tabId === '') {
            throw new \InvalidArgumentException('Section tabId cannot be empty.');
        }
    }
}
