<?php
declare(strict_types=1);

namespace Zavyn\Core\Admin\Settings\Store;

use Zavyn\Core\Admin\Branding;
use Zavyn\Core\Admin\Settings\Kernel\SettingsManager;
use Zavyn\Core\Admin\Settings\Kernel\SettingsRegistrar;
use Zavyn\Core\Package;
use Zavyn\Core\Services\Capabilities;
use Zavyn\Core\Services\License;

/**
 * Settings export (free) and import (Pro) as one JSON file of the provider-registered zavyn_* options.
 * shortcut: import replaces each option whole with no per-field preview; upgrade in Milestone 2 with a diff screen.
 */
final class SettingsTransfer
{
    public const PRO_FEATURE = 'settings_import';
    private const EXPORT = 'zavyn_settings_export';
    private const IMPORT = 'zavyn_settings_import';
    private const MAX_BYTES = 1048576;

    /** User and attachment IDs only mean something on the site they came from: never exported, kept on import. */
    private const SITE_SPECIFIC = [
        'zavyn_security'    => ['svg_allowed_users', 'svg_allowed_users_csv'],
        'zavyn_admin_theme' => ['login_logo_id', 'default_avatar_id'],
    ];

    public static function register(): void
    {
        add_filter('zavyn/features/defaults', static fn(array $d): array => $d + [
            self::PRO_FEATURE => ['default' => true, 'requires_pro' => true],
        ]);
        add_action('admin_post_' . self::EXPORT, [self::class, 'export']);
        add_action('admin_post_' . self::IMPORT, [self::class, 'import']);
    }

    /**
     * Only options with a provider sanitizer, so import never writes unsanitized data.
     * The licence key and audit log rows (usernames, IPs) are never part of a transfer.
     *
     * @return list<string>
     */
    public static function optionNames(): array
    {
        $names = [];
        foreach (SettingsManager::providers() as $p) {
            $name = (string) $p::settings()->option;
            if (str_starts_with($name, 'zavyn_') && $name !== License::OPTION && !str_starts_with($name, 'zavyn_security_audit')) {
                $names[] = $name;
            }
        }
        return array_values(array_unique($names));
    }

    public static function export(): void
    {
        self::guard(self::EXPORT);

        self::download('zavyn-settings', ['zavyn_export' => 1, 'options' => self::exportOptions(self::optionNames())]);
    }

    public static function import(): void
    {
        self::guard(self::IMPORT);

        $result = 'ok';
        if (!License::allows(self::PRO_FEATURE)) {
            $result = 'pro';
        } else {
            $data = self::readUpload('zavyn_import');
            if ($data === null) {
                $result = 'invalid';
            } else {
                self::importOptions($data['options'], self::optionNames());
            }
        }

        $back = wp_get_referer() ?: admin_url('admin.php?page=' . Package::PARENT_SLUG);
        wp_safe_redirect(add_query_arg('zavyn_import', $result, $back));
        exit;
    }

    /**
     * Stored values of the given options, without site-specific keys. Never-saved options are left out.
     *
     * @param list<string> $names
     * @return array<string,array<string,mixed>>
     */
    public static function exportOptions(array $names): array
    {
        $options = [];
        foreach (array_intersect($names, self::optionNames()) as $name) {
            $value = get_option($name, null);
            if (is_array($value)) {
                $options[$name] = self::withSiteValues($name, $value, []);
            }
        }
        return $options;
    }

    /**
     * Saves the given options from an export, each through its provider sanitizer. Only provider-registered
     * options in $names are written; site-specific keys keep this site's values.
     *
     * @param array<string,mixed> $options
     * @param list<string> $names
     * @return list<string> the options written
     */
    public static function importOptions(array $options, array $names): array
    {
        SettingsRegistrar::registerOptions(); // idempotent; attaches each provider's sanitize callback
        $written = [];
        foreach (array_intersect($names, self::optionNames()) as $name) {
            if (is_array($options[$name] ?? null)) {
                $current = get_option($name, []);
                $value = self::withSiteValues($name, $options[$name], is_array($current) ? $current : []);
                update_option($name, $value); // sanitized by the provider via sanitize_option_{$name}
                $written[] = $name;
            }
        }
        return $written;
    }

