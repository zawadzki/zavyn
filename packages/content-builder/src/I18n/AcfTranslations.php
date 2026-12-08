<?php
declare(strict_types=1);

namespace Zavyn\ContentBuilder\I18n;

use Zavyn\ContentBuilder\Package as ContentBuilderPackage;
use Zavyn\Core\Support\Hooks;

final class AcfTranslations
{
    private const MAP = [
        // ─────────────────────────────────────────────
        // Flexible field
        // ─────────────────────────────────────────────
        'field_5ee6ab5b7f5de' => [
            'label'        => 'Content Builder',
            'button_label' => 'Add block',
        ],

        // ─────────────────────────────────────────────
        // Standalone field
        // ─────────────────────────────────────────────
        'field_601c9c89003af' => [
            'label'        => 'Lead',
            'instructions' => 'A short text encouraging the user to visit the <strong>Post</strong>/<strong>Page</strong>.',
        ],

        // ─────────────────────────────────────────────
        // Layouts
        // ─────────────────────────────────────────────
        'layout_5f9c058204f6a' => ['label' => 'Heading'],
        'layout_5ee6ab784c18c' => ['label' => 'Text'],
        'layout_6461f19f59268' => ['label' => 'Quote'],
        'layout_5f880613ca808' => ['label' => 'Links'],
        'layout_5f9c0521123fb' => ['label' => 'Files'],
        'layout_601c19fc6e6d3' => ['label' => 'Photos'],
        'layout_5f354fdf5960e' => ['label' => 'Gallery'],
        'layout_658eafd6dde01' => ['label' => 'Slider'],
        'layout_611f5debb0166' => ['label' => 'Logos'],
        'layout_5f8c659f3df09' => ['label' => 'Media Embed'],
        'layout_601ca45615c22' => ['label' => 'Separator'],
        'layout_6386c316cfd19' => ['label' => 'Accordion'],
        'layout_67a1c0f4a1b01' => ['label' => 'FAQ'],
        'layout_67a1c0f4a1b10' => ['label' => 'Pricing table'],
        'layout_67a1c0f4a1b20' => ['label' => 'Call to action'],

        // ─────────────────────────────────────────────
        // Layout library (Pro): FAQ, pricing table, call to action
        // ─────────────────────────────────────────────
        'field_67a1c0f4a1b02' => ['label' => 'Questions', 'button_label' => 'Add question', 'instructions' => 'Questions and answers, shown as an accordion and published as FAQ structured data for search engines (Pro).'],
        'field_67a1c0f4a1b03' => ['label' => 'Question'],
        'field_67a1c0f4a1b04' => ['label' => 'Answer'],
        'field_67a1c0f4a1b11' => ['label' => 'Plans', 'button_label' => 'Add plan', 'instructions' => 'Compare plans side by side (Pro).'],
        'field_67a1c0f4a1b12' => ['label' => 'Plan name'],
        'field_67a1c0f4a1b13' => ['label' => 'Price'],
        'field_67a1c0f4a1b14' => ['label' => 'Billing period'],
        'field_67a1c0f4a1b15' => ['label' => 'Features', 'instructions' => 'One feature per line.'],
        'field_67a1c0f4a1b16' => ['label' => 'Button'],
        'field_67a1c0f4a1b17' => ['label' => 'Highlight', 'message' => 'Highlight this plan'],
        'field_67a1c0f4a1b21' => ['label' => 'Heading', 'instructions' => 'A highlighted box with a heading, a short text and one button (Pro).'],
        'field_67a1c0f4a1b22' => ['label' => 'Text'],
        'field_67a1c0f4a1b23' => ['label' => 'Button'],

        // ─────────────────────────────────────────────
        // Heading
        // ─────────────────────────────────────────────
        'field_5f9c058a04f6b' => [
            'label'        => 'Heading',
            'instructions' => 'Used as a subtitle for the <strong>Text</strong> block.',
        ],

        // ─────────────────────────────────────────────
        // Text
        // ─────────────────────────────────────────────
        'field_5ee6ab827f5df' => [
            'label'        => 'Text',
            'instructions' => 'Layout used to display rich text blocks.',
        ],
        'field_694846feab508' => [
            'label'        => 'Size',
            'instructions' => 'Size',
        ],

        // ─────────────────────────────────────────────
        // Quote
        // ─────────────────────────────────────────────
        'field_6461f1ab59269' => [
            'label' => 'Text',
        ],
        'field_6461f1c15926a' => [
            'label' => 'Signature',
        ],

        // ─────────────────────────────────────────────
        // Links
        // ─────────────────────────────────────────────
        'field_5f88061dca809' => [
            'label'        => 'Links',
            'instructions' => 'Layout used for internal or external links.',
            'button_label' => 'Add link',
        ],
        'field_5f880627ca80a' => [
            'label' => 'Link',
        ],

        // ─────────────────────────────────────────────
        // Files
        // ─────────────────────────────────────────────
        'field_5f9c0521123fc' => [
            'label'        => 'Files',
            'instructions' => 'Layout used to attach downloadable files (.pdf, .doc, etc.).',
            'button_label' => 'Add file',
        ],
        'field_5f9c0521123fd' => [
            'label' => 'File',
        ],

        // ─────────────────────────────────────────────
        // Photos
        // ─────────────────────────────────────────────
        'field_601c19fc6e6d4' => [
            'label'        => 'Photos',
            'instructions' => 'Layout used to display 1–2 photos. For more, use <strong>Gallery</strong>.',
            'button_label' => 'Add photo',
        ],
        'field_601c1a636e6d5' => [
            'label' => 'Photo',
        ],

        // ─────────────────────────────────────────────
        // Gallery
        // ─────────────────────────────────────────────
        'field_5f354fe55960f' => [
            'label'        => 'Gallery',
            'instructions' => 'Layout used to display more than 2 photos (best with an <strong>even</strong> number of photos).',
        ],

        // ─────────────────────────────────────────────
        // Slider
        // ─────────────────────────────────────────────
        'field_658eafd6dde02' => [
            'label'        => 'Slider',
            'instructions' => 'Layout used to display more than 2 photos (best with an <strong>even</strong> number of photos).',
        ],
        'field_658eb006dde03' => [
            'label'        => 'Arrows',
            'instructions' => 'Show navigation arrows',
        ],
        'field_658eb020dde04' => [
            'label'        => 'Dots',
            'instructions' => 'Show navigation dots',
        ],

        // ─────────────────────────────────────────────
        // Logos
        // ─────────────────────────────────────────────
        'field_611f5debb0167' => [
            'label' => 'Logos',
        ],

        // ─────────────────────────────────────────────
        // Embed
        // ─────────────────────────────────────────────
        'field_5f8c65ab3df0a' => [
            'label'        => 'YouTube',
            'instructions' => 'Layout used to display YouTube videos. Provide the video <strong>URL</strong>.',
        ],
        'field_6948507bc1c71' => [
            'label'        => 'Vimeo',
            'instructions' => 'Layout used to display Vimeo videos. Provide the video <strong>URL</strong>.',
        ],
        'field_694850c0c1c72' => [
            'label'        => 'Source',
            'instructions' => 'Source',
        ],

        // ─────────────────────────────────────────────
        // Separator
        // ─────────────────────────────────────────────
        'field_601ca46415c23' => [
            'label'   => 'Separator',
            'message' => 'Helps separate blocks to improve content readability.',
        ],

        // ─────────────────────────────────────────────
        // Accordion
        // ─────────────────────────────────────────────
        'field_6386c371cfd1c' => [
            'label'        => 'Accordion',
            'button_label' => 'Add another item',
        ],
        'field_6386c329cfd1a' => [
            'label' => 'Title',
        ],
        'field_6386c334cfd1b' => [
            'label' => 'Text',
        ],
    ];

