<?php
declare(strict_types=1);

namespace Zavyn\ContentBuilder\I18n;

final class AcfTranslations
{
    private const MAP = [
        // layout: content__text
        'layout_5ee6ab784c18c' => ['label' => 'Text'],

        // layout: media__gallery
        'layout_5f354fdf5960e' => ['label' => 'Gallery'],

        // layout: content__links
        'layout_5f880613ca808' => ['label' => 'Links'],

        // layout: media__youtube
        'layout_5f8c659f3df09' => ['label' => 'YouTube'],

        // layout: files__attachments
        'layout_5f9c0521123fb' => ['label' => 'Files'],

        // layout: content__heading
        'layout_5f9c058204f6a' => ['label' => 'Heading'],

        // layout: media__photos
        'layout_601c19fc6e6d3' => ['label' => 'Photos'],

        // layout: content__separator
        'layout_601ca45615c22' => ['label' => 'Separator'],

        // layout: media__logos
        'layout_611f5debb0166' => ['label' => 'Logos'],

        // layout: ui__accordion
        'layout_6386c316cfd19' => ['label' => 'Accordion'],

        // layout: content__quote
        'layout_6461f19f59268' => ['label' => 'Quote'],

        // layout: media__slider
        'layout_658eafd6dde01' => ['label' => 'Slider'],

        // field: content_builder
        'field_5ee6ab5b7f5de' => [
            'label' => 'Content Builder',
            'button_label' => 'Add block',
        ],

        // field: tresc
        'field_5ee6ab827f5df' => [
            'label' => 'Text',
            'instructions' => 'Layout used to display rich text blocks.',
        ],

        // field: naglowek
        'field_5f9c058a04f6b' => [
            'label' => 'Heading',
            'instructions' => 'Used as a subtitle for the <strong>Text</strong> block.',
        ],

        // field: linki
        'field_5f88061dca809' => [
            'label' => 'Links',
            'instructions' => 'Layout used for internal or external links.',
            'button_label' => 'Add link',
        ],

        // field: link
        'field_5f880627ca80a' => [
            'label' => 'Link',
        ],

        // field: pliki
        'field_5f9c0521123fc' => [
            'label' => 'Files',
            'instructions' => 'Layout used to attach downloadable files (.pdf, .doc, etc.).',
            'button_label' => 'Add file',
        ],

        // field: plik
        'field_5f9c0521123fd' => [
            'label' => 'File',
        ],

        // field: fotografie
        'field_601c19fc6e6d4' => [
            'label' => 'Photos',
            'instructions' => 'Layout used to display 1–2 photos. For more, use <strong>Gallery</strong>.',
            'button_label' => 'Add photo',
        ],

        // field: fotografia
        'field_601c1a636e6d5' => [
            'label' => 'Photo',
        ],

        // field: galeria
        'field_5f354fe55960f' => [
            'label' => 'Gallery',
            'instructions' => 'Layout used to display more than 2 photos (best with an <strong>even</strong> number of photos).',
        ],

        // field: slider
        'field_658eafd6dde02' => [
            'label' => 'Slider',
            'instructions' => 'Layout used to display more than 2 photos (best with an <strong>even</strong> number of photos).',
        ],

        // field: slider_arrows
        'field_658eb006dde03' => [
            'label' => 'Arrows',
            'instructions' => 'Show navigation arrows',
        ],

        // field: slider_bullets
        'field_658eb020dde04' => [
            'label' => 'Dots',
            'instructions' => 'Show navigation dots',
        ],

        // field: youtube_id
        'field_5f8c65ab3df0a' => [
            'label' => 'YouTube ID',
            'instructions' => 'Layout used to display YouTube videos. Provide the video <strong>ID</strong> (e.g. https://www.youtube.com/watch?v=<strong>dQw4w9WgXcQ</strong>).',
        ],

        // field: content_separator
        'field_601ca46415c23' => [
            'label' => 'Separator',
            'message' => 'Helps separate blocks to improve content readability.',
        ],

        // field: content_quote
        'field_6461f1ab59269' => [
            'label' => 'Text',
        ],

        // field: content_quote_sign
        'field_6461f1c15926a' => [
            'label' => 'Signature',
        ],

        // field: accordion_list
        'field_6386c371cfd1c' => [
            'label' => 'Accordion',
            'button_label' => 'Add another item',
        ],

        // field: accordion_title
        'field_6386c329cfd1a' => [
            'label' => 'Title',
        ],

        // field: accordion_content
        'field_6386c334cfd1b' => [
            'label' => 'Text',
        ],

        // field: content__lead
        'field_601c9c89003af' => [
            'label' => 'Lead',
            'instructions' => 'A short text encouraging the user to visit the <strong>Post</strong>/<strong>Page</strong>.',
        ],
    ];

    public static function boot(): void
    {
        // Handles top-level fields too (including flexible_content itself).
        add_filter('acf/load_field', [self::class, 'translateField'], 20);

        // Handles layout labels + nested fields inside layouts.
        add_filter('acf/load_field/type=flexible_content', [self::class, 'translateFlexible'], 20);
    }

    public static function translateField(array $field): array
    {
        return self::applyMapRecursive($field);
    }

    public static function translateFlexible(array $field): array
    {
        $field = self::applyMapRecursive($field);

        if (empty($field['layouts']) || !is_array($field['layouts'])) {
            return $field;
        }

        foreach ($field['layouts'] as $layoutIndex => $layout) {
            if (!is_array($layout)) continue;

            // Layout label translation by layout key
            if (!empty($layout['key']) && isset(self::MAP[$layout['key']]['label'])) {
                $field['layouts'][$layoutIndex]['label'] = __(self::MAP[$layout['key']]['label'], 'zavyn-content-builder');
            }

            // Translate any fields inside the layout recursively
            if (!empty($layout['sub_fields']) && is_array($layout['sub_fields'])) {
                foreach ($layout['sub_fields'] as $i => $subField) {
                    if (!is_array($subField)) continue;
                    $field['layouts'][$layoutIndex]['sub_fields'][$i] = self::applyMapRecursive($subField);
                }
            }
        }

        return $field;
    }

    private static function applyMapRecursive(array $field): array
    {
        // Apply translation for this field by its stable "key"
        $key = $field['key'] ?? null;
        if ($key && isset(self::MAP[$key])) {
            $t = self::MAP[$key];

            foreach (['label', 'instructions', 'button_label', 'message'] as $prop) {
                if (isset($t[$prop]) && is_string($t[$prop]) && $t[$prop] !== '') {
                    $field[$prop] = __($t[$prop], 'zavyn-content-builder');
                }
            }
        }

        // Recurse into sub_fields (repeaters, groups, flexible layout sub_fields, etc.)
        if (!empty($field['sub_fields']) && is_array($field['sub_fields'])) {
            foreach ($field['sub_fields'] as $i => $sub) {
                if (!is_array($sub)) continue;
                $field['sub_fields'][$i] = self::applyMapRecursive($sub);
            }
        }

        return $field;
    }
}
