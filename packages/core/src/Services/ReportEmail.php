<?php
declare(strict_types=1);

namespace Zavyn\Core\Services;

use Zavyn\Core\Admin\Branding;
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
    private const SAVE = 'zavyn_report_save';

    public static function register(): void
    {
        add_filter('cron_schedules', static fn(array $s): array => $s + [
            'zavyn_monthly' => ['interval' => self::FREQUENCIES['monthly'][1], 'display' => __('Once a month (Zavyn)', Package::TD)],
        ]);
        add_action(self::CRON, [self::class, 'send']);
        // Saving the setting (form, WP-CLI or code) turns the schedule on or off.
        add_action('add_option_' . self::OPTION, [self::class, 'schedule'], 10, 0);
        add_action('update_option_' . self::OPTION, [self::class, 'schedule'], 10, 0);
        add_action('admin_post_' . self::SAVE, [self::class, 'save']);
        // A lost event (WP-Cron drops an unknown recurrence, for example while the plugin was off) is recreated.
        add_action('init', static function (): void {
            if (self::wanted() && !wp_next_scheduled(self::CRON)) {
                self::schedule();
            }
        });
    }

    /** The report is on and has someone to send to. */
    private static function wanted(): bool
    {
        $s = self::settings();
        return $s['enabled'] === 1 && $s['recipients'] !== [];
    }

    /**
     * Why WP-Cron may not send the report, or '' when it should: cron is disabled on this site, the event is missing,
     * or it is overdue by more than two periods (no visits, or a server cron that does not run). '' when the report is off.
     */
    public static function cronProblem(): string
    {
        if (!self::wanted()) {
            return '';
        }
        if (defined('DISABLE_WP_CRON') && constant('DISABLE_WP_CRON')) {
            return 'disabled';
        }
        $next = wp_next_scheduled(self::CRON);
        if ($next === false) {
            return 'missing';
        }
        return $next < time() - 2 * self::FREQUENCIES[self::settings()['frequency']][1] ? 'overdue' : '';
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

    /** One event for the chosen frequency while the report is on and has recipients (kept when it already exists); otherwise none. */
    public static function schedule(): void
    {
        if (!self::wanted()) {
            wp_clear_scheduled_hook(self::CRON);
            return;
        }
        [$recurrence, $seconds] = self::FREQUENCIES[self::settings()['frequency']];
        if (wp_get_schedule(self::CRON) === $recurrence) {
            return; // same frequency: keep the current period, so saving again does not postpone the next report
        }
        wp_clear_scheduled_hook(self::CRON);
        wp_schedule_event(time() + $seconds, $recurrence, self::CRON);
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

    /** The settings form (Agency box on the Zavyn settings page). Not part of the settings framework, so not exported. */
    public static function save(): void
    {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('You do not have permission to do this.', Package::TD), 403);
        }
        check_admin_referer(self::SAVE);

        $result = 'agency';
        if (License::allows(License::AGENCY)) {
            $input = [
                'enabled'    => !empty($_POST['report_enabled']),
                'frequency'  => sanitize_key((string) wp_unslash($_POST['report_frequency'] ?? '')),
                'recipients' => sanitize_textarea_field((string) wp_unslash($_POST['report_recipients'] ?? '')),
            ];
            $clean = self::sanitize($input);
            update_option(self::OPTION, $clean, true);
            self::schedule(); // also when the value did not change: a lost event comes back
            $result = $clean['enabled'] === 1 && $clean['recipients'] === [] ? 'no_recipients' : 'saved';
        }

        $back = wp_get_referer() ?: admin_url('admin.php?page=' . Package::PARENT_SLUG);
        wp_safe_redirect(add_query_arg('zavyn_report', $result, remove_query_arg('zavyn_report', $back)));
        exit;
    }

    public static function render(): void
    {
        if (!current_user_can('manage_options')) {
            return;
        }
        echo '<section class="z-panel z-report">';
        echo '<h2>' . esc_html__('Hardening report emails', Package::TD) . '</h2>';
        if (!License::allows(License::AGENCY)) {
            echo '<p class="description">' . esc_html__('Scheduled hardening report emails are part of the Agency licence.', Package::TD) . '</p></section>';
            return;
        }

        $messages = [
            'saved'         => ['success', __('Report settings saved.', Package::TD)],
            'no_recipients' => ['warning', __('Saved, but no report will be sent until you enter at least one valid email address.', Package::TD)],
            'agency'        => ['error', __('Hardening report emails need the Agency licence.', Package::TD)],
        ];
        $status = isset($_GET['zavyn_report']) && is_string($_GET['zavyn_report']) ? $_GET['zavyn_report'] : '';
        if (isset($messages[$status])) {
            echo '<div class="notice notice-' . esc_attr($messages[$status][0]) . ' inline"><p>' . esc_html($messages[$status][1]) . '</p></div>';
        }
        $problem = self::cronProblem();
        if ($problem !== '') {
            $why = [
                'disabled' => __('WP-Cron does not run on page visits on this site (DISABLE_WP_CRON). Reports are sent only if a server cron job calls wp-cron.php.', Package::TD),
                'missing'  => __('The report is not scheduled yet. It is scheduled again on the next page load; if this notice stays, WP-Cron is not running.', Package::TD),
                'overdue'  => __('The report is overdue by more than two periods: WP-Cron has not run.', Package::TD),
            ][$problem];
            echo '<div class="notice notice-warning inline"><p>' . esc_html($why) . ' ' . esc_html__('Set up a server cron job that calls WordPress cron every 15 minutes, for example:', Package::TD)
                . '</p><p><code>*/15 * * * * wget -q -O - ' . esc_html(site_url('wp-cron.php?doing_wp_cron')) . ' &gt;/dev/null 2&gt;&amp;1</code></p></div>';
        }

        echo '<p class="description">' . esc_html(sprintf(
            /* translators: %s: "Zavyn", or "the plugin author" on a white-labelled site */
            __('The hardening report emails a short status summary of this site to the addresses you choose: the site address, which protections are on, the licence status (never the licence key), the WordPress update status, and the dates and types of the last five security events. It does not include IP addresses, usernames, account details or passwords. The report is sent with WordPress\'s own mail function, so the mail passes through your mail provider. Nothing is sent to %s. All recipients are in one To line, so each of them sees the other addresses.', Package::TD),
            Branding::whiteLabel() ? __('the plugin author', Package::TD) : 'Zavyn'
        )) . '</p>';

        $s = self::settings();
        echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '">';
        echo '<input type="hidden" name="action" value="' . esc_attr(self::SAVE) . '" />';
        wp_nonce_field(self::SAVE);
        echo '<p><label><input type="checkbox" name="report_enabled" value="1"' . checked($s['enabled'], 1, false) . ' /> ' . esc_html__('Email a hardening report', Package::TD) . '</label></p>';
        echo '<p><label for="zavyn-report-frequency">' . esc_html__('How often', Package::TD) . '</label><br />';
        echo '<select id="zavyn-report-frequency" name="report_frequency">';
        foreach (['weekly' => __('Weekly', Package::TD), 'monthly' => __('Monthly', Package::TD)] as $value => $label) {
            echo '<option value="' . esc_attr($value) . '"' . selected($s['frequency'], $value, false) . '>' . esc_html($label) . '</option>';
        }
        echo '</select></p>';
        echo '<p><label for="zavyn-report-recipients">' . esc_html(sprintf(
            /* translators: %d: maximum number of recipients */
            __('Recipients (up to %d email addresses, separated by commas or new lines)', Package::TD),
            self::MAX_RECIPIENTS
        )) . '</label><br />';
        echo '<textarea id="zavyn-report-recipients" name="report_recipients" rows="3" class="regular-text">' . esc_textarea(implode("\n", $s['recipients'])) . '</textarea></p>';
        submit_button(__('Save report settings', Package::TD), 'secondary', 'submit', false);
        echo '</form></section>';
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
