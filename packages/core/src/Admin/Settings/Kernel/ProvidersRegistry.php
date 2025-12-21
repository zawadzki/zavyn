<?php
declare(strict_types=1);

namespace Zavyn\Core\Admin\Settings\Kernel;

use Zavyn\Core\Admin\Settings\Contracts\SettingsProvider;

final class ProvidersRegistry
{
    /** @var array<class-string<SettingsProvider>> */
    private array $providers = [];

    /** @param class-string<SettingsProvider> $provider */
    public function addProvider(string $provider): void
    {
        if (!is_subclass_of($provider, SettingsProvider::class)) {
            throw new \InvalidArgumentException("Settings provider must implement SettingsProvider: {$provider}");
        }
        if (!in_array($provider, $this->providers, true)) {
            $this->providers[] = $provider;
        }
    }

    /** @return array<class-string<SettingsProvider>> */
    public function providers(): array
    {
        return $this->providers;
    }
}
