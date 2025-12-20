<?php
declare(strict_types=1);

namespace Zavyn\Security\Wp;

use Zavyn\Core\Support\Hooks;
use Zavyn\Security\Package;
use Zavyn\Security\Support\SecurityOptions;

final class SvgUploads
{
    public static function register(Hooks $hooks): void
    {
        // Ensure WP accepts SVG ext/type for allowed users
        $hooks->filter(Package::ID, 'wp_check_filetype_and_ext', [self::class, 'filetypeAndExt'], 10, 5);

        // Basic sanitization on upload
        $hooks->filter(Package::ID, 'wp_handle_upload_prefilter', [self::class, 'sanitizeUpload'], 10, 1);
    }

    /**
     * @param array<string,mixed> $data
     * @param array<string,mixed> $mimes
     * @return array<string,mixed>
     */
    public static function filetypeAndExt(array $data, string $file, string $filename, ?array $mimes, string $real_mime): array
    {
        if (!SecurityOptions::currentUserCanSvg()) {
            return $data;
        }

        $ext = strtolower((string) pathinfo($filename, PATHINFO_EXTENSION));
        if ($ext === 'svg' || $ext === 'svgz') {
            $data['ext']  = $ext;
            $data['type'] = 'image/svg+xml';
        }

        return $data;
    }

    /**
     * @param array<string,mixed> $file
     * @return array<string,mixed>
     */
    public static function sanitizeUpload(array $file): array
    {
        if (!SecurityOptions::currentUserCanSvg()) {
            return $file;
        }

        $name = (string) ($file['name'] ?? '');
        $ext  = strtolower((string) pathinfo($name, PATHINFO_EXTENSION));

        // Only plain .svg (not svgz)
        if ($ext !== 'svg') {
            return $file;
        }

        $tmp = (string) ($file['tmp_name'] ?? '');
        if ($tmp === '' || !is_readable($tmp)) {
            return $file;
        }

        $svg = file_get_contents($tmp);
        if (!is_string($svg) || $svg === '') {
            return $file;
        }

        // Baseline sanitization
        $svg = preg_replace('#<script\b[^>]*>.*?</script>#is', '', $svg) ?? $svg;
        $svg = preg_replace('#\son\w+\s*=\s*(".*?"|\'.*?\'|[^\s>]+)#is', '', $svg) ?? $svg;

        // Best-effort write back
        @file_put_contents($tmp, $svg);

        return $file;
    }
}
