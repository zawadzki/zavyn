<?php
declare(strict_types=1);

namespace Zavyn\ContentBuilder\Render;

final class Normalizer
{
    /**
     * @param array<string,mixed> $raw Raw ACF/SCF flexible layout row
     * @return array{layout:string,id:string,index:int,data:array<string,mixed>}|null
     */
    public static function normalizeBlock(array $raw, int $index): ?array
    {
        $layout = isset($raw['acf_fc_layout']) ? (string) $raw['acf_fc_layout'] : '';
        if ($layout === '') {
            return null;
        }

        $base = [
            'layout' => $layout,
            'index'  => $index,
            'id'     => self::makeId($layout, $index, $raw),
            'data'   => [],
        ];

        $normalized = match ($layout) {
            'content__heading'   => Layouts\ContentHeading::normalize($base, $raw),
            'content__links'     => Layouts\ContentLinks::normalize($base, $raw),
            'content__quote'     => Layouts\ContentQuote::normalize($base, $raw),
            'content__twocolumn' => Layouts\ContentTwoColumn::normalize($base, $raw),
            'content__masthead'  => Layouts\ContentMasthead::normalize($base, $raw),
            'content__separator' => Layouts\ContentSeparator::normalize($base, $raw),
            'content__text'      => Layouts\ContentText::normalize($base, $raw),
            'files__attachments' => Layouts\FilesAttachments::normalize($base, $raw),

            'media__embed'       => Layouts\MediaEmbed::normalize($base, $raw),
            'media__gallery'     => Layouts\MediaGallery::normalize($base, $raw),
            'media__logos'       => Layouts\MediaLogos::normalize($base, $raw),
            'media__photos'      => Layouts\MediaPhotos::normalize($base, $raw),
            'media__slider'      => Layouts\MediaSlider::normalize($base, $raw),

            'ui__accordion'      => Layouts\UiAccordion::normalize($base, $raw),

            default => null,
        };

        if ($normalized && defined('WP_DEBUG') && WP_DEBUG) {
            Contract::assertBlock($normalized);
        }

        return $normalized;
    }

    /** @param array<string,mixed> $raw */
    private static function makeId(string $layout, int $index, array $raw): string
    {
        // deterministic, safe for markup/debug
        $seed = $layout . '|' . $index . '|' . md5(wp_json_encode($raw) ?: '');
        return 'cb_' . substr(md5($seed), 0, 10);
    }
}
