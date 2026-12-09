<?php
// Docs check for docs/*.md (run by scripts/check.sh): every relative link points to an existing file (and heading, for
// #anchors), and every backticked Zavyn name (filter or action zavyn/..., constant ZAVYN_..., option zavyn_...)
// appears in the plugin code under packages/, and no page uses tier wording (TIER_WORDS). Exit 1 on any failure.
// Run: php scripts/docs-check.php
declare(strict_types=1);

// Words that only make sense with paid tiers: Pro or Agency labels, licence gates, the licence box, upgrade links.
const TIER_WORDS = '/\bPro\b|\bAgency (licen[cs]e|tier|feature)|License::allows|requires_pro|licen[cs]e (box|key|gate|tier)|upgrade link|Get Zavyn/i';

$root = dirname(__DIR__);
$fail = 0;
$bad = static function (string $msg) use (&$fail): void {
    echo "FAIL $msg" . PHP_EOL;
    $fail++;
};

// All plugin code and data as one haystack (PHP, JSON, CSS and JS sources; not built files or translations).
$code = '';
$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator("$root/packages", FilesystemIterator::SKIP_DOTS));
foreach ($it as $file) {
    $path = (string) $file;
    if (preg_match('#\.(php|json)$#', $path) && !str_contains($path, '/vendor/')) {
        $code .= file_get_contents($path) . "\n";
    }
}

/** A name built in code as 'prefix' . '_rest' (for example zavyn_security_audit_seq): both parts must be literals. */
$built = static function (string $name) use ($code): bool {
    for ($i = strrpos($name, '_'); $i !== false && $i > 0; $i = strrpos(substr($name, 0, $i), '_')) {
        if (str_contains($code, "'" . substr($name, 0, $i) . "'") && str_contains($code, "'" . substr($name, $i))) {
            return true;
        }
    }
    return false;
};

/** GitHub-style anchors of the headings in a markdown file. @return list<string> */
$anchors = static function (string $md): array {
    preg_match_all('/^#{1,6}\s+(.+)$/m', $md, $m);
    return array_map(static function (string $h): string {
        $h = strtolower(trim(str_replace('`', '', $h)));
        $h = preg_replace('/[^\p{L}\p{N} _-]/u', '', $h);
        return str_replace(' ', '-', $h);
    }, $m[1]);
};

$pages = array_merge(glob("$root/docs/*.md") ?: [], glob("$root/docs/*/*.md") ?: []);
if ($pages === []) {
    $bad('no pages under docs/');
}
foreach ($pages as $page) {
    $md = (string) file_get_contents($page);
    $rel = substr($page, strlen($root) + 1);
    $body = preg_replace('/^```.*?^```/ms', '', $md); // names in code blocks are checked too, links are not

    // Relative links: [text](path.md) or (path.md#anchor) or (#anchor).
    preg_match_all('/\]\(([^)\s]+)\)/', $body, $links);
    foreach ($links[1] as $link) {
        if (preg_match('#^[a-z]+:#i', $link)) {
            continue; // external
        }
        [$file, $anchor] = array_pad(explode('#', $link, 2), 2, '');
        $target = $file === '' ? $page : realpath(dirname($page) . '/' . $file);
        if ($target === false || !is_file($target)) {
            $bad("$rel: link to missing file $link");
            continue;
        }
        if ($anchor !== '' && !in_array($anchor, $anchors((string) file_get_contents($target)), true)) {
            $bad("$rel: link to missing heading $link");
        }
    }

    // Zavyn is free: no page describes a paid tier, a licence gate or the old licence box ("ACF Pro" is another product).
    foreach (explode("\n", $md) as $i => $line) {
        if (preg_match(TIER_WORDS, str_replace('ACF Pro', '', $line), $hit)) {
            $bad("$rel:" . ($i + 1) . ": tier wording '{$hit[0]}'");
        }
    }

    // Backticked Zavyn names must exist in the code.
    preg_match_all('/`([^`]+)`/', $md, $ticks);
    foreach ($ticks[1] as $tick) {
        preg_match_all('#zavyn/[a-z0-9_/-]+[a-z0-9_]|ZAVYN_[A-Z0-9_]+|zavyn_[a-z0-9_]*[a-z0-9]#', $tick, $names);
        foreach ($names[0] as $name) {
            if (!str_contains($code, $name) && !$built($name)) {
                $bad("$rel: `$name` not found in packages/");
            }
        }
    }
}

echo $fail === 0 ? 'docs check: ' . count($pages) . " pages, links and names ok\n" : "docs check: $fail problem(s)\n";
exit($fail > 0 ? 1 : 0);
