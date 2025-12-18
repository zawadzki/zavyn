<?php
declare(strict_types=1);

namespace Zavyn\ContentBuilder\I18n;

use Zavyn\ContentBuilder\Package;

final class Strings
{
    public static function register(): void
    {
        // ACF group title
        __('content builder', Package::TD);

        // Field labels
        __('Lead', Package::TD);
        __('Content Builder', Package::TD);
        __('Add block', Package::TD);

        __('Heading', Package::TD);
        __('Text', Package::TD);
        __('Quote', Package::TD);
        __('Links', Package::TD);
        __('Link', Package::TD);
        __('Files', Package::TD);
        __('File', Package::TD);
        __('Photos', Package::TD);
        __('Photo', Package::TD);
        __('Gallery', Package::TD);
        __('Slider', Package::TD);
        __('Arrows', Package::TD);
        __('Dots', Package::TD);
        __('YouTube', Package::TD);
        __('YouTube ID', Package::TD);
        __('Separator', Package::TD);
        __('Logos', Package::TD);
        __('Accordion', Package::TD);
        __('Title', Package::TD);
        __('Signature', Package::TD);

        // Repeater / button labels
        __('Add link', Package::TD);
        __('Add file', Package::TD);
        __('Add photo', Package::TD);
        __('Add another item', Package::TD);

        // Instructions
        __('A short text encouraging the user to visit the <strong>Post</strong>/<strong>Page</strong>.', Package::TD);
        __('Used as a subtitle for the <strong>Text</strong> block.', Package::TD);
        __('Layout used to display rich text blocks.', Package::TD);
        __('Layout used for internal or external links.', Package::TD);
        __('Layout used to attach downloadable files (.pdf, .doc, etc.).', Package::TD);
        __('Layout used to display 1–2 photos. For more, use <strong>Gallery</strong>.', Package::TD);
        __('Layout used to display more than 2 photos (best with an <strong>even</strong> number of photos).', Package::TD);
        __('Show navigation arrows', Package::TD);
        __('Show navigation dots', Package::TD);
        __('Layout used to display YouTube videos. Provide the video <strong>ID</strong> (e.g. https://www.youtube.com/watch?v=<strong>dQw4w9WgXcQ</strong>).', Package::TD);
        __('Helps separate blocks to improve content readability.', Package::TD);

        // JS
        __('Content', Package::TD);
        __('Media', Package::TD);
        __('UI', Package::TD);
        __('Files', Package::TD);
        __('Other', Package::TD);
    }
}
