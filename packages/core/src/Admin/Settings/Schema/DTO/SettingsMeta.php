<?php
declare(strict_types=1);

namespace Zavyn\Core\Admin\Settings\Schema\DTO;

final class SettingsMeta
{
    /**
     * @param array<string,mixed> $defaults
     * @param callable(mixed):array<string,mixed> $sanitize
     */
    public function __construct(
        public string $option,
        public string $group,
        public string $page,
        public array $defaults,
        public mixed $sanitize,
        public ?string $panelId = null,
    ) {
        $this->option = trim($this->option);
        $this->group  = trim($this->group);
        $this->page   = trim($this->page);

        if ($this->option === '') {
            throw new \InvalidArgumentException('SettingsMeta option cannot be empty.');
        }
        if ($this->group === '') {
            throw new \InvalidArgumentException('SettingsMeta group cannot be empty.');
        }
        if ($this->page === '') {
            throw new \InvalidArgumentException('SettingsMeta page cannot be empty.');
        }
    }
}
