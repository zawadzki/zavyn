<?php
declare(strict_types=1);

namespace Zavyn\Core\Debug\Collectors;

final class SettingsCollector
{
    public static function collect(): array
    {
        global $wp_settings_sections, $wp_settings_fields;

        $sections = is_array($wp_settings_sections) ? $wp_settings_sections : [];
        $fields   = is_array($wp_settings_fields) ? $wp_settings_fields : [];

        // Filter to only "zavyn" pages (or your hub slug(s))
        $onlyPages = ['zavyn']; // add more if you have them

        $outSections = [];
        foreach ($sections as $page => $pageSections) {
            if (!in_array((string) $page, $onlyPages, true)) continue;
            foreach ((array) $pageSections as $id => $data) {
                $outSections[] = [
                    'page'  => (string) $page,
                    'id'    => (string) $id,
                    'title' => isset($data['title']) ? wp_strip_all_tags((string) $data['title']) : '',
                ];
            }
        }

        $outFields = [];
        foreach ($fields as $page => $pageSections) {
            if (!in_array((string) $page, $onlyPages, true)) continue;
            foreach ((array) $pageSections as $sectionId => $sectionFields) {
                foreach ((array) $sectionFields as $fieldId => $data) {
                    $outFields[] = [
                        'page'    => (string) $page,
                        'section' => (string) $sectionId,
                        'id'      => (string) $fieldId,
                        'title'   => isset($data['title']) ? wp_strip_all_tags((string) $data['title']) : '',
                    ];
                }
            }
        }

        return [
            'sections' => $outSections,
            'fields'   => $outFields,
            'counts'   => [
                'sections' => count($outSections),
                'fields'   => count($outFields),
            ],
        ];
    }
}