    public static function register(Hooks $hooks): void
    {
        // Handles top-level fields too
        $hooks->filter(ContentBuilderPackage::ID, 'acf/load_field', [self::class, 'translateField'], 20, 1);

        // Handles layout labels + nested fields inside layouts
        $hooks->filter(ContentBuilderPackage::ID, 'acf/load_field/type=flexible_content', [self::class, 'translateFlexible'], 20, 1);
    }

    /** @param array<string,mixed> $field @return array<string,mixed> */
    public static function translateField(array $field): array
    {
        return self::applyMapRecursive($field);
    }

    /** @param array<string,mixed> $field @return array<string,mixed> */
    public static function translateFlexible(array $field): array
    {
        $field = self::applyMapRecursive($field);

        if (empty($field['layouts']) || !is_array($field['layouts'])) {
            return $field;
        }

        foreach ($field['layouts'] as $layoutIndex => $layout) {
            if (!is_array($layout)) continue;

            if (!empty($layout['key']) && isset(self::MAP[$layout['key']]['label'])) {
                $field['layouts'][$layoutIndex]['label'] = __(self::MAP[$layout['key']]['label'], ContentBuilderPackage::TD);
            }

            if (!empty($layout['sub_fields']) && is_array($layout['sub_fields'])) {
                foreach ($layout['sub_fields'] as $i => $subField) {
                    if (!is_array($subField)) continue;
                    $field['layouts'][$layoutIndex]['sub_fields'][$i] = self::applyMapRecursive($subField);
                }
            }
        }

        return $field;
    }

    public static function labelFor(string $acfKey, string $fallback): string
    {
        if ($acfKey !== '' && isset(self::MAP[$acfKey]['label'])) {
            return __(self::MAP[$acfKey]['label'], ContentBuilderPackage::TD);
        }
        return __($fallback, ContentBuilderPackage::TD);
    }

    /** @param array<string,mixed> $field @return array<string,mixed> */
    private static function applyMapRecursive(array $field): array
    {
        $key = $field['key'] ?? null;
        if ($key && isset(self::MAP[$key])) {
            $t = self::MAP[$key];

            foreach (['label', 'instructions', 'button_label', 'message'] as $prop) {
                if (isset($t[$prop]) && is_string($t[$prop]) && $t[$prop] !== '') {
                    $field[$prop] = __($t[$prop], ContentBuilderPackage::TD);
                }
            }
        }

        if (!empty($field['sub_fields']) && is_array($field['sub_fields'])) {
            foreach ($field['sub_fields'] as $i => $sub) {
                if (!is_array($sub)) continue;
                $field['sub_fields'][$i] = self::applyMapRecursive($sub);
            }
        }

        return $field;
    }
}
