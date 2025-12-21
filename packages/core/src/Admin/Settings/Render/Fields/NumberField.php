<?php
declare(strict_types=1);

namespace Zavyn\Core\Admin\Settings\Render\Fields;

use Zavyn\Core\Admin\Settings\Schema\DTO\Field;
use Zavyn\Core\Admin\Settings\Schema\DTO\SettingsMeta;

final class NumberField
{
    public static function render(SettingsMeta $meta, Field $f, mixed $value): void
    {
        // Name follows the standard option array convention: option[field_id]
        $name = (string) $meta->option . '[' . (string) $f->id . ']';

        $idAttr   = esc_attr((string) $f->id);
        $nameAttr = esc_attr($name);

        $raw = $value;
        if ($raw === null || $raw === '') {
            $raw = $f->default ?? '';
        }

        // Keep empty if not numeric
        $val = is_numeric($raw) ? (string) $raw : '';

        $class = isset($f->args['class']) ? (string) $f->args['class'] : 'regular-text';
        $classAttr = esc_attr($class);

        $placeholder = isset($f->args['placeholder'])
            ? ' placeholder="' . esc_attr((string) $f->args['placeholder']) . '"'
            : '';

        $min  = array_key_exists('min', $f->args)  ? ' min="' . esc_attr((string) $f->args['min']) . '"' : '';
        $max  = array_key_exists('max', $f->args)  ? ' max="' . esc_attr((string) $f->args['max']) . '"' : '';
        $step = array_key_exists('step', $f->args) ? ' step="' . esc_attr((string) $f->args['step']) . '"' : '';

        $readonly = !empty($f->args['readonly']) ? ' readonly' : '';
        $disabled = !empty($f->args['disabled']) ? ' disabled' : '';

        echo '<input'
            . ' type="number"'
            . ' id="' . $idAttr . '"'
            . ' name="' . $nameAttr . '"'
            . ' value="' . esc_attr($val) . '"'
            . $placeholder
            . $min
            . $max
            . $step
            . ' class="' . $classAttr . '"'
            . $readonly
            . $disabled
            . ' />';

        $help = (string) ($f->args['help'] ?? '');
        $desc = (string) ($f->args['desc'] ?? '');
        $text = $help !== '' ? $help : $desc;

        if ($text !== '') {
            echo '<p class="description">' . esc_html($text) . '</p>';
        }
    }
}
