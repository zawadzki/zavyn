<?php
// Minimal WordPress stand-ins for unit tests. State lives in $GLOBALS['wp_test'] and TestCase resets it.
// They mirror what the sanitizers rely on (type and shape), not WordPress's full behaviour.
declare(strict_types=1);

$GLOBALS['wp_test'] = ['options' => [], 'filters' => [], 'actions' => [], 'mimes' => [], 'post_types' => []];

if (!function_exists('get_option')) {
    function get_option(string $name, mixed $default = false): mixed
    {
        return array_key_exists($name, $GLOBALS['wp_test']['options']) ? $GLOBALS['wp_test']['options'][$name] : $default;
    }
}

// register_setting() callbacks outlive a test, like SettingsRegistrar's once-per-request flag does.
$GLOBALS['wp_settings'] = [];

if (!function_exists('register_setting')) {
    function register_setting(string $group, string $name, array $args = []): void
    {
        $GLOBALS['wp_settings'][$name] = $args + ['group' => $group];
    }
}

if (!function_exists('update_option')) {
    /** Runs the registered sanitize_callback first, as sanitize_option() does in WordPress. */
    function update_option(string $name, mixed $value, mixed $autoload = null): bool
    {
        $cb = $GLOBALS['wp_settings'][$name]['sanitize_callback'] ?? null;
        $GLOBALS['wp_test']['options'][$name] = is_callable($cb) ? $cb($value) : $value;
        return true;
    }
}

if (!function_exists('delete_option')) {
    function delete_option(string $name): bool
    {
        unset($GLOBALS['wp_test']['options'][$name]);
        return true;
    }
}

if (!function_exists('add_action')) {
    function add_action(string $hook, callable $cb, int $priority = 10, int $args = 1): bool
    {
        $GLOBALS['wp_test']['actions'][$hook][] = $cb;
        return true;
    }
}

if (!function_exists('do_action')) {
    function do_action(string $hook, mixed ...$args): void
    {
        foreach ($GLOBALS['wp_test']['actions'][$hook] ?? [] as $cb) {
            $cb(...$args);
        }
    }
}

if (!function_exists('has_action')) {
    function has_action(string $hook): bool
    {
        return !empty($GLOBALS['wp_test']['actions'][$hook]);
    }
}

if (!function_exists('home_url')) {
    function home_url(string $path = ''): string
    {
        return 'https://site.test' . $path;
    }
}

if (!function_exists('wp_clear_scheduled_hook')) {
    function wp_clear_scheduled_hook(string $hook): int
    {
        $had = isset($GLOBALS['wp_test']['cron'][$hook]);
        unset($GLOBALS['wp_test']['cron'][$hook]);
        return (int) $had;
    }
}

if (!function_exists('apply_filters')) {
    /** One callback per hook is enough for these tests: TestCase::filter() sets it. */
    function apply_filters(string $hook, mixed $value, mixed ...$args): mixed
    {
        $cb = $GLOBALS['wp_test']['filters'][$hook] ?? null;
        return $cb === null ? $value : $cb($value, ...$args);
    }
}

if (!function_exists('absint')) {
    function absint(mixed $v): int
    {
        return abs((int) $v);
    }
}

if (!function_exists('sanitize_text_field')) {
    function sanitize_text_field(string $s): string
    {
        return trim((string) preg_replace('/\s+/', ' ', strip_tags($s)));
    }
}

if (!function_exists('sanitize_key')) {
    function sanitize_key(string $key): string
    {
        return (string) preg_replace('/[^a-z0-9_\-]/', '', strtolower($key));
    }
}

if (!function_exists('wp_kses_post')) {
    function wp_kses_post(string $html): string
    {
        // Like kses: disallowed tags go, their text stays.
        return strip_tags($html, '<a><strong><em><b><i><br><span>');
    }
}

if (!function_exists('get_post_mime_type')) {
    function get_post_mime_type(int $id): string|false
    {
        return $GLOBALS['wp_test']['mimes'][$id] ?? false;
    }
}

if (!function_exists('get_post_types')) {
    /** @return array<string,string> */
    function get_post_types(array $args = [], string $output = 'names'): array
    {
        return $GLOBALS['wp_test']['post_types'];
    }
}

if (!function_exists('__')) {
    function __(string $text, string $domain = 'default'): string
    {
        return $text;
    }
}

// Current user: $GLOBALS['wp_test']['user_roles'] (unset = logged out).
if (!function_exists('is_user_logged_in')) {
    function is_user_logged_in(): bool
    {
        return isset($GLOBALS['wp_test']['user_roles']);
    }
}

if (!function_exists('wp_get_current_user')) {
    function wp_get_current_user(): object
    {
        return (object) ['roles' => $GLOBALS['wp_test']['user_roles'] ?? []];
    }
}

if (!function_exists('admin_url')) {
    function admin_url(string $path = ''): string
    {
        return 'https://site.test/wp-admin/' . ltrim($path, '/');
    }
}

if (!function_exists('esc_attr__')) {
    function esc_attr__(string $text, string $domain = 'default'): string
    {
        return htmlspecialchars($text, ENT_QUOTES);
    }
}

