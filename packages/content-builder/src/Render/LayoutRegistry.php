<?php
declare(strict_types=1);

namespace Zavyn\ContentBuilder\Render;

final class LayoutRegistry
{
    /**
     * Layout registry entry
     *
     * @phpstan-type Entry array{
     *   normalizer: class-string,
     *   template?: non-empty-string
     * }
     */

    /**
     * @return array<non-empty-string, Entry>
     */
    public static function all(): array
    {
        $layouts = [
            // -------------------
            // Content
            // -------------------
            'content__heading'   => [
                'normalizer' => Layouts\ContentHeading::class,
                'template'   => 'blocks/content-builder/content__heading.php',
            ],
            'content__links'     => [
                'normalizer' => Layouts\ContentLinks::class,
                'template'   => 'blocks/content-builder/content__links.php',
            ],
            'content__quote'     => [
                'normalizer' => Layouts\ContentQuote::class,
                'template'   => 'blocks/content-builder/content__quote.php',
            ],
            'content__twocolumn' => [
                'normalizer' => Layouts\ContentTwoColumn::class,
                'template'   => 'blocks/content-builder/content__twocolumn.php',
            ],
            'content__masthead'  => [
                'normalizer' => Layouts\ContentMasthead::class,
                'template'   => 'blocks/content-builder/content__masthead.php',
            ],
            'content__separator' => [
                'normalizer' => Layouts\ContentSeparator::class,
                'template'   => 'blocks/content-builder/content__separator.php',
            ],
            'content__text'      => [
                'normalizer' => Layouts\ContentText::class,
                'template'   => 'blocks/content-builder/content__text.php',
            ],

            // Layout library: FAQ, pricing table, call to action.
            'content__faq'       => [
                'normalizer' => Layouts\ContentFaq::class,
                'template'   => 'blocks/content-builder/content__faq.php',
            ],
            'content__pricing'   => [
                'normalizer' => Layouts\ContentPricing::class,
                'template'   => 'blocks/content-builder/content__pricing.php',
            ],
            'content__cta'       => [
                'normalizer' => Layouts\ContentCta::class,
                'template'   => 'blocks/content-builder/content__cta.php',
            ],

            // -------------------
            // Files
            // -------------------
            'files__attachments' => [
                'normalizer' => Layouts\FilesAttachments::class,
                'template'   => 'blocks/content-builder/files__attachments.php',
            ],

            // -------------------
            // Media
            // -------------------
            'media__embed'       => [
                'normalizer' => Layouts\MediaEmbed::class,
                'template'   => 'blocks/content-builder/media__embed.php',
            ],
            'media__gallery'     => [
                'normalizer' => Layouts\MediaGallery::class,
                'template'   => 'blocks/content-builder/media__gallery.php',
            ],
            'media__logos'       => [
                'normalizer' => Layouts\MediaLogos::class,
                'template'   => 'blocks/content-builder/media__logos.php',
            ],
            'media__photos'      => [
                'normalizer' => Layouts\MediaPhotos::class,
                'template'   => 'blocks/content-builder/media__photos.php',
            ],
            'media__slider'      => [
                'normalizer' => Layouts\MediaSlider::class,
                'template'   => 'blocks/content-builder/media__slider.php',
            ],

            // -------------------
            // UI
            // -------------------
            'ui__accordion'      => [
                'normalizer' => Layouts\UiAccordion::class,
                'template'   => 'blocks/content-builder/ui__accordion.php',
            ],
        ];

        /**
         * Allow other packages to register additional layouts
         *
         * @param array<non-empty-string, Entry> $layouts
         */
        return apply_filters('zavyn/content-builder/layouts', $layouts);
    }

    /**
     * @return array{normalizer: class-string, template?: non-empty-string}|null
     */
    public static function get(string $layout): ?array
    {
        $layout = trim($layout);
        if ($layout === '') {
            return null;
        }

        $all = self::all();
        return $all[$layout] ?? null;
    }

    public static function template(string $layout): string
    {
        $entry = self::get($layout);
        return isset($entry['template']) ? (string) $entry['template'] : '';
    }
}
