<?php
declare(strict_types=1);

namespace Zavyn\Security\Admin\Ajax;

use Zavyn\Core\Services\Capabilities;
use Zavyn\Core\Support\Hooks;
use Zavyn\Security\Package as SecurityPackage;

final class UserSearch
{
    private const ACTION = 'zavyn_user_search';

    public static function register(Hooks $hooks): void
    {
        $hooks->action(SecurityPackage::ID, 'wp_ajax_' . self::ACTION, [self::class, 'handle'], 10, 0);
    }

    public static function handle(): void
    {
        if (!Capabilities::canManageZavyn()) {
            wp_send_json_error(['message' => 'Forbidden'], 403);
        }

        $nonceAction = isset($_GET['nonce_action'])
            ? sanitize_key((string) wp_unslash($_GET['nonce_action']))
            : self::ACTION;

        check_ajax_referer($nonceAction, 'nonce');

        $term = isset($_GET['term']) ? sanitize_text_field((string) wp_unslash($_GET['term'])) : '';
        if ($term === '' || strlen($term) < 2) {
            wp_send_json_success([]);
        }

        $users = get_users([
            'search'         => '*' . $term . '*',
            'search_columns' => ['user_login', 'user_nicename', 'user_email', 'display_name'],
            'number'         => 20,
            'fields'         => ['ID', 'display_name', 'user_login', 'user_email'],
        ]);

        $out = [];
        foreach ($users as $u) {
            $out[] = [
                'id'   => (int) $u->ID,
                'text' => sprintf('%s (%s, %s)', $u->display_name, $u->user_login, $u->user_email),
            ];
        }

        wp_send_json_success($out);
    }
}
