<?php
declare(strict_types=1);

namespace Zavyn\Core\Admin\Settings\Render\Fields;

use Zavyn\Core\Admin\Settings\Schema\DTO\Field;
use Zavyn\Core\Admin\Settings\Schema\DTO\SettingsMeta;

final class ColorPickerField
{
    public static function render(SettingsMeta $meta, Field $f, mixed $value): void
    {
        // Option key that stores the filter value
        $filterKey = isset($f->args['filter_key']) ? (string) $f->args['filter_key'] : '';
        if ($filterKey === '') {
            if (defined('WP_DEBUG') && WP_DEBUG) {
                echo '<p class="description">' . esc_html('ColorPickerField: missing args.filter_key') . '</p>';
            }
            return;
        }

        $nameColor  = $meta->option . '[' . $f->id . ']';
        $nameFilter = $meta->option . '[' . $filterKey . ']';

        $color  = '';
        $filter = '';

        if (is_array($value)) {
            $color  = isset($value['color']) && is_scalar($value['color']) ? (string) $value['color'] : '';
            $filter = isset($value['filter']) && is_scalar($value['filter']) ? (string) $value['filter'] : '';
        } elseif (is_scalar($value)) {
            $color = (string) $value;
        }

        $class = isset($f->args['class']) ? (string) $f->args['class'] : 'zavyn-color';

        // Hidden input id so JS can target it (defaults to "zavyn-{$id}-filter")
        $targetId = isset($f->args['filter_target_id'])
            ? (string) $f->args['filter_target_id']
            : ('zavyn-' . $f->id . '-filter');

        // Visible input attrs
        $attrs = (isset($f->args['attrs']) && is_array($f->args['attrs'])) ? $f->args['attrs'] : [];
        $attrsHtml = '';
        foreach ($attrs as $k => $v) {
            if (!is_string($k) || $k === '') continue;
            $attrsHtml .= ' ' . esc_attr($k) . '="' . esc_attr((string) $v) . '"';
        }

        // Auto-wire data-filter-target if not provided
        if (!isset($attrs['data-filter-target'])) {
            $attrsHtml .= ' data-filter-target="#' . esc_attr($targetId) . '"';
        }

        echo '<input type="text"'
            . ' name="' . esc_attr($nameColor) . '"'
            . ' value="' . esc_attr($color) . '"'
            . ' class="' . esc_attr($class) . '"'
            . $attrsHtml
            . ' />';

        echo '<input type="hidden"'
            . ' id="' . esc_attr($targetId) . '"'
            . ' name="' . esc_attr($nameFilter) . '"'
            . ' value="' . esc_attr($filter) . '"'
            . ' />';

        // Optional help
        if (!empty($f->args['vars_help'])) {
            echo '<p class="description">'
                . wp_kses_post((string) $f->args['vars_help'])
                . '</p>';
            return;
        }

        if (!empty($f->args['help'])) {
            echo '<p class="description">' . wp_kses_post((string) $f->args['help']) . '</p>';
        }
    }
}
