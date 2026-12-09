<?php
declare(strict_types=1);

namespace Zavyn\Core\Services;

use Zavyn\Core\Admin\LicensePanel;
use Zavyn\Core\Admin\SiteCareWidget;
use Zavyn\Core\Package;

/**
 * Agency: a plain-text hardening report that WP-Cron emails weekly or monthly to up to three addresses the site
 * owner typed in. Off by default. The content is limited by the privacy review (dev, M6): site name and address,
 * date, hardening toggles, licence status (never the key), WordPress update status and the last five audit events
 * as type and time only (no IP, username or account data). Sent with wp_mail(); Security logs report_sent with the
 * recipient count. The settings screen is in the Agency area of the core settings.
 */
final class ReportEmail
{
    public const OPTION = 'zavyn_report';
    public const CRON = 'zavyn_report_send';
    public const MAX_RECIPIENTS = 3;
    /** Frequency => [WP-Cron recurrence, seconds]. "weekly" is WordPress's own; "zavyn_monthly" is added here. */
    public const FREQUENCIES = ['weekly' => ['weekly', 604800], 'monthly' => ['zavyn_monthly', 2592000]];
    public const DEFAULTS = ['enabled' => 0, 'frequency' => 'weekly', 'recipients' => []];

    public static function register(): void
    {
        add_filter('cron_schedules', static fn(array $s): array => $s + [
            'zavyn_monthly' => ['interval' => self::FREQUENCIES['monthly'][1], 'display' => __('Once a month (Zavyn)', Package::TD)],
        ]);
        add_action(self::CRON, [self::class, 'send']);
        // Saving the setting (form, WP-CLI or code) turns the schedule on or off.
        add_action('add_option_' . self::OPTION, [self::class, 'schedule'], 10, 0);
        add_action('update_option_' . self::OPTION, [self::class, 'schedule'], 10, 0);
    }

    /** Sanitizes every write of the option, also from WP-CLI or another plugin (hooked on init). */
    public static function registerOption(): void
    {
        register_setting('zavyn_report', self::OPTION, [
            'type'              => 'array',
            'sanitize_callback' => [self::class, 'sanitize'],
            'default'           => self::DEFAULTS,
        ]);
    }

    /** @return array{enabled:int, frequency:string, recipients:list<string>} */
    public static function settings(): array
    {
        return self::sanitize(get_option(self::OPTION, self::DEFAULTS));
    }

    /**
     * Recipients come as a list or as text separated by commas, spaces or new lines. Only valid addresses are kept,
     * at most MAX_RECIPIENTS, without duplicates.
     *
     * @return array{enabled:int, frequency:string, recipients:list<string>}
     */
    public static function sanitize(mixed $value): array
    {
        $value = is_array($value) ? $value : [];
        $raw = $value['recipients'] ?? [];
        $raw = is_array($raw) ? $raw : preg_split('/[\s,;]+/', (string) $raw);
        $recipients = [];
        foreach ((array) $raw as $email) {
            $email = sanitize_email(is_string($email) ? $email : '');
            if ($email !== '' && is_email($email) && !in_array($email, $recipients, true)) {
                $recipients[] = $email;
            }
        }
        $frequency = (string) ($value['frequency'] ?? '');
        return [
            'enabled'    => empty($value['enabled']) ? 0 : 1,
            'frequency'  => isset(self::FREQUENCIES[$frequency]) ? $frequency : 'weekly',
            'recipients' => array_slice($recipients, 0, self::MAX_RECIPIENTS),
        ];
    }

    /** One event for the chosen frequency while the report is on and has recipients; otherwise none. */
    public static function schedule(): void
    {
        wp_clear_scheduled_hook(self::CRON);
        $s = self::settings();
        if ($s['enabled'] === 1 && $s['recipients'] !== []) {
            [$recurrence, $seconds] = self::FREQUENCIES[$s['frequency']];
            wp_schedule_event(time() + $seconds, $recurrence, self::CRON);
        }
    }

    /** Sends the report when it is on, has recipients and the site is Agency. @return bool whether wp_mail() accepted it */
    public static function send(): bool
    {
        $s = self::settings();
        if ($s['enabled'] !== 1 || $s['recipients'] === [] || !License::allows(License::AGENCY)) {
            return false;
        }
        $name = wp_specialchars_decode((string) get_bloginfo('name'), ENT_QUOTES);
        /* translators: %s: site name */
        $sent = wp_mail($s['recipients'], sprintf(__('[%s] Hardening report', Package::TD), $name), self::body());
        if ($sent) {
            /** Security logs report_sent with the number of recipients (no addresses). */
            do_action('zavyn/report/sent', count($s['recipients']));
        }
        return $sent;
    }

    /** The plain-text report. Only the items the privacy review allows. */
    public static function body(): string
    {
        $s = self::settings();
        $when = static fn(int $ts): string => wp_date((string) get_option('date_format') . ' ' . (string) get_option('time_format'), $ts) ?: '';
        $lines = [
            /* translators: 1: site name, 2: site address */
            sprintf(__('Hardening report for %1$s (%2$s)', Package::TD), wp_specialchars_decode((string) get_bloginfo('name'), ENT_QUOTES), home_url('/')),
            /* translators: 1: date and time, 2: weekly or monthly */
            sprintf(__('Date: %1$s. Sent %2$s.', Package::TD), $when(time()), $s['frequency'] === 'monthly' ? __('monthly', Package::TD) : __('weekly', Package::TD)),
            '',
            __('Hardening', Package::TD),
        ];
        $hardening = (array) apply_filters('zavyn/site_care/hardening', []);
        if ($hardening === []) {
            $lines[] = '- ' . __('No hardening information: the security plugin is not active.', Package::TD);
        }
        foreach ($hardening as $row) {
            $lines[] = '- ' . (string) ($row['label'] ?? '') . ': ' . (!empty($row['on']) ? __('On', Package::TD) : __('Off', Package::TD));
        }

        $plan = License::isAgency() ? 'Agency' : (License::isPro() ? 'Pro' : __('Free', Package::TD));
        array_push($lines, '', __('Licence', Package::TD), $plan . ': ' . LicensePanel::status(License::key(), License::state())[1]);
        array_push($lines, '', __('WordPress updates', Package::TD), SiteCareWidget::coreUpdate(get_site_transient('update_core'), (string) get_bloginfo('version')));

        array_push($lines, '', __('Last security events', Package::TD));
        // Event type and time only: the user (and anything else a filter adds) is left out.
        $events = array_slice((array) apply_filters('zavyn/site_care/events', []), 0, 5);
        if ($events === []) {
            $lines[] = '- ' . __('No recent activity recorded.', Package::TD);
        }
        foreach ($events as $e) {
            $lines[] = '- ' . $when((int) ($e['time'] ?? 0)) . ' ' . (string) ($e['label'] ?? '');
        }
        return implode("\n", $lines) . "\n";
    }
}