    /**
     * The uploaded export in $_FILES[$field], or null when it is missing, too large or not a Zavyn export.
     *
     * @return array{zavyn_export:int, options:array<string,mixed>}|null plus any other top-level keys
     */
    public static function readUpload(string $field): ?array
    {
        $file = $_FILES[$field] ?? null;
        $tmp = is_array($file) ? (string) ($file['tmp_name'] ?? '') : '';
        if ($tmp === '' || !is_uploaded_file($tmp) || (int) ($file['size'] ?? 0) > self::MAX_BYTES) {
            return null;
        }

        $data = json_decode((string) file_get_contents($tmp), true, 32);
        return is_array($data) && ($data['zavyn_export'] ?? null) === 1 && is_array($data['options'] ?? null) ? $data : null;
    }

    /** Sends $data as a JSON attachment named {$prefix}-{host}-{date}.json and ends the request. @param array<string,mixed> $data */
    public static function download(string $prefix, array $data): void
    {
        $prefix = Branding::whiteLabel() ? (string) preg_replace('/^zavyn-/', '', $prefix) : $prefix; // a client sees the file name
        $file = $prefix . '-' . sanitize_file_name((string) wp_parse_url(home_url(), PHP_URL_HOST)) . '-' . gmdate('Y-m-d') . '.json';

        nocache_headers();
        header('Content-Type: application/json; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $file . '"');
        echo wp_json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        exit;
    }

    public static function render(): void
    {
        $messages = [
            'ok'      => ['success', __('Settings imported.', Package::TD)],
            'invalid' => ['error', __('The file is not a valid settings export.', Package::TD)],
            'pro'     => ['error', __('Importing settings requires Zavyn Pro.', Package::TD)],
        ];
        $status = isset($_GET['zavyn_import']) && is_string($_GET['zavyn_import']) ? $_GET['zavyn_import'] : '';

        echo '<section class="z-panel z-settings-transfer">';
        echo '<h2>' . esc_html__('Export and import', Package::TD) . '</h2>';

        if (isset($messages[$status])) {
            echo '<div class="notice notice-' . esc_attr($messages[$status][0]) . ' inline"><p>' . esc_html($messages[$status][1]) . '</p></div>';
        }

        echo '<p class="description">' . esc_html__('Copy these settings to another site. The licence key, the audit log, SVG upload users and the login logo and default avatar images are not included.', Package::TD) . '</p>';
        echo '<p><a class="button" href="' . esc_url(wp_nonce_url(admin_url('admin-post.php?action=' . self::EXPORT), self::EXPORT)) . '">'
            . esc_html__('Export settings', Package::TD) . '</a></p>';

        if (!License::allows(self::PRO_FEATURE)) {
            echo '<p class="description">' . esc_html__('Importing settings is a Zavyn Pro feature.', Package::TD) . '</p>';
        } else {
            echo '<form method="post" enctype="multipart/form-data" action="' . esc_url(admin_url('admin-post.php')) . '">';
            echo '<input type="hidden" name="action" value="' . esc_attr(self::IMPORT) . '" />';
            wp_nonce_field(self::IMPORT);
            echo '<label for="zavyn-import-file">' . esc_html__('Settings export file', Package::TD) . '</label> ';
            echo '<input type="file" id="zavyn-import-file" name="zavyn_import" accept="application/json,.json" required /> ';
            submit_button(__('Import settings', Package::TD), 'secondary', 'submit', false);
            echo '</form>';
        }

        echo '</section>';
    }

    /**
     * Replaces site-specific keys with this site's stored values (dropped when it has none). Unsetting alone
     * is not enough on import: the sanitizers would then save empty or 0 over the current values.
     *
     * @param array<string,mixed> $value
     * @param array<string,mixed> $current
     * @return array<string,mixed>
     */
    private static function withSiteValues(string $name, array $value, array $current): array
    {
        foreach (self::SITE_SPECIFIC[$name] ?? [] as $key) {
            if (array_key_exists($key, $current)) {
                $value[$key] = $current[$key];
            } else {
                unset($value[$key]);
            }
        }
        return $value;
    }

    private static function guard(string $action): void
    {
        if (!Capabilities::canManageZavyn()) {
            wp_die(esc_html__('You do not have permission to do this.', Package::TD), 403);
        }
        check_admin_referer($action);
    }
}
