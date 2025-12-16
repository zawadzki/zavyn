<?php
declare(strict_types=1);

namespace Zavyn\Core\Support;

final class Image
{
    public static function src(array $img, array $preferredSizes): string
    {
        $sizes = $img['sizes'] ?? [];

        foreach ($preferredSizes as $size) {
            if (!empty($sizes[$size])) {
                return (string) $sizes[$size];
            }
        }

        return (string) ($img['url'] ?? '');
    }

    public static function dims(array $img, array $preferredSizes): array
    {
        $sizes = $img['sizes'] ?? [];

        foreach ($preferredSizes as $size) {
            $wKey = $size . '-width';
            $hKey = $size . '-height';

            $w = $sizes[$wKey] ?? null;
            $h = $sizes[$hKey] ?? null;

            if ($w && $h) {
                return [(int) $w, (int) $h];
            }
        }

        $w = isset($img['width']) ? (int) $img['width'] : 0;
        $h = isset($img['height']) ? (int) $img['height'] : 0;

        return [$w, $h];
    }
}
