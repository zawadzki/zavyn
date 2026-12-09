<?php
declare(strict_types=1);

namespace Zavyn\Core\Admin\Settings\Render\Fields;

use Zavyn\Core\Admin\Settings\Schema\DTO\Field;
use Zavyn\Core\Admin\Settings\Schema\DTO\SettingsMeta;

final class MediaImageField
{
    public static function render(SettingsMeta $meta, Field $f, mixed $value): void
    {
        $name = $meta->option . '[' . $f->id . ']';
        $id   = isset($f->args['input_id']) ? (string) $f->args['input_id'] : $f->id;

        $attachmentId = is_numeric($value) ? (int) $value : 0;

        // Allow override
        $url = $attachmentId ? (wp_get_attachment_url($attachmentId) ?: '') : '';

        $title  = isset($f->args['title']) ? (string) $f->args['title'] : '';
        $button = isset($f->args['button']) ? (string) $f->args['button'] : '';

        $pick   = isset($f->args['upload_label']) ? (string) $f->args['upload_label'] : __('Upload', 'zavyn-core');
        $remove = isset($f->args['remove_label']) ? (string) $f->args['remove_label'] : __('Remove', 'zavyn-core');

        echo '<div class="z-media-field"'
            . ' data-target="' . esc_attr($f->id) . '"'
            . ($title !== '' ? ' data-title="' . esc_attr($title) . '"' : '')
            . ($button !== '' ? ' data-button="' . esc_attr($button) . '"' : '')
            . '>';

        // hidden input
        echo '<input type="hidden"'
            . ' id="' . esc_attr($id) . '"'
            . ' name="' . esc_attr($name) . '"'
            . ' value="' . esc_attr((string) $attachmentId) . '"'
            . ' />';

        echo '<div>';

        // preview
        echo '<div class="z-media-preview">';
        if ($url) {
            echo '<img src="' . esc_url($url) . '" alt="" />';
        }
        echo '</div>';

        // buttons
        echo '<button type="button" class="button z-media-pick">' . esc_html($pick) . '</button>';

        echo '<button type="button" class="button-link delete-attachment z-media-remove"'
            . ($attachmentId ? '' : ' disabled')
            . '>' . esc_html($remove) . '</button>';

        // inline toggle
        self::renderInlineToggle($meta, $f);

        echo '</div>';

        // description
        if (!empty($f->args['desc'])) {
            echo '<p class="description">' . wp_kses_post((string) $f->args['desc']) . '</p>';
        }

        echo '</div>';
    }

    private static function renderInlineToggle(SettingsMeta $meta, Field $f): void
    {
        if (empty($f->args['inline_toggle']) || !is_array($f->args['inline_toggle'])) {
            return;
        }

        $cfg = $f->args['inline_toggle'];

        $toggleKey = isset($cfg['id']) ? (string) $cfg['id'] : '';
        if ($toggleKey === '') {
            return;
        }

        $label = isset($cfg['label']) ? (string) $cfg['label'] : '';

        // value comes from current option state
        $raw = get_option($meta->option, []);
        $raw = is_array($raw) ? $raw : [];
        $on  = !empty($raw[$toggleKey]);

        $name = $meta->option . '[' . $toggleKey . ']';
        $id   = $toggleKey;

        $ui = isset($cfg['ui']) ? (string) $cfg['ui'] : '';
        $class = 'z-checkbox__item';
        if ($ui === 'sm') {
            $class .= ' z-checkbox__item--sm';
        }

        $noHidden = !empty($cfg['no_hidden']);

        if (!$noHidden) {
            echo '<input type="hidden" name="' . esc_attr($name) . '" value="0" />';
        }

        echo '<div class="' . esc_attr($class) . '">';
        if ($label !== '') {
            echo '<span>' . esc_html($label) . '</span>';
        }

        echo '<input type="checkbox"'
            . ' id="' . esc_attr($id) . '"'
            . ' name="' . esc_attr($name) . '"'
            . ' value="1"'
            . ($on ? ' checked' : '')
            . ' />';

        echo '<label for="' . esc_attr($id) . '"></label>';
        echo '</div>';
    }
}
