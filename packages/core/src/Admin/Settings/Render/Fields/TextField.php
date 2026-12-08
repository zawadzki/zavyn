<?php
declare(strict_types=1);

namespace Zavyn\Core\Admin\Settings\Render\Fields;

use Zavyn\Core\Admin\Settings\Schema\DTO\Field;
use Zavyn\Core\Admin\Settings\Schema\DTO\SettingsMeta;

final class TextField
{
    public static function render(SettingsMeta $meta, Field $f, mixed $value): void
    {
        $name  = $meta->option . '[' . $f->id . ']';
        $val   = is_scalar($value) ? (string) $value : '';
        $class = isset($f->args['class']) ? (string) $f->args['class'] : 'regular-text';

        $attrs = (isset($f->args['attrs']) && is_array($f->args['attrs'])) ? $f->args['attrs'] : [];
        $attrsHtml = '';
        foreach ($attrs as $k => $v) {
            if (!is_string($k) || $k === '') continue;
            $attrsHtml .= ' ' . esc_attr($k) . '="' . esc_attr((string) $v) . '"';
        }

        echo '<input type="text"'
            . ' id="' . esc_attr($f->id) . '"'
            . ' name="' . esc_attr($name) . '"'
            . ' value="' . esc_attr($val) . '"'
            . ' class="' . esc_attr($class) . '"'
            . $attrsHtml
            . ' />';

        if (!empty($f->args['help'])) {
            echo '<p class="description">' . wp_kses_post((string) $f->args['help']) . '</p>';
        }
    }
}
