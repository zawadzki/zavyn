<?php
// Minimal WordPress stand-ins for unit tests. State lives in $GLOBALS['wp_test'] and TestCase resets it.
// They mirror what the sanitizers rely on (type and shape), not WordPress's full behaviour.
declare(strict_types=1);

$GLOBALS['wp_test'] = ['options' => [], 'filters' => [], 'mimes' => [], 'post_types' => []];

if (!function_exists('get_option')) {
    function get_option(string $name, mixed $default = false): mixed
    {
        return array_key_exists($name, $GLOBALS['wp_test']['options']) ? $GLOBALS['wp_test']['options'][$name] : $default;
    }
}

if (!function_exists('update_option')) {
    function update_option(string $name, mixed $value, mixed $autoload = null): bool
    {
        $GLOBALS['wp_test']['options'][$name] = $value;
        return true;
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
        $html = (string) preg_replace('#<(script|style)\b[^>]*>.*?</\1>#is', '', $html);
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
