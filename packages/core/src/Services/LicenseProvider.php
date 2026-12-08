<?php
declare(strict_types=1);

namespace Zavyn\Core\Services;

/**
 * A remote licence server. Each call returns ['status' => License::STATUS_*] plus optional 'expires'
 * (store date string or 'lifetime'). Return License::UNREACHABLE when the server gave no usable answer,
 * so License keeps the last verdict and the offline grace applies.
 * Swap the provider with the zavyn/license/provider filter.
 */
interface LicenseProvider
{
    /** @return array{status:string, expires?:string} */
    public function activate(string $key, string $siteUrl): array;

    /** @return array{status:string, expires?:string} */
    public function check(string $key, string $siteUrl): array;

    /** @return array{status:string, expires?:string} */
    public function deactivate(string $key, string $siteUrl): array;

    /**
     * Latest release of one plugin for this licence, or null when the server gave no usable answer.
     *
     * @return array{version:string, package:string, url:string}|null
     */
    public function latest(string $key, string $siteUrl, string $slug, string $name): ?array;
}
