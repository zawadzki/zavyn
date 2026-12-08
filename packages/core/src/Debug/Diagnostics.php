<?php
declare(strict_types=1);

namespace Zavyn\Core\Debug;

use Zavyn\Core\Admin\Settings\Store\SettingsTransfer;
use Zavyn\Core\Package;
use Zavyn\Core\Services\Capabilities;
use Zavyn\Core\Services\License;
use Zavyn\Core\Services\Updates;

/**
 * Support diagnostics bundle (Pro): one JSON file with what the Debug panel shows, the licence status and the
 * PHP, WordPress and plugin versions, for the site owner to send to support. Secrets are redacted on the way out.
 * Modules add their own parts with the zavyn/diagnostics/bundle filter (Security adds recent audit events).
 */
final class Diagnostics
{
    public const PRO_FEATURE = 'diagnostics_bundle';
    public const ACTION = 'zavyn_diagnostics_export';
    public const REDACTED = '[redacted]';

    /** Key names (or name segments split on _ and -) whose values are never exported. */
    private const SECRET_KEYS = '/(^|[_-])(pass|passwd|password|pwd|secret|salt|token|nonce|auth|cookie|key|key_hash|ip|ips|remote_addr|ip_address)([_-]|$)/i';

    /** wp-config secrets: a value equal to one of these is redacted wherever it appears. */
    private const SECRET_CONSTANTS = ['DB_PASSWORD', 'AUTH_KEY', 'SECURE_AUTH_KEY', 'LOGGED_IN_KEY', 'NONCE_KEY', 'AUTH_SALT',
        'SECURE_AUTH_SALT', 'LOGGED_IN_SALT', 'NONCE_SALT'];

    public static function register(): void
    {
        add_filter('zavyn/features/defaults', static fn(array $d): array => $d + [
            self::PRO_FEATURE => ['default' => true, 'requires_pro' => true],
        ]);
        add_action('admin_post_' . self::ACTION, [self::class, 'export']);
    }

    /** Download link for the Debug panel (nonced). */
    public static function url(): string
    {
        return wp_nonce_url(admin_url('admin-post.php?action=' . self::ACTION), self::ACTION);
    }

    /** The download button (Pro) or the Pro line (free), as shown on the settings page and the Debug panel. */
    public static function button(): void
    {
        if (License::allows(self::PRO_FEATURE)) {
            echo '<p><a class="button" href="' . esc_url(self::url()) . '">' . esc_html__('Download diagnostics bundle', Package::TD) . '</a></p>';
            echo '<p class="description">' . esc_html__('One JSON file for support. Licence key, passwords, salts and IP addresses are removed.', Package::TD) . '</p>';
        } else {
            echo '<p class="description">' . esc_html__('The diagnostics bundle for support is a Pro feature.', Package::TD) . '</p>';
        }
    }

    /** Settings page panel: production sites have no Debug panel, and support needs the bundle most there. */
    public static function render(): void
    {
        if (!Capabilities::canManageZavyn()) {
            return;
        }
        echo '<section class="z-panel z-diagnostics">';
        echo '<h2>' . esc_html__('Support diagnostics', Package::TD) . '</h2>';
        self::button();
        echo '</section>';
    }

    public static function export(): void
    {
        if (!Capabilities::canManageZavyn()) {
            wp_die(esc_html__('You do not have permission to do this.', Package::TD), 403);
        }
        check_admin_referer(self::ACTION);
        if (!License::allows(self::PRO_FEATURE)) {
            wp_die(esc_html__('The diagnostics bundle needs an active Pro licence.', Package::TD), 403);
        }

        $bundle = self::bundle();
        /** Security logs this as diagnostics_exported. */
        do_action('zavyn/diagnostics/exported');
        SettingsTransfer::download('zavyn-diagnostics', $bundle);
    }

    /** @return array<string,mixed> the redacted bundle */
    public static function bundle(): array
    {
        $snap = Snapshot::collect();
        $state = License::state();

        $plugins = [];
        foreach (Updates::plugins() as $file => $data) {
            $plugins[$file] = (string) ($data['Version'] ?? '');
        }

        $bundle = [
            'zavyn_diagnostics' => 1,
            'generated_at'      => gmdate('c'),
            'versions'          => [
                'php'       => PHP_VERSION,
                'wordpress' => (string) get_bloginfo('version'),
                'core'      => defined('ZAVYN_CORE_VERSION') ? (string) ZAVYN_CORE_VERSION : '',
                'plugins'   => $plugins,
            ],
            'multisite'   => is_multisite(),
            'environment' => $snap['environment'] ?? [],
            'licence'     => [ // the verdict only: never the key or its hash
                'pro'        => License::isPro(),
                'status'     => (string) ($state['status'] ?? ''),
                'expires'    => (string) ($state['expires'] ?? ''),
                'checked_at' => (int) ($state['checked_at'] ?? 0),
                'last_error' => (string) ($state['last_error'] ?? ''),
            ],
            'kernel'   => $snap['kernel'] ?? [],
            'modules'  => $snap['modules'] ?? [],
            'flags'    => $snap['flags'] ?? [],
            'settings' => $snap['options'] ?? [],
            'behavior' => $snap['behavior'] ?? [],
        ];

        $bundle = apply_filters('zavyn/diagnostics/bundle', $bundle);
        return self::redact(is_array($bundle) ? $bundle : []);
    }

    /**
     * Replaces secret values: by key name (passwords, keys, salts, tokens, IPs), and anywhere by value (the stored
     * licence key, wp-config secrets, licence-key-shaped strings and bare IP addresses).
     *
     * @param array<mixed> $data
     * @return array<mixed>
     */
    public static function redact(array $data): array
    {
        $secrets = array_filter(array_merge(
            [License::key()],
            array_map(static fn(string $c): string => defined($c) ? (string) constant($c) : '', self::SECRET_CONSTANTS)
        ), static fn(string $v): bool => strlen($v) >= 8);

        $walk = static function (array $data) use (&$walk, $secrets): array {
            foreach ($data as $k => $v) {
                if (is_string($k) && preg_match(self::SECRET_KEYS, (string) preg_replace('/([a-z0-9])([A-Z])/', '$1_$2', $k)) === 1) {
                    $data[$k] = self::REDACTED;
                } elseif (is_array($v)) {
                    $data[$k] = $walk($v);
                } elseif (is_object($v)) {
                    $data[$k] = $walk(get_object_vars($v));
                } elseif (is_string($v)) {
                    $data[$k] = self::redactString($v, $secrets);
                }
            }
            return $data;
        };

        return $walk($data);
    }

    /** @param list<string> $secrets */
    private static function redactString(string $v, array $secrets): string
    {
        if (filter_var(trim($v), FILTER_VALIDATE_IP) !== false) {
            return self::REDACTED;
        }
        foreach ($secrets as $s) {
            $v = str_replace($s, self::REDACTED, $v);
        }
        // Licence-key shaped text (EDD keys: 4 groups of 4, or 32 hex characters).
        return (string) preg_replace('/\b([A-Z0-9]{4}-){3}[A-Z0-9]{4}\b|\b[a-f0-9]{32}\b/i', self::REDACTED, $v);
    }
}
