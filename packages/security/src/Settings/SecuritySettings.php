<?php
declare(strict_types=1);

namespace Zavyn\Security\Settings;

use Zavyn\Core\Services\Features;
use Zavyn\Security\Package;
use Zavyn\Core\Admin\Settings\SettingsRenderer;
use Zavyn\Security\Support\SecurityOptions;

final class SecuritySettings
{
    public static function register(): void
    {
        if (is_admin()) {
            add_action('admin_init', [self::class, 'registerSettings']);
            add_filter('zavyn/admin/settings/tabs', [self::class, 'registerTab'], 10, 1);
            add_action('zavyn/admin/settings/panels', [self::class, 'renderPanel'], 1);
        }
    }

    public static function registerSettings(): void
    {

        register_setting(
            Package::GROUP_SLUG,
            Package::OPTION,
            [
                'type'              => 'array',
                'sanitize_callback' => [self::class, 'sanitize'],
                'default'           => Package::DEFAULTS,
            ]
        );

        add_settings_section(
            Package::SECTION_ID,
            esc_html__('Security', Package::TD),
            static function (): void {
                echo '<p class="description">' .
                    esc_html__('Security-related options for the Zavyn stack.', Package::TD) .
                    '</p>';
            },
            Package::PAGE_SLUG
        );

        add_settings_field(
            'svg_uploads',
            esc_html__('Allow SVG uploads', Package::TD),
            [self::class, 'renderSvgEnabledField'],
            Package::PAGE_SLUG,
            Package::SECTION_ID,
            ['label_for' => 'svg_uploads']
        );

        add_settings_field(
            'svg_allowed_users',
            esc_html__('SVG allowed users', Package::TD),
            [self::class, 'renderSvgAllowedUsersField'],
            Package::PAGE_SLUG,
            Package::SECTION_ID
        );

        add_settings_field(
            'disable_xmlrpc',
            esc_html__('Disable XML-RPC', Package::TD),
            [self::class, 'renderToggleField'],
            Package::PAGE_SLUG,
            Package::SECTION_ID,
            [
                'key' => 'disable_xmlrpc',
                'desc' => __('Disables XML-RPC endpoints (recommended unless you explicitly need it).', Package::TD),
            ]
        );

        add_settings_field(
            'disable_email_login',
            esc_html__('Disable email login', Package::TD),
            [self::class, 'renderToggleField'],
            Package::PAGE_SLUG,
            Package::SECTION_ID,
            [
                'key' => 'disable_email_login',
                'desc' => __('Forces login by username only.', Package::TD),
            ]
        );

        add_settings_field(
            'login_throttle',
            esc_html__('Login throttle', Package::TD),
            [self::class, 'renderToggleField'],
            Package::PAGE_SLUG,
            Package::SECTION_ID,
            [
                'key'  => 'login_throttle',
                'desc' => __('Rate-limits login attempts to slow brute-force attacks.', Package::TD),
            ]
        );

        add_settings_field(
            'headers',
            esc_html__('Security headers', Package::TD),
            [self::class, 'renderToggleField'],
            Package::PAGE_SLUG,
            Package::SECTION_ID,
            [
                'key'  => 'headers',
                'desc' => __('Adds hardening headers (X-Content-Type-Options, Referrer-Policy, etc.).', Package::TD),
            ]
        );

        add_settings_field(
            'csp_report',
            esc_html__('CSP report endpoint', Package::TD),
            [self::class, 'renderToggleField'],
            Package::PAGE_SLUG,
            Package::SECTION_ID,
            [
                'key'  => 'csp_report',
                'desc' => __('Enables the REST endpoint that receives Content-Security-Policy violation reports.', Package::TD),
            ]
        );

        add_settings_field(
            'user_enumeration',
            esc_html__('User enumeration hardening', Package::TD),
            [self::class, 'renderToggleField'],
            Package::PAGE_SLUG,
            Package::SECTION_ID,
            [
                'key'  => 'user_enumeration',
                'desc' => __('Hardens common user enumeration vectors (e.g. ?author=, REST users exposure).', Package::TD),
            ]
        );
    }

    public static function registerTab(array $tabs): array
    {
        $tabs['security'] = [
            'label' => esc_html__('Security', Package::TD),
            'panel' => 'zavyn-panel-security',
        ];
        return $tabs;
    }

    public static function renderPanel(): void
    {
        echo '<section id="zavyn-panel-security" class="z-settings-panel" role="tabpanel" tabindex="0">';
        echo '<div id="zavyn-settings-sections--security" class="z-settings-sections">';
        echo '<form method="post" action="options.php">';

        settings_fields(Package::GROUP_SLUG);
        SettingsRenderer::renderSection(Package::PAGE_SLUG, Package::SECTION_ID);
        submit_button();

        echo '</form>';
        echo '</div>';
        echo '</section>';
    }

    public static function renderSvgEnabledField(): void
    {
        $opt = SecurityOptions::all();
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
        $opt = SecurityOptions::all();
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

        $opt = SecurityOptions::all();
        $on  = !empty($opt[$key]);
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

        $out = [];

        // checkboxes: explicit false when missing
        // checkboxes
        $out['svg_uploads']         = ((string)($input['svg_uploads'] ?? '0')) === '1';
        $out['disable_xmlrpc']      = ((string)($input['disable_xmlrpc'] ?? '0')) === '1';
        $out['disable_email_login'] = ((string)($input['disable_email_login'] ?? '0')) === '1';
        $out['login_throttle']      = ((string)($input['login_throttle'] ?? '0')) === '1';
        $out['headers']             = ((string)($input['headers'] ?? '0')) === '1';
        $out['csp_report']          = ((string)($input['csp_report'] ?? '0')) === '1';
        $out['user_enumeration']    = ((string)($input['user_enumeration'] ?? '0')) === '1';

        $csv = (string) ($input['svg_allowed_users_csv'] ?? '');
        $ids = $csv !== '' ? preg_split('/\s*,\s*/', trim($csv), -1, PREG_SPLIT_NO_EMPTY) : [];
        $ids = is_array($ids) ? $ids : [];
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));

        $out['svg_allowed_users'] = $out['svg_uploads'] ? $ids : [];

        $existing = get_option(Package::OPTION, []);
        $existing = is_array($existing) ? $existing : [];

        return array_merge($existing, $out);
    }
}
