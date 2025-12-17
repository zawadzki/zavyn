<?php
declare(strict_types=1);

namespace Zavyn\Core\Wp\Security;

use Zavyn\Core\Admin\Settings\SecuritySettings;

final class SvgUploads
{
    public static function register(): void
    {
        add_filter('wp_check_filetype_and_ext', [self::class, 'filetypeAndExt'], 10, 5);
        add_filter('wp_handle_upload_prefilter', [self::class, 'sanitizeUpload']);
    }

    public static function uploadMimes(array $mimes): array
    {
        if (!self::currentUserAllowed()) {
            return $mimes;
        }

        $mimes['svg']  = 'image/svg+xml';
        $mimes['svgz'] = 'image/svg+xml';
        return $mimes;
    }

    public static function filetypeAndExt($data, $file, $filename, $mimes, $real_mime)
    {
        if (!self::currentUserAllowed()) {
            return $data;
        }

        $ext = strtolower(pathinfo((string) $filename, PATHINFO_EXTENSION));
        if ($ext === 'svg' || $ext === 'svgz') {
            $data['ext']  = $ext;
            $data['type'] = 'image/svg+xml';
        }

        return $data;
    }

    public static function sanitizeUpload(array $file): array
    {
        if (!self::currentUserAllowed()) {
            return $file;
        }

        $name = (string) ($file['name'] ?? '');
        if (strtolower(pathinfo($name, PATHINFO_EXTENSION)) !== 'svg') {
            return $file;
        }

        $tmp = (string) ($file['tmp_name'] ?? '');
        if ($tmp === '' || !is_readable($tmp)) {
            return $file;
        }

        $svg = file_get_contents($tmp);
        if ($svg === false) {
            return $file;
        }

        // Baseline sanitization
        $svg = preg_replace('#<script\b[^>]*>.*?</script>#is', '', $svg);
        $svg = preg_replace('#\son\w+\s*=\s*(".*?"|\'.*?\'|[^\s>]+)#is', '', $svg);

        file_put_contents($tmp, $svg);

        return $file;
    }

    private static function currentUserAllowed(): bool
    {
        return SecuritySettings::svgAllowedForCurrentUser();
    }
}
