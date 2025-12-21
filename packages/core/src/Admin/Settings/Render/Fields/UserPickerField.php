<?php
declare(strict_types=1);

namespace Zavyn\Core\Admin\Settings\Render\Fields;

use Zavyn\Core\Admin\Settings\Schema\DTO\Field;
use Zavyn\Core\Admin\Settings\Schema\DTO\SettingsMeta;

final class UserPickerField
{
    public static function render(SettingsMeta $meta, Field $f, mixed $value): void
    {
        // Stored value is expected to be list<int> (IDs)
        $ids = [];
        if (is_array($value)) {
            $ids = array_values(array_unique(array_filter(array_map('intval', $value))));
        }

        $users = [];
        if ($ids) {
            $objs = get_users([
                'include' => $ids,
                'fields'  => ['ID', 'display_name', 'user_login', 'user_email'],
            ]);
            foreach ($objs as $u) {
                $users[] = [
                    'id'   => (int) $u->ID,
                    'text' => sprintf('%s (%s, %s)', $u->display_name, $u->user_login, $u->user_email),
                ];
            }
        }

        $ajax  = admin_url('admin-ajax.php');
        $nonce = wp_create_nonce((string)($f->args['nonce_action'] ?? 'zavyn_user_search'));
        $nonceAction = (string) ($f->args['nonce_action'] ?? 'zavyn_user_search');

        $csvName = $meta->option . '[' . (string)($f->args['csv_key'] ?? ($f->id . '_csv')) . ']';

        $noUsersText = (string)($f->args['no_users_text'] ?? __('No users selected', 'zavyn-core'));
        $removeLabel = (string)($f->args['remove_label'] ?? __('Remove', 'zavyn-core'));
        $placeholder = (string)($f->args['placeholder'] ?? __('Search users…', 'zavyn-core'));
        $desc        = (string)($f->args['desc'] ?? '');

        echo '<div class="z-user-picker"'
            . ' data-ajax="' . esc_attr($ajax) . '"'
            . ' data-nonce="' . esc_attr($nonce) . '"'
            . ' data-nonce-action="' . esc_attr($nonceAction) . '"'
            . '>';

        // CSV hidden input
        echo '<input type="hidden" class="z-user-picker__value"'
            . ' name="' . esc_attr($csvName) . '"'
            . ' value="' . esc_attr(implode(',', $ids)) . '"'
            . ' />';

        echo '<div class="z-user-picker__input">';
        echo '<input type="text" class="regular-text z-user-picker__search"'
            . ' placeholder="' . esc_attr($placeholder) . '" autocomplete="off" />';
        echo '<div class="z-user-picker__results" hidden></div>';
        echo '</div>';
        echo '<ul class="z-user-picker__selected"'
            . ' data-nousers="' . esc_attr($noUsersText) . '"'
            . '>';

        if (!empty($users)) {
            foreach ($users as $u) {
                echo '<li class="z-user-chip" data-id="' . (int)$u['id'] . '">';
                echo '<span class="z-user-chip__label">' . esc_html($u['text']) . '</span>';
                echo '<button type="button" class="z-user-chip__remove" aria-label="' . esc_attr($removeLabel) . '">'
                    . '<i class="z-icon z-icon-close"></i></button>';
                echo '</li>';
            }
        }

        echo '</ul>';

        if ($desc !== '') {
            echo '<p class="description">' . esc_html($desc) . '</p>';
        }

        echo '</div>';
    }
}
