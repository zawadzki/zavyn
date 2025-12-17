<?php
declare(strict_types=1);

namespace Zavyn\Core\Admin\Settings;

final class SecuritySettings
{
    private const TD = 'zavyn-core';

    public const OPTION     = 'zavyn_security';
    public const GROUP_SLUG = 'zavyn_security';
    public const PAGE_SLUG  = 'zavyn_security';

    public const DEFAULTS = [
        'svg_enabled'         => 0,
        'svg_allowed_users'   => [],
        'disable_xmlrpc'      => 1,
        'disable_email_login' => 1,
    ];

    public static function register(): void
    {
        add_action('admin_init', [self::class, 'registerSettings']);
        add_action('zavyn/admin/settings/panels', [self::class, 'renderPanel'], 1);
    }

    public static function registerSettings(): void
    {
        register_setting(
            self::GROUP_SLUG,
            self::OPTION,
            [
                'type'              => 'array',
                'sanitize_callback' => [self::class, 'sanitize'],
                'default'           => self::DEFAULTS,
            ]
        );

        add_settings_section(
            'zavyn_security_section',
            esc_html__('Security', self::TD),
            static function (): void {
                echo '<p class="description">' .
                    esc_html__('Security-related options for the Zavyn stack.', self::TD) .
                    '</p>';
            },
            self::PAGE_SLUG
        );

        add_settings_field(
            'svg_enabled',
            esc_html__('Allow SVG uploads', self::TD),
            [self::class, 'renderSvgEnabledField'],
            self::PAGE_SLUG,
            'zavyn_security_section',
            ['label_for' => 'svg_enabled']
        );

        add_settings_field(
            'svg_allowed_users',
            esc_html__('SVG allowed users', self::TD),
            [self::class, 'renderSvgAllowedUsersField'],
            self::PAGE_SLUG,
            'zavyn_security_section'
        );

        add_settings_field(
            'disable_xmlrpc',
            esc_html__('Disable XML-RPC', self::TD),
            [self::class, 'renderToggleField'],
            self::PAGE_SLUG,
            'zavyn_security_section',
            [
                'key' => 'disable_xmlrpc',
                'desc' => __('Disables XML-RPC endpoints (recommended unless you explicitly need it).', self::TD),
            ]
        );

        add_settings_field(
            'disable_email_login',
            esc_html__('Disable email login', self::TD),
            [self::class, 'renderToggleField'],
            self::PAGE_SLUG,
            'zavyn_security_section',
            [
                'key' => 'disable_email_login',
                'desc' => __('Forces login by username only.', self::TD),
            ]
        );
    }

    public static function renderPanel(): void
    {
        echo '<section id="zavyn-panel-security" class="z-settings-panel">';
        echo '<div id="zavyn-settings-sections--security" class="z-settings-sections">';
        echo '<form method="post" action="options.php">';

        settings_fields(self::GROUP_SLUG);
        do_settings_sections(self::PAGE_SLUG);
        submit_button();

        echo '</form>';
        echo '</div>';
        echo '</section>';
    }

    private static function option(): array
    {
        $opt = get_option(self::OPTION, []);
        return wp_parse_args(is_array($opt) ? $opt : [], self::DEFAULTS);
    }

    public static function renderSvgEnabledField(): void
    {
        $opt = self::option();
        $on  = !empty($opt['svg_enabled']);
        ?>
        <div class="z-checkbox__item">
            <span><?php echo esc_html__('Enable SVG uploads.', self::TD); ?></span>
            <input
                type="checkbox"
                id="svg_enabled"
                name="<?php echo esc_attr(self::OPTION); ?>[svg_enabled]"
                value="1"
                <?php checked($on); ?>
            />
            <label for="svg_enabled"></label>
        </div>
        <p class="description">
            <?php echo esc_html__('SVG is XML and can be unsafe. Only enable for trusted users.', self::TD); ?>
        </p>
        <?php
    }

    public static function renderSvgAllowedUsersField(): void
    {
        $opt = self::option();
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
                name="<?php echo esc_attr(self::OPTION); ?>[svg_allowed_users_csv]"
                value="<?php echo esc_attr(implode(',', $ids)); ?>"
            />

            <div class="z-user-picker__input">
                <input
                    type="text"
                    class="regular-text z-user-picker__search"
                    placeholder="<?php echo esc_attr__('Search users…', self::TD); ?>"
                    autocomplete="off"
                />

                <div class="z-user-picker__results" hidden></div>
            </div>

            <ul class="z-user-picker__selected" data-nousers="<?php echo esc_attr__('No users selected', self::TD); ?>"><?php
                if (!empty($users)) :
                    foreach ($users as $u) : ?>
                        <li class="z-user-chip" data-id="<?php echo (int) $u['id']; ?>">
                            <span class="z-user-chip__label"><?php echo esc_html($u['text']); ?></span>
                            <button
                                type="button"
                                class="z-user-chip__remove"
                                aria-label="<?php echo esc_attr__('Remove', self::TD); ?>"
                            ><i class="z-icon z-icon-close"></i></button>
                        </li>
                    <?php endforeach;
                endif;
                ?></ul>

            <p class="description">
                <?php echo esc_html__('Only these users can upload SVG.', self::TD); ?>
            </p>
        </div>
        <?php
    }

    public static function renderToggleField(array $args): void
    {
        $key  = (string) ($args['key'] ?? '');
        $desc = (string) ($args['desc'] ?? '');

        $opt = self::option();
        $on  = !empty($opt[$key]);
        ?>
        <div class="z-checkbox__item">
            <span><?php echo esc_html__('Enabled', self::TD); ?></span>
            <input
                type="checkbox"
                id="<?php echo esc_attr($key); ?>"
                name="<?php echo esc_attr(self::OPTION); ?>[<?php echo esc_attr($key); ?>]"
                value="1"
                <?php checked($on); ?>
            />
            <label for="<?php echo esc_attr($key); ?>"></label>
        </div>
        <?php if ($desc): ?>
        <p class="description"><?php echo esc_html($desc); ?></p>
    <?php endif;
    }

    public static function sanitize(mixed $input): array
    {
        $input = is_array($input) ? $input : [];

        $enabledSvg = !empty($input['svg_enabled']) ? 1 : 0;

        $csv = (string) ($input['svg_allowed_users_csv'] ?? '');
        $ids = preg_split('/[,\s]+/', $csv, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $ids = array_values(array_unique(array_filter(array_map(
            static fn($v) => absint(trim((string) $v)),
            $ids
        ))));

        $toggle = static fn(string $k): int => !empty($input[$k]) ? 1 : 0;

        return [
            'svg_enabled'               => $enabledSvg,
            'svg_allowed_users'         => $ids,

            'disable_xmlrpc'            => $toggle('disable_xmlrpc'),
            'disable_email_login'       => $toggle('disable_email_login'),
        ];
    }
}
