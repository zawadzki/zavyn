<?php
declare(strict_types=1);

namespace Zavyn\Core\Admin\Settings;

final class SettingsAccessor
{
    public function __construct(private readonly string $key) {}

    /** @return array<string,mixed> */
    public function all(): array
    {
        return SettingsRegistry::all($this->key);
    }

    public function value(string $field, mixed $fallback = null): mixed
    {
        return SettingsRegistry::value($this->key, $field, $fallback);
    }

    public function enabled(string $field): bool
    {
        return SettingsRegistry::enabled($this->key, $field);
    }

    public function spec(): SettingSpec
    {
        return SettingsRegistry::spec($this->key);
    }
}
