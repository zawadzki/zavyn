<?php
declare(strict_types=1);

namespace Zavyn\Core\Admin\Settings\Render\Fields;

use Zavyn\Core\Admin\Settings\Schema\DTO\Field;
use Zavyn\Core\Admin\Settings\Schema\DTO\SettingsMeta;

final class HiddenField
{
    public static function render(SettingsMeta $meta, Field $f, mixed $value): void
    {
        $name = $meta->option . '[' . $f->id . ']';
        $val  = is_scalar($value) ? (string) $value : '';

        $idAttr = isset($f->args['id']) ? (string) $f->args['id'] : '';

        echo '<input type="hidden"'
            . ' name="' . esc_attr($name) . '"'
            . ' value="' . esc_attr($val) . '"'
            . ($idAttr !== '' ? ' id="' . esc_attr($idAttr) . '"' : '')
            . ' />';
    }
}
