<?php
declare(strict_types=1);

namespace Zavyn\Core\Admin;

use Zavyn\Core\Package;
use Zavyn\Core\Services\License;

/**
 * Licence box on the Zavyn settings page: key field, Activate / Deactivate, and a status line from License::state().
 */
final class LicensePanel
{
    private const ACTION = 'zavyn_license';

    public static function register(): void
    {
        add_action('admin_post_' . self::ACTION, [self::class, 'handle']);
    }

    public static function handle(): void
    {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('You do not have permission to do this.', Package::TD), 403);
        }
        check_admin_referer(self::ACTION);

        if (isset($_POST['deactivate'])) {
            License::deactivate();
        } else {
            $key = sanitize_text_field(wp_unslash((string) ($_POST['zavyn_license_key'] ?? '')));
            License::activate($key !== '' ? $key : License::key()); // empty field re-activates the stored key
        }

        $back = wp_get_referer() ?: admin_url('admin.php?page=' . Package::PARENT_SLUG);
        wp_safe_redirect($back);
        exit;
    }

    public static function render(): void
    {
        if (!current_user_can('manage_options')) {
            return;
        }

        $key = License::key();
        $state = License::state();
        [$type, $text] = self::status($key, $state);

        echo '<section class="z-panel z-license">';
        echo '<h2>' . (Branding::whiteLabel() ? esc_html__('Licence', Package::TD) : esc_html__('Zavyn Pro licence', Package::TD)) . '</h2>';
        echo '<div class="notice notice-' . esc_attr($type) . ' inline"><p class="z-license-status">' . esc_html($text) . '</p></div>';

        $upgrade = License::upgradeUrl();
        if ($upgrade !== '') {
            echo '<p><a class="button button-primary z-license-upgrade" href="' . esc_url($upgrade) . '" target="_blank" rel="noopener">'
                . esc_html__('Get Zavyn Pro', Package::TD) . '</a></p>';
        }

        echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '">';
        echo '<input type="hidden" name="action" value="' . esc_attr(self::ACTION) . '" />';
        wp_nonce_field(self::ACTION);
        echo '<p><label for="zavyn-license-key">' . esc_html__('Licence key', Package::TD) . '</label><br />';
        // The stored key is never printed back; the placeholder shows its last four characters.
        $placeholder = $key !== '' ? '••••' . substr($key, -4) : 'XXXX-XXXX-XXXX-XXXX';
        echo '<input type="text" class="regular-text" id="zavyn-license-key" name="zavyn_license_key" autocomplete="off" placeholder="' . esc_attr($placeholder) . '" /></p>';
        echo '<p>';
        submit_button(__('Activate', Package::TD), 'primary', 'activate', false);
        if ($state !== []) {
            echo ' ';
            submit_button(__('Deactivate', Package::TD), 'secondary', 'deactivate', false);
        }
        echo '</p></form></section>';
    }

    /**
     * Also the licence line of the site-care dashboard widget.
     *
     * @param array<string,mixed> $state
     * @return array{0:string,1:string} notice type and text
     */
    public static function status(string $key, array $state): array
    {
        if (License::provider() === null) {
            return ['warning', __('No licence server is configured, so Pro features are off.', Package::TD)];
        }
        if ($state === []) {
            return ['info', $key === '' ? __('Enter your licence key to turn on Pro features.', Package::TD) : __('Not activated on this site.', Package::TD)];
        }

        $date = static fn(int $ts): string => date_i18n((string) get_option('date_format'), $ts);
        $status = (string) ($state['status'] ?? '');

        if ($status === License::ACTIVE && License::isPro() && ($state['last_error'] ?? '') === License::UNREACHABLE) {
            /* translators: %s: date the offline grace period ends */
            return ['warning', sprintf(__('Active, but the licence server could not be reached. Pro stays on until %s unless a check succeeds.', Package::TD), $date((int) $state['ok_at'] + License::GRACE))];
        }
        if ($status === License::ACTIVE && License::isPro()) {
            $expires = (string) ($state['expires'] ?? '');
            $ts = $expires !== '' && $expires !== 'lifetime' ? strtotime($expires) : false;
            return ['success', $ts
                /* translators: %s: licence expiry date */
                ? sprintf(__('Active. Renews or expires on %s.', Package::TD), $date($ts))
                : __('Active.', Package::TD)];
        }

        return match ($status) {
            // Active verdict without Pro: the key changed since activation, or no check succeeded for 7 days.
            License::ACTIVE      => ['error', __('Pro features are off. Click Activate to check this licence again.', Package::TD)],
            License::EXPIRED     => ['error', __('This licence has expired. Renew it to turn Pro features back on.', Package::TD)],
            License::SITE_LIMIT  => ['error', __('This licence is already active on its maximum number of sites. Deactivate it on another site first.', Package::TD)],
            License::DISABLED    => ['error', __('This licence has been disabled.', Package::TD)],
            License::INACTIVE    => ['error', __('This licence is not active on this site. Click Activate.', Package::TD)],
            License::UNREACHABLE => ['error', __('The licence server could not be reached. Try again later.', Package::TD)],
            default              => ['error', __('This licence key is not valid.', Package::TD)],
        };
    }
}
