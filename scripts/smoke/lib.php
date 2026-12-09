<?php
// Shared helpers of the smoke check scripts (checks.php, checks-multisite.php): HTTP as the admin, WP-CLI, results.
declare(strict_types=1);

const SITE = 'http://localhost:8890';
// No npm update notice: npm prints it about once a week on stderr, which wp() captures, so one random check failed (M5 risk 5).
const WPENV = 'NPM_CONFIG_UPDATE_NOTIFIER=false npx -y @wordpress/env@12.2.0';
const PRO_KEY = 'ABCD-EFGH-IJKL-MNOP';
// WP-CLI never runs admin_init, so attach the provider sanitizers the way the plugin does before update_option.
const SAVE = 'Zavyn\\Core\\Admin\\Settings\\Kernel\\SettingsRegistrar::registerOptions(); ';

$fail = 0;
function check(string $label, bool $ok, string $detail = ''): void
{
    global $fail;
    echo ($ok ? 'ok   ' : 'FAIL ') . $label . ($ok || $detail === '' ? '' : " ($detail)") . PHP_EOL;
    $fail += $ok ? 0 : 1;
    if (!$ok && isset($GLOBALS['onFail'])) {
        ($GLOBALS['onFail'])($label); // a check script's own evidence capture
    }
}

/** Runs PHP inside WordPress with WP-CLI (on multisite, on the site at $url) and returns what it echoes. Stops the run when WP-CLI fails. */
function wp(string $php, string $url = ''): string
{
    exec(WPENV . ' run cli wp eval ' . escapeshellarg($php) . ($url !== '' ? ' --url=' . escapeshellarg($url) : '') . ' 2>&1', $out, $status);
    // wp-env adds status text (glued to the last line when the output has no newline); npx adds warnings.
    $lines = preg_replace('/(ℹ|✔|✖) .*$/u', '', preg_grep('/^npm warn/', $out, PREG_GREP_INVERT));
    if ($status !== 0) {
        fwrite(STDERR, "FAIL WP-CLI exited $status:\n" . implode("\n", $out) . PHP_EOL);
        exit(1);
    }
    return trim(implode("\n", $lines));
}

/** @return array{code:int, body:string, location:string} */
function http(string $path, ?array $post = null, array $headers = [], ?string $rawBody = null): array
{
    $ch = curl_init(str_starts_with($path, 'http') ? $path : SITE . $path);
    $jar = __DIR__ . '/.cookies';
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_COOKIEJAR => $jar,
        CURLOPT_COOKIEFILE => $jar,
        CURLOPT_HEADER => true,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_TIMEOUT => 60,
    ]);
    if ($post !== null) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, $post);
    } elseif ($rawBody !== null) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, $rawBody);
    }
    $res = (string) curl_exec($ch);
    $size = (int) curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    $code = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    $head = substr($res, 0, $size);
    preg_match('/^Location:\s*(\S+)/mi', $head, $m);
    return ['code' => $code, 'body' => substr($res, $size), 'location' => $m[1] ?? ''];
}

/** First href whose URL contains $needle, HTML-decoded. */
function href(string $html, string $needle): string
{
    preg_match_all('/href="([^"]+)"/', $html, $m);
    foreach ($m[1] as $href) {
        $href = html_entity_decode($href);
        if (str_contains($href, $needle)) {
            return $href;
        }
    }
    return '';
}

/** Activates or deactivates against the stub licence server that smoke.sh runs on the host. */
function setPro(bool $on): string
{
    $lic = 'Zavyn\\Core\\Services\\License';
    return wp($on ? "echo $lic::activate('" . PRO_KEY . "')['status'];" : "$lic::deactivate(); delete_option('zavyn_license_key');");
}
