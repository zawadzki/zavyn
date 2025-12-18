<?php
declare(strict_types=1);

namespace Zavyn\Core\Debug\Collectors;

final class AssetsCollector
{
    /** @return array<string,mixed> */
    public static function collect(): array
    {
        $scripts = function_exists('wp_scripts') ? wp_scripts() : null;
        $styles  = function_exists('wp_styles') ? wp_styles() : null;

        return [
            'scripts' => self::collectDeps($scripts, 'script'),
            'styles'  => self::collectDeps($styles, 'style'),
        ];
    }

    /** @return array<string,mixed> */
    private static function collectDeps($deps, string $type): array
    {
        if (!$deps) {
            return ['available' => false];
        }

        $queue = is_array($deps->queue ?? null) ? $deps->queue : [];

        $registered = [];
        if (is_array($deps->registered ?? null)) {
            foreach ($deps->registered as $handle => $obj) {
                $handle = (string) $handle;
                $registered[$handle] = self::depInfo($handle, $obj, $deps, in_array($handle, $queue, true), $type);
            }
        }

        return [
            'available'       => true,
            'queue'           => $queue,
            'queue_count'     => count($queue),
            'queued_details'  => self::pickQueuedDetails($registered, $queue),
            'zavyn'           => self::filterZavyn($registered),
            'all_count'       => count($registered),
        ];
    }

    /** @return array<string,mixed> */
    private static function depInfo(string $handle, object $obj, object $deps, bool $inQueue, string $type): array
    {
        $src  = property_exists($obj, 'src') ? (string) $obj->src : '';
        $ver  = property_exists($obj, 'ver') ? $obj->ver : null;
        $depsArr = property_exists($obj, 'deps') && is_array($obj->deps) ? $obj->deps : [];

        $resolved = self::resolveSrc($src, $deps);

        $info = [
            'handle'   => $handle,
            'type'     => $type,
            'queued'   => $inQueue,
            'src'      => $src,
            'resolved' => $resolved,
            'ver'      => $ver,
            'deps'     => array_values(array_map('strval', $depsArr)),
        ];

        if ($type === 'script') {
            $inFooter = property_exists($obj, 'extra') && is_array($obj->extra) ? (bool) ($obj->extra['group'] ?? false) : false;
            $info['in_footer'] = $inFooter;
        } else {
            $media = property_exists($obj, 'args') ? $obj->args : 'all';
            $info['media'] = is_string($media) ? $media : 'all';
        }

        return $info;
    }

    /**
     * Resolve a dependency src into a URL-like string.
     * WP stores `src` as:
     *  - full URL (https://...)
     *  - root-relative (/wp-includes/js/...)
     *  - relative (js/foo.js) relative to base_url
     */
    private static function resolveSrc(string $src, object $deps): string
    {
        if ($src === '') {
            return '';
        }

        // Already absolute URL (or protocol-relative)
        if (preg_match('~^(https?:)?//~i', $src)) {
            return $src;
        }

        // Root-relative
        if (str_starts_with($src, '/')) {
            $home = function_exists('home_url') ? home_url('/') : '';
            return $home !== '' ? rtrim($home, '/') . $src : $src;
        }

        // Relative -> base_url
        $base = property_exists($deps, 'base_url') ? (string) $deps->base_url : '';

        if ($base !== '') {
            return rtrim($base, '/') . '/' . ltrim($src, '/');
        }

        // Fallback
        return $src;
    }

    /**
     * @param array<string,array<string,mixed>> $all
     * @return array<string,array<string,mixed>>
     */
    private static function filterZavyn(array $all): array
    {
        $out = [];

        foreach ($all as $handle => $info) {
            $h = (string) $handle;
            $src = (string) ($info['src'] ?? '');
            $resolved = (string) ($info['resolved'] ?? '');

            if (
                str_starts_with($h, 'zavyn-') ||
                str_contains($h, 'zavyn') ||
                str_contains($src, 'zavyn') ||
                str_contains($resolved, 'zavyn')
            ) {
                $out[$h] = $info;
            }
        }

        ksort($out);
        return $out;
    }

    /**
     * @param array<string,array<string,mixed>> $registered
     * @param array<int,string> $queue
     * @return array<string,array<string,mixed>>
     */
    private static function pickQueuedDetails(array $registered, array $queue): array
    {
        $out = [];

        foreach ($queue as $handle) {
            $handle = (string) $handle;
            if (!isset($registered[$handle])) {
                continue;
            }

            // keep it compact: handle, resolved, deps, ver, (in_footer/media)
            $info = $registered[$handle];

            $out[$handle] = [
                'handle'   => $info['handle'] ?? $handle,
                'type'     => $info['type'] ?? null,
                'resolved' => $info['resolved'] ?? '',
                'ver'      => $info['ver'] ?? null,
                'deps'     => $info['deps'] ?? [],
            ];

            if (isset($info['in_footer'])) {
                $out[$handle]['in_footer'] = (bool) $info['in_footer'];
            }
            if (isset($info['media'])) {
                $out[$handle]['media'] = (string) $info['media'];
            }
        }

        return $out;
    }
}
