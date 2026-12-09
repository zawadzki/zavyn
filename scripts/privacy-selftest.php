<?php
// Privacy self-test: the plugins make no outbound call the site owner did not ask for. Fails when plugin source
// (PHP, TS/JS, CSS, JSON, views; not built files or vendor) calls the network from PHP, or names an external host
// that is not on the list below with its reason. A new host or call must be added here on purpose, together with the
// readme External services section. Run: php scripts/privacy-selftest.php (exit 1 on failure).
declare(strict_types=1);

$root = dirname(__DIR__);

// PHP functions that open a network connection. Zavyn's own code uses none of them.
const NETWORK_CALLS = '/\b(wp_remote_(get|post|head|request)|wp_safe_remote_(get|post|head|request)|download_url|curl_init|curl_exec|fsockopen|pfsockopen|stream_socket_client|wp_update_plugins|wp_update_themes|wp_version_check)\s*\(|\bnew\s+\\\\?WP_Http\b|file_get_contents\(\s*[\'"]https?:/i';

// External hosts that may appear in plugin source, and why none of them is a call the plugin makes on its own.
const ALLOWED_HOSTS = [
    'www.youtube-nocookie.com' => 'Embed layout: the visitor\'s browser loads the player only where an editor added a YouTube block (readme External services)',
    'player.vimeo.com'         => 'Embed layout: the visitor\'s browser loads the player only where an editor added a Vimeo block (readme External services)',
    'schema.org'               => 'FAQ layout: the @context value of the JSON-LD data; nothing is fetched',
    'secure.gravatar.com'      => 'Security headers: allowed in the CSP img-src for WordPress\'s own avatars; Zavyn loads nothing from it',
    'zawdam.dev'               => 'Plain links (admin header logo, plugin and author URI, icon font metadata); nothing is fetched',
    'www.w3.org'               => 'XML and SVG namespace names; nothing is fetched',
    'www.gnu.org'              => 'Licence URL in plugin headers; nothing is fetched',
    'github.com'               => 'Source credit in a comment (Admin Theme colour filter solver); nothing is fetched',
];

$fail = 0;
$check = static function (string $label, bool $ok, string $detail = '') use (&$fail): void {
    echo ($ok ? 'ok   ' : 'FAIL ') . $label . ($ok || $detail === '' ? '' : PHP_EOL . $detail) . PHP_EOL;
    $fail += $ok ? 0 : 1;
};

/** @return list<string> plugin source files, relative to the repository root */
$sources = static function () use ($root): array {
    $files = [];
    foreach (glob("$root/packages/*", GLOB_ONLYDIR) as $pkg) {
        $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($pkg, FilesystemIterator::SKIP_DOTS));
        foreach ($it as $file) {
            $rel = substr((string) $file, strlen($root) + 1);
            if (preg_match('#/(vendor|node_modules|assets/dist|build|languages)/#', $rel) || !preg_match('#\.(php|ts|js|mjs|css|json)$#', $rel)) {
                continue;
            }
            $files[] = $rel;
        }
    }
    sort($files);
    return $files;
};

/** Network calls in PHP and external hosts anywhere in $files. @return array{0:list<string>,1:array<string,list<string>>} */
$scan = static function (array $files, callable $read): array {
    $calls = [];
    $hosts = [];
    foreach ($files as $rel) {
        $code = $read($rel);
        if (str_ends_with($rel, '.php')) {
            // Comments do not call anything: strip them before looking for calls.
            $stripped = '';
            foreach (token_get_all($code) as $t) {
                $stripped .= is_array($t) ? (in_array($t[0], [T_COMMENT, T_DOC_COMMENT], true) ? '' : $t[1]) : $t;
            }
            foreach (explode("\n", $stripped) as $i => $line) {
                if (preg_match(NETWORK_CALLS, $line)) {
                    $calls[] = "$rel: " . trim($line);
                }
            }
        }
        preg_match_all('#\b(?:https?:)?//([a-z0-9.-]+\.[a-z]{2,})#i', $code, $m);
        foreach (array_unique(array_map('strtolower', $m[1])) as $host) {
            $hosts[$host][] = $rel;
        }
    }
    return [$calls, $hosts];
};

// The scanner itself: a network call and an unknown host are found; comments and allowed hosts pass.
$fixtures = [
    'a.php' => "<?php\n// wp_remote_get('https://x.test') in a comment\n\$r = wp_remote_post(\$url, []);\n",
    'b.php' => "<?php\n\$c = curl_init(); \$h = new \\WP_Http();\n",
    'c.ts'  => "const u = 'https://evil.example.net/p.js'; const ok = 'https://player.vimeo.com/video/1';\n",
    'd.php' => "<?php\n/** https://www.w3.org namespace */ echo 'no call';\n",
];
[$calls, $hosts] = $scan(array_keys($fixtures), static fn(string $f): string => $fixtures[$f]);
$check('scanner: finds wp_remote_post, curl_init and new WP_Http outside comments', count($calls) === 2 && str_contains($calls[0], 'wp_remote_post') && str_contains($calls[1], 'curl_init'), implode("\n", $calls));
$check('scanner: finds every host, including one in a comment', array_keys($hosts) === ['x.test', 'evil.example.net', 'player.vimeo.com', 'www.w3.org'], implode(', ', array_keys($hosts)));

// The real plugin source.
$files = $sources();
$check('plugin source found', count($files) > 100, (string) count($files));
[$calls, $hosts] = $scan($files, static fn(string $f): string => (string) file_get_contents("$root/$f"));
$check('no PHP network call in the plugins', $calls === [], implode("\n", $calls));
$unknown = array_diff_key($hosts, ALLOWED_HOSTS);
$check('every external host in the plugins is on the allowed list', $unknown === [], implode("\n", array_map(static fn(string $h): string => "$h: " . implode(', ', array_unique($hosts[$h])), array_keys($unknown))));

echo $fail === 0 ? "privacy self-test: all passed\n" : "privacy self-test: $fail failed\n";
exit($fail > 0 ? 1 : 0);
