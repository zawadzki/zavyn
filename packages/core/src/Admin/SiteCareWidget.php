<?php
declare(strict_types=1);

namespace Zavyn\Core\Admin;

use Zavyn\Core\Package;
use Zavyn\Core\Services\License;

/**
 * Pro: a read-only "Site care" dashboard widget for the client's administrators: which hardening is on, the
 * licence state, the last audit events and whether WordPress itself has an update. It writes nothing and sends no
 * request: the update status is WordPress's own cached check (update_core). Security fills the hardening and
 * activity lists through the zavyn/site_care/hardening and zavyn/site_care/events filters.
 */
final class SiteCareWidget
{
    public const PRO_FEATURE = 'site_care';
    public const ID = 'zavyn_site_care';

    public static function register(): void
    {
        add_filter('zavyn/features/defaults', static fn(array $d): array => $d + [
            self::PRO_FEATURE => ['default' => true, 'requires_pro' => true],
        ]);
        add_action('wp_dashboard_setup', static function (): void {
            if (current_user_can('manage_options') && License::allows(self::PRO_FEATURE)) {
                wp_add_dashboard_widget(self::ID, __('Site care', Package::TD), [self::class, 'render']);
            }
        });
    }

    public static function render(): void
    {
        echo '<div class="z-site-care">';

        echo '<h3>' . esc_html__('Hardening', Package::TD) . '</h3>';
        /** @var list<array{label:string, on:bool}> $hardening */
        $hardening = (array) apply_filters('zavyn/site_care/hardening', []);
        if ($hardening === []) {
            echo '<p>' . esc_html__('No hardening information: the security plugin is not active.', Package::TD) . '</p>';
        } else {
            echo '<ul>';
            foreach ($hardening as $row) {
                echo '<li>' . esc_html((string) ($row['label'] ?? '')) . ': <strong>'
                    . esc_html(!empty($row['on']) ? __('On', Package::TD) : __('Off', Package::TD)) . '</strong></li>';
            }
            echo '</ul>';
        }

        echo '<h3>' . esc_html__('Licence', Package::TD) . '</h3>';
        echo '<p>' . esc_html(LicensePanel::status(License::key(), License::state())[1]) . '</p>';

        echo '<h3>' . esc_html__('WordPress updates', Package::TD) . '</h3>';
        echo '<p>' . esc_html(self::coreUpdate(get_site_transient('update_core'), (string) get_bloginfo('version'))) . '</p>';

        echo '<h3>' . esc_html__('Recent activity', Package::TD) . '</h3>';
        /** @var list<array{time:int, label:string, user:string}> $events */
        $events = array_slice((array) apply_filters('zavyn/site_care/events', []), 0, 5);
        if ($events === []) {
            echo '<p>' . esc_html__('No recent activity recorded.', Package::TD) . '</p>';
        } else {
            echo '<ul>';
            foreach ($events as $e) {
                $time = (int) ($e['time'] ?? 0);
                $user = (string) ($e['user'] ?? '');
                echo '<li>' . esc_html(($time > 0 ? wp_date((string) get_option('date_format') . ' ' . (string) get_option('time_format'), $time) . ' · ' : '')
                    . (string) ($e['label'] ?? '') . ($user !== '' ? ' · ' . $user : '')) . '</li>';
            }
            echo '</ul>';
        }

        echo '</div>';
    }

    /**
     * WordPress core update status from the cached update_core site transient (no request).
     *
     * @param mixed $transient get_site_transient('update_core'): an object with updates[] of {response, current}
     */
    public static function coreUpdate(mixed $transient, string $running): string
    {
        if (!is_object($transient) || !isset($transient->updates)) {
            return __('WordPress has not checked for updates yet.', Package::TD);
        }
        foreach ((array) $transient->updates as $offer) {
            if (is_object($offer) && ($offer->response ?? '') === 'upgrade' && version_compare((string) ($offer->current ?? ''), $running, '>')) {
                /* translators: 1: available WordPress version, 2: installed version */
                return sprintf(__('WordPress %1$s is available. This site runs %2$s.', Package::TD), (string) $offer->current, $running);
            }
        }
        /* translators: %s: installed WordPress version */
        return sprintf(__('WordPress %s is up to date.', Package::TD), $running);
    }
}
