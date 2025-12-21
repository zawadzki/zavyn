<?php
declare(strict_types=1);

namespace Zavyn\Core\Admin\Settings\Kernel;

final class SettingsRegistrar
{
    private static bool $done = false;

    public static function registerOptions(): void
    {
        if (self::$done) {
            return;
        }
        self::$done = true;

        $seenOptions = [];

        foreach (SettingsManager::providers() as $p) {
            $meta = $p::settings();

            // Detect duplicate option registration across providers
            $opt = (string) ($meta->option ?? '');
            if ($opt !== '') {
                if (isset($seenOptions[$opt])) {
                    $first = $seenOptions[$opt];
                    if (defined('WP_DEBUG') && WP_DEBUG) {
                        throw new \RuntimeException(
                            "Duplicate settings option '{$opt}' registered by {$p} (already registered by {$first})."
                        );
                    }
                    continue; // prod: ignore duplicates
                }
                $seenOptions[$opt] = $p;
            }

            if (!is_callable($meta->sanitize)) {
                if (defined('WP_DEBUG') && WP_DEBUG) {
                    throw new \InvalidArgumentException("Settings provider sanitize is not callable: {$p}");
                }
                continue;
            }

            register_setting(
                $meta->group,
                $meta->option,
                [
                    'type'              => 'array',
                    'sanitize_callback' => $meta->sanitize,
                    'default'           => $meta->defaults,
                    'show_in_rest'      => false,
                ]
            );
        }
    }
}
