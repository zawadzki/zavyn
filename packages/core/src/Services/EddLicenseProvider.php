<?php
declare(strict_types=1);

namespace Zavyn\Core\Services;

/**
 * Easy Digital Downloads Software Licensing client (see dev decision D-01).
 * Requests: POST edd_action=activate_license|check_license|deactivate_license with license, item_id or
 * item_name, and url. Responses: JSON with success, license (valid, invalid, expired, disabled, inactive,
 * site_inactive, deactivated, failed), error on failed activations (expired, disabled, revoked, missing,
 * no_activations_left, key_mismatch, item_name_mismatch, invalid_item_id), expires, and price_id (the variable
 * price the licence was bought at, as a string; used for the Agency tier).
 */
final class EddLicenseProvider implements LicenseProvider
{
    public function __construct(
        private readonly string $serverUrl,
        private readonly int $itemId = 0,
        private readonly string $itemName = 'Zavyn Pro',
    ) {
    }

    public function activate(string $key, string $siteUrl): array
    {
        $r = $this->call('activate_license', $key, $siteUrl);
        if ($r === null) {
            return ['status' => License::UNREACHABLE];
        }
        if (!empty($r['success']) && ($r['license'] ?? '') === 'valid') {
            return self::withStoreFields(['status' => License::ACTIVE], $r);
        }

        $status = match ((string) ($r['error'] ?? $r['license'] ?? '')) {
            'expired'             => License::EXPIRED,
            'no_activations_left' => License::SITE_LIMIT,
            'disabled', 'revoked' => License::DISABLED,
            default               => License::INVALID,
        };
        return self::withStoreFields(['status' => $status], $r);
    }

    public function check(string $key, string $siteUrl): array
    {
        $r = $this->call('check_license', $key, $siteUrl);
        if ($r === null) {
            return ['status' => License::UNREACHABLE];
        }

        $status = match ((string) ($r['license'] ?? '')) {
            'valid'                     => License::ACTIVE,
            'expired'                   => License::EXPIRED,
            'disabled', 'revoked'       => License::DISABLED,
            'inactive', 'site_inactive' => License::INACTIVE,
            default                     => License::INVALID,
        };
        return self::withStoreFields(['status' => $status], $r);
    }

    public function deactivate(string $key, string $siteUrl): array
    {
        $r = $this->call('deactivate_license', $key, $siteUrl);
        if ($r === null) {
            return ['status' => License::UNREACHABLE];
        }
        return ['status' => ($r['license'] ?? '') === 'deactivated' ? License::INACTIVE : License::INVALID];
    }

    /** EDD get_version answers new_version, package (empty for an invalid licence) and homepage. */
    public function latest(string $key, string $siteUrl, string $slug, string $name): ?array
    {
        $r = $this->call('get_version', $key, $siteUrl, ['slug' => $slug, 'item_name' => $name], ['new_version']);
        if ($r === null || !is_string($r['new_version'])) {
            return null;
        }
        return [
            'version' => $r['new_version'],
            'package' => (string) ($r['package'] ?? $r['download_link'] ?? ''),
            'url'     => (string) ($r['homepage'] ?? $r['url'] ?? ''),
        ];
    }

    /**
     * @param array<string,string> $item item_name for get_version; the licence calls use the licence item
     * @param list<string> $answer fields of which one must be present for the JSON to count as an answer
     * @return array<string,mixed>|null Null when the server could not be reached or did not answer.
     */
    private function call(string $action, string $key, string $siteUrl, array $item = [], array $answer = ['license', 'error']): ?array
    {
        $item = $item ?: ($this->itemId > 0 ? ['item_id' => (string) $this->itemId] : ['item_name' => $this->itemName]);
        $body = ['edd_action' => $action, 'license' => $key, 'url' => $siteUrl] + $item;

        $res = wp_remote_post($this->serverUrl, ['timeout' => 15, 'body' => $body]);
        if (is_wp_error($res) || (int) wp_remote_retrieve_response_code($res) !== 200) {
            return null;
        }

        $data = json_decode((string) wp_remote_retrieve_body($res), true);
        // JSON without an answer (maintenance page, WAF) is not a verdict: keep the grace period running.
        return is_array($data) && array_intersect($answer, array_keys($data)) !== [] ? $data : null;
    }

    /** @param array{status:string} $out @param array<string,mixed> $r @return array{status:string, expires?:string, price_id?:string} */
    private static function withStoreFields(array $out, array $r): array
    {
        if (isset($r['expires']) && is_string($r['expires'])) {
            $out['expires'] = $r['expires'];
        }
        if (isset($r['price_id']) && is_scalar($r['price_id'])) {
            $out['price_id'] = (string) $r['price_id'];
        }
        return $out;
    }
}
