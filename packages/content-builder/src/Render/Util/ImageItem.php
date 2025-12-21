<?php
declare(strict_types=1);

namespace Zavyn\ContentBuilder\Render\Util;

use Zavyn\Core\Support\Image;

final class ImageItem
{
    /**
     * Normalize a WP/ACF image array into a stable view-ready shape.
     *
     * @param array<string,mixed> $img
     * @param array<int,string> $hrefSizes preferred sizes for lightbox href
     * @param array<int,string> $srcSizes preferred sizes for <img src>
     * @param array<int,string> $dimSizes preferred sizes for dims (usually matches href)
     * @return array{
     *   href?:string,
     *   src:string,
     *   w:int,
     *   h:int,
     *   alt:string,
     *   caption:string
     * }|null
     */
    public static function normalize(
        array $img,
        array $hrefSizes,
        array $srcSizes,
        array $dimSizes
    ): ?array {
        $src = Image::src($img, $srcSizes);
        if ($src === '') {
            return null;
        }

        $href = Image::src($img, $hrefSizes);
        [$w, $h] = Image::dims($img, $dimSizes);

        return [
            'href'    => $href !== '' ? $href : null,
            'src'     => $src,
            'w'       => (int) max(0, (int) $w),
            'h'       => (int) max(0, (int) $h),
            'alt'     => isset($img['alt']) ? (string) $img['alt'] : '',
            'caption' => isset($img['caption']) ? (string) $img['caption'] : '',
        ];
    }
}
