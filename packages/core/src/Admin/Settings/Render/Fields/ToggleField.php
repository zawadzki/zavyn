<?php
declare(strict_types=1);

namespace Zavyn\Core\Admin\Settings\Render\Fields;

use Zavyn\Core\Admin\Settings\Schema\DTO\Field;
use Zavyn\Core\Admin\Settings\Schema\DTO\SettingsMeta;

final class ToggleField
{
    /**
     * "On" or "Off" after a switch. The server marks the one that applies; the admin theme stylesheet then
     * follows the checkbox (input:checked ~ .z-toggle-state) so the text changes with the click.
     */
    public static function state(bool $on): string
    {
        return '<span class="z-toggle-state" aria-hidden="true">'
            . '<span class="z-toggle-state__on"' . ($on ? '' : ' hidden') . '>' . esc_html__('On', 'zavyn-core') . '</span>'
            . '<span class="z-toggle-state__off"' . ($on ? ' hidden' : '') . '>' . esc_html__('Off', 'zavyn-core') . '</span>'
            . '</span>';
    }

    public static function render(SettingsMeta $meta, Field $f, mixed $value): void
    {
        $name = $meta->option . '[' . $f->id . ']';
        $id   = isset($f->args['id']) ? (string) $f->args['id'] : $f->id;

        $on = false;
        if (is_bool($value)) $on = $value;
        elseif (is_numeric($value)) $on = ((int) $value) === 1;
        elseif (is_string($value)) $on = $value === '1';

        echo '<div class="z-checkbox__item">';

        echo '<input type="hidden" name="' . esc_attr($name) . '" value="0" />';
        echo '<input type="checkbox"'
            . ' id="' . esc_attr($id) . '"'
            . ' name="' . esc_attr($name) . '"'
            . ' value="1"'
            . ($on ? ' checked' : '')
            . ' />';

        echo '<label for="' . esc_attr($id) . '"></label>';
        echo self::state($on);
        echo '</div>';

        if (!empty($f->args['desc'])) {
            echo '<p class="description">' . wp_kses_post((string) $f->args['desc']) . '</p>';
        }
    }
}
