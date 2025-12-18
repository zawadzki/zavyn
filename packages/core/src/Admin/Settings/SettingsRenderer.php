<?php
declare(strict_types=1);

namespace Zavyn\Core\Admin\Settings;

final class SettingsRenderer
{
    public static function renderSection(string $page, string $sectionId): void
    {
        global $wp_settings_sections, $wp_settings_fields;

        if (empty($wp_settings_sections[$page][$sectionId])) {
            return;
        }

        $section = $wp_settings_sections[$page][$sectionId];

        if (!empty($section['title'])) {
            echo "<h2>{$section['title']}</h2>\n";
        }

        if (!empty($section['callback'])) {
            call_user_func($section['callback'], $section);
        }

        if (empty($wp_settings_fields[$page][$sectionId])) {
            return;
        }

        echo '<table class="form-table" role="presentation">';
        do_settings_fields($page, $sectionId);
        echo '</table>';
    }
}
