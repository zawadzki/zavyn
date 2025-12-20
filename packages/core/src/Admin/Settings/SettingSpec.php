<?php
declare(strict_types=1);

namespace Zavyn\Core\Admin\Settings;

final class SettingSpec
{
    public function __construct(
        public readonly string $key,
        public readonly string $option,
        public readonly string $group,
        public readonly string $page,
        public readonly ?string $section = null,
        public readonly string $capability = 'manage_options',
        /** @var array<string,mixed> */
        public readonly array $defaults = [],
        /** @var callable|null */
        public readonly mixed $sanitize = null,
        public readonly bool $autoload = false,
        public readonly string $type = 'array',
    ) {}
}