if (!function_exists('esc_html__')) {
    function esc_html__(string $text, string $domain = 'default'): string
    {
        return htmlspecialchars($text, ENT_QUOTES);
    }
}

if (!function_exists('switch_to_blog')) {
    /** Each site keeps its own option store in $GLOBALS['wp_test']['blogs'][id]; the current one is 'options'. */
    function switch_to_blog(int $id): bool
    {
        $t = &$GLOBALS['wp_test'];
        $cur = $t['blog'] ?? 1;
        $t['blogs'][$cur] = $t['options'];
        $t['stack'][] = $cur;
        $t['blog'] = $id;
        $t['options'] = $t['blogs'][$id] ?? [];
        return true;
    }
}

if (!function_exists('get_main_site_id')) {
    function get_main_site_id(): int
    {
        return 1;
    }
}

if (!function_exists('restore_current_blog')) {
    function restore_current_blog(): bool
    {
        $t = &$GLOBALS['wp_test'];
        $t['blogs'][$t['blog'] ?? 1] = $t['options'];
        $t['blog'] = array_pop($t['stack']) ?? 1;
        $t['options'] = $t['blogs'][$t['blog']] ?? [];
        return true;
    }
}

// Views: escaping and JSON as WordPress does them, close enough to test markup and output safety.
if (!defined('ABSPATH')) {
    define('ABSPATH', '/tmp/wordpress/');
}

if (!function_exists('esc_html')) {
    function esc_html(string $s): string
    {
        return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('esc_attr')) {
    function esc_attr(string $s): string
    {
        return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('esc_url')) {
    /** Like WordPress: only allowed protocols survive (javascript: and data: give an empty string). */
    function esc_url(string $url): string
    {
        $url = trim($url);
        return preg_match('#^(https?:|mailto:|/|\#)#i', $url) === 1 ? htmlspecialchars($url, ENT_QUOTES, 'UTF-8') : '';
    }
}

if (!function_exists('wp_strip_all_tags')) {
    function wp_strip_all_tags(string $s): string
    {
        return trim(strip_tags((string) preg_replace('#<(script|style)[^>]*?>.*?</\1>#si', '', $s)));
    }
}

if (!function_exists('wp_json_encode')) {
    function wp_json_encode(mixed $data, int $flags = 0): string|false
    {
        return json_encode($data, $flags);
    }
}

if (!function_exists('is_admin')) {
    function is_admin(): bool
    {
        return false;
    }
}

if (!function_exists('get_current_screen')) {
    /** The edit screen set by a test in $GLOBALS['wp_test']['screen'], or null. */
    function get_current_screen(): ?object
    {
        return $GLOBALS['wp_test']['screen'] ?? null;
    }
}

if (!function_exists('is_email')) {
    function is_email(string $email): string|false
    {
        return filter_var($email, FILTER_VALIDATE_EMAIL) !== false ? $email : false;
    }
}

if (!function_exists('sanitize_email')) {
    function sanitize_email(string $email): string
    {
        return trim($email);
    }
}

if (!function_exists('wp_mail')) {
    /** As WordPress: pre_wp_mail can short-circuit. Tests capture mail there; nothing is ever sent. */
    function wp_mail(string|array $to, string $subject, string $message, string|array $headers = '', array $attachments = []): bool
    {
        $pre = apply_filters('pre_wp_mail', null, compact('to', 'subject', 'message', 'headers', 'attachments'));
        return $pre !== null ? (bool) $pre : false;
    }
}

if (!function_exists('wp_schedule_event')) {
    /** Records the event in $GLOBALS['wp_test']['cron'][hook] = [timestamp, recurrence]. */
    function wp_schedule_event(int $timestamp, string $recurrence, string $hook): bool
    {
        $GLOBALS['wp_test']['cron'][$hook] = [$timestamp, $recurrence];
        return true;
    }
}

if (!function_exists('get_bloginfo')) {
    function get_bloginfo(string $show = ''): string
    {
        return ['name' => 'Client &amp; Co', 'version' => '6.9'][$show] ?? '';
    }
}

if (!function_exists('wp_specialchars_decode')) {
    function wp_specialchars_decode(string $text, int $quote = ENT_NOQUOTES): string
    {
        return htmlspecialchars_decode($text, $quote);
    }
}

if (!function_exists('wp_date')) {
    function wp_date(string $format, ?int $timestamp = null): string
    {
        return gmdate('Y-m-d H:i', $timestamp ?? time());
    }
}

if (!function_exists('get_site_transient')) {
    function get_site_transient(string $name): mixed
    {
        return $GLOBALS['wp_test']['site_transients'][$name] ?? false;
    }
}

if (!function_exists('delete_site_transient')) {
    function delete_site_transient(string $name): bool
    {
        unset($GLOBALS['wp_test']['site_transients'][$name]);
        return true;
    }
}

if (!function_exists('wp_next_scheduled')) {
    function wp_next_scheduled(string $hook): int|false
    {
        return $GLOBALS['wp_test']['cron'][$hook][0] ?? false;
    }
}

if (!function_exists('wp_get_schedule')) {
    function wp_get_schedule(string $hook): string|false
    {
        return $GLOBALS['wp_test']['cron'][$hook][1] ?? false;
    }
}
