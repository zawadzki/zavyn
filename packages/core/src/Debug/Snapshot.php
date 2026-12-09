<?php
declare(strict_types=1);

namespace Zavyn\Core\Debug;

use Zavyn\Core\Debug\Collectors\AssetsCollector;
use Zavyn\Core\Debug\Collectors\FlagsCollector;
use Zavyn\Core\Debug\Collectors\OptionsCollector;
use Zavyn\Core\Debug\Collectors\SettingsCollector;
use Zavyn\Core\Environment;
use Zavyn\Security\Package as SecurityPackage;
use Zavyn\AdminTheme\Package as AdminThemePackage;
use Zavyn\ContentBuilder\Package as ContentBuilderPackage;

final class Snapshot
{
    public static function collect(): array
    {
        $environment = [
            'current'        => Environment::current(),
            'wp_env'         => defined('WP_ENV') ? WP_ENV : null,
            'wp_debug'       => defined('WP_DEBUG') && WP_DEBUG,
            'script_debug'   => defined('SCRIPT_DEBUG') && SCRIPT_DEBUG,
            'zavyn_cb_cache' => defined('ZAVYN_CB_CACHE') && (bool)ZAVYN_CB_CACHE,
        ];

        $kernel = KernelSnapshot::collect();

        $settings = SettingsCollector::collect();
        $flags    = FlagsCollector::collect();

        // Only modules that are installed: their Package classes are absent otherwise.
        $specs = [];
        foreach (['security' => SecurityPackage::class, 'admin-theme' => AdminThemePackage::class, 'content-builder' => ContentBuilderPackage::class] as $module => $package) {
            if (class_exists($package)) {
                $specs[] = ['module' => $module, 'option' => $package::OPTION, 'defaults' => $package::DEFAULTS];
            }
        }
        $options = OptionsCollector::collect($specs);

        $assets = AssetsCollector::collect();

        $behaviorMap = [
            'svg_uploads'            => ['security', 'svg_uploads'],
            'xmlrpc_harden'          => ['security', 'xmlrpc_harden'],
            'xmlrpc_block_pingbacks' => ['security', 'xmlrpc_block_pingbacks'],
            'xmlrpc_limited_mode'    => ['security', 'xmlrpc_limited_mode'],
            'disable_email_login'    => ['security', 'disable_email_login'],
            'login_throttle'         => ['security', 'login_throttle'],
            'headers'                => ['security', 'headers'],
            'csp_report'             => ['security', 'csp_report'],
            'user_enumeration'       => ['security', 'user_enumeration'],
        ];

        $behavior = self::computeBehavior($flags, $options, $behaviorMap);

        $modules = apply_filters('zavyn/debug/modules', []);

        return [
            'environment' => $environment,

            'kernel'      => $kernel['kernel'] ?? $kernel,

            'settings'    => $settings,
            'flags'       => $flags,
            'options'     => $options,
            'behavior'    => $behavior,
            'assets'      => $assets,
            'modules'     => is_array($modules) ? $modules : [],
        ];
    }

    /**
     * @param array<string,mixed> $flags   Snapshot flags collector output
     * @param array<string,mixed> $options Snapshot options collector output
     * @param array<string,array{0:string,1:string}> $map
     * @return array<string,mixed>
     */
    private static function computeBehavior(array $flags, array $options, array $map): array
    {
        $enabled = (array) ($flags['enabled'] ?? []);

        $effective = [];
        $mismatch  = [];

        foreach ($map as $flagKey => $pair) {
            $moduleKey = (string) ($pair[0] ?? '');
            $optKey    = (string) ($pair[1] ?? '');

            $flagOn = (bool) ($enabled[$flagKey] ?? false);

            $merged = $options[$moduleKey]['merged'] ?? [];
            $optVal = is_array($merged) ? ($merged[$optKey] ?? null) : null;
            $optOn  = self::toBool($optVal);

            if ($optVal === null) {
                $effective[$flagKey] = null;
                continue;
            }

            $effective[$flagKey] = ($flagOn && $optOn);

            if ($flagOn !== $optOn) {
                $mismatch[$flagKey] = [
                    'flag_enabled' => $flagOn,
                    'option_value' => $optOn,
                    'module'       => $moduleKey,
                    'option'       => $optKey,
                ];
            }
        }

        return [
            'map'       => $map,
            'effective' => $effective,
            'mismatch'  => $mismatch,
        ];
    }

    private static function toBool(mixed $v): bool
    {
        if (is_bool($v)) {
            return $v;
        }
        if (is_int($v)) {
            return $v === 1;
        }
        if (is_string($v)) {
            $vv = strtolower(trim($v));
            return $vv === '1' || $vv === 'true' || $vv === 'yes' || $vv === 'on';
        }
        return !empty($v);
    }
}
