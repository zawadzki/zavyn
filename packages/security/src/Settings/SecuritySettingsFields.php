<?php
declare(strict_types=1);

namespace Zavyn\Security\Settings;

use Zavyn\Core\Admin\Settings\SettingsRegistry;
use Zavyn\Security\Package;

final class SecuritySettingsFields
{
    /** @return array<string,mixed> */
    private static function opt(): array
    {
        return SettingsRegistry::all(Package::KEY);
    }

    public static function renderSvgEnabledField(): void
    {
        $opt = self::opt();
        $on  = !empty($opt['svg_uploads']);
        ?>
        <div class="z-checkbox__item">
            <input type="hidden"
                   name="<?php echo esc_attr(Package::OPTION); ?>[svg_uploads]"
                   value="0" />
            <span><?php echo esc_html__('Enabled', Package::TD); ?></span>
            <input
                type="checkbox"
                id="svg_uploads"
                name="<?php echo esc_attr(Package::OPTION); ?>[svg_uploads]"
                value="1"
                <?php checked($on); ?>
            />
            <label for="svg_uploads"></label>
        </div>
        <p class="description">
            <?php echo esc_html__('SVG is XML and can be unsafe. Only enable for trusted users.', Package::TD); ?>
        </p>
        <?php
    }

    public static function renderSvgAllowedUsersField(): void
    {
        $opt = self::opt();

        $ids = is_array($opt['svg_allowed_users'] ?? null) ? $opt['svg_allowed_users'] : [];
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));

        $users = [];
        if ($ids) {
            $objs = get_users(['include' => $ids, 'fields' => ['ID','display_name','user_login','user_email']]);
            foreach ($objs as $u) {
                $users[] = [
                    'id'   => (int) $u->ID,
                    'text' => sprintf('%s (%s, %s)', $u->display_name, $u->user_login, $u->user_email),
                ];
            }
        }

        $nonce = wp_create_nonce('zavyn_user_search');
        ?>
        <div
            class="z-user-picker"
            data-ajax="<?php echo esc_attr(admin_url('admin-ajax.php')); ?>"
            data-nonce="<?php echo esc_attr($nonce); ?>"
        >
            <input
                type="hidden"
                class="z-user-picker__value"
                name="<?php echo esc_attr(Package::OPTION); ?>[svg_allowed_users_csv]"
                value="<?php echo esc_attr(implode(',', $ids)); ?>"
            />

            <div class="z-user-picker__input">
                <input
                    type="text"
                    class="regular-text z-user-picker__search"
                    placeholder="<?php echo esc_attr__('Search users…', Package::TD); ?>"
                    autocomplete="off"
                />

                <div class="z-user-picker__results" hidden></div>
            </div>

            <ul class="z-user-picker__selected" data-nousers="<?php echo esc_attr__('No users selected', Package::TD); ?>"><?php
                if (!empty($users)) :
                    foreach ($users as $u) : ?>
                        <li class="z-user-chip" data-id="<?php echo (int) $u['id']; ?>">
                            <span class="z-user-chip__label"><?php echo esc_html($u['text']); ?></span>
                            <button
                                type="button"
                                class="z-user-chip__remove"
                                aria-label="<?php echo esc_attr__('Remove', Package::TD); ?>"
                            ><i class="z-icon z-icon-close"></i></button>
                        </li>
                    <?php endforeach;
                endif;
                ?></ul>

            <p class="description">
                <?php echo esc_html__('Only these users can upload SVG.', Package::TD); ?>
            </p>
        </div>
        <?php
    }

    public static function renderToggleField(array $args): void
    {
        $key  = (string) ($args['key'] ?? '');
        $desc = (string) ($args['desc'] ?? '');

        $opt = self::opt();
        $on  = $key !== '' && !empty($opt[$key]);
        ?>
        <div class="z-checkbox__item">
            <input type="hidden"
                   name="<?php echo esc_attr(Package::OPTION); ?>[<?php echo esc_attr($key); ?>]"
                   value="0" />
            <span><?php echo esc_html__('Enabled', Package::TD); ?></span>
            <input
                type="checkbox"
                id="<?php echo esc_attr($key); ?>"
                name="<?php echo esc_attr(Package::OPTION); ?>[<?php echo esc_attr($key); ?>]"
                value="1"
                <?php checked($on); ?>
            />
            <label for="<?php echo esc_attr($key); ?>"></label>
        </div>
        <?php if ($desc): ?>
        <p class="description"><?php echo esc_html($desc); ?></p>
    <?php endif;
    }

    /** @return array<string,mixed> */
    public static function sanitize(mixed $input): array
    {
        $input = is_array($input) ? $input : [];

        // Start from existing so we preserve unknown keys
        // but then overwrite known ones with normalized values
        $existing = get_option(Package::OPTION, []);
        $existing = is_array($existing) ? $existing : [];

        $out = [];

        $out['svg_uploads']            = ((string)($input['svg_uploads'] ?? '0')) === '1';
        $out['xmlrpc_harden']          = ((string)($input['xmlrpc_harden'] ?? '0')) === '1';
        $out['xmlrpc_block_pingbacks'] = ((string)($input['xmlrpc_block_pingbacks'] ?? '0')) === '1';
        $out['xmlrpc_limited_mode']    = ((string)($input['xmlrpc_limited_mode'] ?? '0')) === '1';
        $out['disable_email_login']    = ((string)($input['disable_email_login'] ?? '0')) === '1';
        $out['login_throttle']         = ((string)($input['login_throttle'] ?? '0')) === '1';
        $out['headers']                = ((string)($input['headers'] ?? '0')) === '1';
        $out['csp_report']             = ((string)($input['csp_report'] ?? '0')) === '1';
        $out['user_enumeration']       = ((string)($input['user_enumeration'] ?? '0')) === '1';

        $csv = (string) ($input['svg_allowed_users_csv'] ?? '');
        $ids = $csv !== '' ? preg_split('/\s*,\s*/', trim($csv), -1, PREG_SPLIT_NO_EMPTY) : [];
        $ids = is_array($ids) ? $ids : [];
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));

        $out['svg_allowed_users'] = $out['svg_uploads'] ? $ids : [];

        return array_merge($existing, $out);
    }
}
