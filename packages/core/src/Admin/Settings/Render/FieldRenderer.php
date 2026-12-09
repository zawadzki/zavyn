<?php
declare(strict_types=1);

namespace Zavyn\Core\Admin\Settings\Render;

use Zavyn\Core\Admin\Settings\Schema\DTO\Field;
use Zavyn\Core\Admin\Settings\Schema\DTO\SettingsMeta;

final class FieldRenderer
{
    public static function render(SettingsMeta $meta, Field $f, mixed $value): void
    {
        $type = (string) $f->type;

        switch ($type) {
            case 'text':
                Fields\TextField::render($meta, $f, $value);
                return;

            case 'number':
                Fields\NumberField::render($meta, $f, $value);
                return;

            case 'hidden':
                Fields\HiddenField::render($meta, $f, $value);
                return;

            case 'toggle':
                Fields\ToggleField::render($meta, $f, $value);
                return;

            case 'modules_toggles':
                Fields\ModulesTogglesField::render($meta, $f, $value);
                return;

            case 'media_image':
                Fields\MediaImageField::render($meta, $f, $value);
                return;

            case 'user_picker':
                Fields\UserPickerField::render($meta, $f, $value);
                return;

            case 'color_picker':
                Fields\ColorPickerField::render($meta, $f, $value);
                return;

            case 'callback':
                $cb = $f->args['callback'] ?? null;
                if (is_callable($cb)) {
                    $cb();
                    return;
                }
                echo '<p class="description">Invalid callback field.</p>';
                return;

            default:
                echo '<p class="description">Unknown field type: ' . esc_html($type) . '</p>';
        }
    }
}
