<?php
declare(strict_types=1);

namespace Zavyn\Blocks\I18n;

final class Strings
{
    public static function register(): void
    {
        // Content Builder / layouts / fields
        __('Content Builder', 'zavyn-blocks');
        __('Add block', 'zavyn-blocks');

        __('Heading', 'zavyn-blocks');
        __('Text', 'zavyn-blocks');
        __('Quote', 'zavyn-blocks');
        __('Links', 'zavyn-blocks');
        __('Files', 'zavyn-blocks');
        __('Photos', 'zavyn-blocks');
        __('Gallery', 'zavyn-blocks');
        __('Slider', 'zavyn-blocks');
        __('Logos', 'zavyn-blocks');
        __('YouTube', 'zavyn-blocks');
        __('Separator', 'zavyn-blocks');
        __('Accordion', 'zavyn-blocks');

        __('Layout used to display rich text blocks.', 'zavyn-blocks');
        __('Used as a subtitle for the <strong>Text</strong> block.', 'zavyn-blocks');
        __('Layout used for internal or external links.', 'zavyn-blocks');
        __('Add link', 'zavyn-blocks');
        __('Layout used to attach downloadable files (.pdf, .doc, etc.).', 'zavyn-blocks');
        __('Add file', 'zavyn-blocks');
        __('Layout used to display 1–2 photos. For more, use <strong>Gallery</strong>.', 'zavyn-blocks');
        __('Add photo', 'zavyn-blocks');
        __('Layout used to display more than 2 photos (best with an <strong>even</strong> number of photos).', 'zavyn-blocks');
        __('Show navigation arrows', 'zavyn-blocks');
        __('Show navigation dots', 'zavyn-blocks');
        __('Layout used to display YouTube videos. Provide the video <strong>ID</strong> (e.g. https://www.youtube.com/watch?v=<strong>dQw4w9WgXcQ</strong>).', 'zavyn-blocks');
        __('Helps separate blocks to improve content readability.', 'zavyn-blocks');
        __('Add another item', 'zavyn-blocks');
        __('Lead', 'zavyn-blocks');
        __('A short text encouraging the user to visit the <strong>Post</strong>/<strong>Page</strong>.', 'zavyn-blocks');
    }
}
