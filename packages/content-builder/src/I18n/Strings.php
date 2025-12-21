<?php
declare(strict_types=1);

namespace Zavyn\ContentBuilder\I18n;

use Zavyn\ContentBuilder\Package as ContentBuilderPackage;

final class Strings
{
    public static function register(): void
    {
        // ACF group title
        __('content builder', ContentBuilderPackage::TD);

        // Field labels
        __('Lead', ContentBuilderPackage::TD);
        __('Content Builder', ContentBuilderPackage::TD);

        __('Heading', ContentBuilderPackage::TD);
        __('Size', ContentBuilderPackage::TD);
        __('Text', ContentBuilderPackage::TD);
        __('Quote', ContentBuilderPackage::TD);
        __('Links', ContentBuilderPackage::TD);
        __('Link', ContentBuilderPackage::TD);
        __('Files', ContentBuilderPackage::TD);
        __('File', ContentBuilderPackage::TD);
        __('Photos', ContentBuilderPackage::TD);
        __('Photo', ContentBuilderPackage::TD);
        __('Gallery', ContentBuilderPackage::TD);
        __('Slider', ContentBuilderPackage::TD);
        __('Arrows', ContentBuilderPackage::TD);
        __('Dots', ContentBuilderPackage::TD);
        __('Media Embed', ContentBuilderPackage::TD);
        __('Source', ContentBuilderPackage::TD);
        __('Separator', ContentBuilderPackage::TD);
        __('Logos', ContentBuilderPackage::TD);
        __('Accordion', ContentBuilderPackage::TD);
        __('Title', ContentBuilderPackage::TD);
        __('Signature', ContentBuilderPackage::TD);

        // Button labels
        __('Add block', ContentBuilderPackage::TD);
        __('Add link', ContentBuilderPackage::TD);
        __('Add file', ContentBuilderPackage::TD);
        __('Add photo', ContentBuilderPackage::TD);
        __('Add another item', ContentBuilderPackage::TD);

        // Instructions
        __('A short text encouraging the user to visit the <strong>Post</strong>/<strong>Page</strong>.', ContentBuilderPackage::TD);
        __('Used as a subtitle for the <strong>Text</strong> block.', ContentBuilderPackage::TD);
        __('Layout used to display rich text blocks.', ContentBuilderPackage::TD);
        __('Layout used for internal or external links.', ContentBuilderPackage::TD);
        __('Layout used to attach downloadable files (.pdf, .doc, etc.).', ContentBuilderPackage::TD);
        __('Layout used to display 1–2 photos. For more, use <strong>Gallery</strong>.', ContentBuilderPackage::TD);
        __('Layout used to display more than 2 photos (best with an <strong>even</strong> number of photos).', ContentBuilderPackage::TD);
        __('Show navigation arrows', ContentBuilderPackage::TD);
        __('Show navigation dots', ContentBuilderPackage::TD);
        __('Layout used to display YouTube videos. Provide the video <strong>URL</strong>.', ContentBuilderPackage::TD);
        __('Layout used to display Vimeo videos. Provide the video <strong>URL</strong>.', ContentBuilderPackage::TD);
        __('Helps separate blocks to improve content readability.', ContentBuilderPackage::TD);

        // JS
        __('Content', ContentBuilderPackage::TD);
        __('Media', ContentBuilderPackage::TD);
        __('UI', ContentBuilderPackage::TD);
        __('Files', ContentBuilderPackage::TD);
        __('Other', ContentBuilderPackage::TD);
    }
}
