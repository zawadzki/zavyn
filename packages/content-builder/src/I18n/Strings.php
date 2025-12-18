<?php
declare(strict_types=1);

namespace Zavyn\ContentBuilder\I18n;

final class Strings
{
    public static function register(): void
    {
        // ACF group title (optional, only if you show it somewhere)
        __('content builder', 'zavyn-content-builder');

        // Field labels / UI
        __('Lead', 'zavyn-content-builder');
        __('Content Builder', 'zavyn-content-builder');
        __('Add block', 'zavyn-content-builder');

        __('Heading', 'zavyn-content-builder');
        __('Text', 'zavyn-content-builder');
        __('Quote', 'zavyn-content-builder');
        __('Links', 'zavyn-content-builder');
        __('Link', 'zavyn-content-builder');
        __('Files', 'zavyn-content-builder');
        __('File', 'zavyn-content-builder');
        __('Photos', 'zavyn-content-builder');
        __('Photo', 'zavyn-content-builder');
        __('Gallery', 'zavyn-content-builder');
        __('Slider', 'zavyn-content-builder');
        __('Arrows', 'zavyn-content-builder');
        __('Dots', 'zavyn-content-builder');
        __('YouTube', 'zavyn-content-builder');
        __('YouTube ID', 'zavyn-content-builder');
        __('Separator', 'zavyn-content-builder');
        __('Logos', 'zavyn-content-builder');
        __('Accordion', 'zavyn-content-builder');
        __('Title', 'zavyn-content-builder');
        __('Signature', 'zavyn-content-builder');

        // Repeater / button labels
        __('Add link', 'zavyn-content-builder');
        __('Add file', 'zavyn-content-builder');
        __('Add photo', 'zavyn-content-builder');
        __('Add another item', 'zavyn-content-builder');

        // Instructions / messages (keep HTML exactly as in ACF)
        __('A short text encouraging the user to visit the <strong>Post</strong>/<strong>Page</strong>.', 'zavyn-content-builder');
        __('Used as a subtitle for the <strong>Text</strong> block.', 'zavyn-content-builder');
        __('Layout used to display rich text blocks.', 'zavyn-content-builder');
        __('Layout used for internal or external links.', 'zavyn-content-builder');
        __('Layout used to attach downloadable files (.pdf, .doc, etc.).', 'zavyn-content-builder');
        __('Layout used to display 1–2 photos. For more, use <strong>Gallery</strong>.', 'zavyn-content-builder');
        __('Layout used to display more than 2 photos (best with an <strong>even</strong> number of photos).', 'zavyn-content-builder');
        __('Show navigation arrows', 'zavyn-content-builder');
        __('Show navigation dots', 'zavyn-content-builder');
        __('Layout used to display YouTube videos. Provide the video <strong>ID</strong> (e.g. https://www.youtube.com/watch?v=<strong>dQw4w9WgXcQ</strong>).', 'zavyn-content-builder');
        __('Helps separate blocks to improve content readability.', 'zavyn-content-builder');

        // JS
        __('Content', 'zavyn-content-builder');
        __('Media', 'zavyn-content-builder');
        __('UI', 'zavyn-content-builder');
        __('Files', 'zavyn-content-builder');
        __('Other', 'zavyn-content-builder');
    }
}
