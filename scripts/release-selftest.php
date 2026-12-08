<?php
// Self-test: scripts/release.sh refuses to build when a plugin's header version has no "## [<slug> <version>]"
// entry in the changelog, names the plugin and version, and leaves dist/ alone.
// Run: php scripts/release-selftest.php (exit 1 on failure). Fast: the check runs before anything is built
// (ZAVYN_CHANGELOG points release.sh at a temporary changelog).
declare(strict_types=1);

$fail = 0;
$check = static function (string $label, bool $ok, string $detail = '') use (&$fail): void {
    echo ($ok ? 'ok   ' : 'FAIL ') . $label . ($ok || $detail === '' ? '' : " ($detail)") . PHP_EOL;
    $fail += $ok ? 0 : 1;
};

$root = dirname(__DIR__);
$version = static function (string $pkg) use ($root): string {
    preg_match('/^ \* Version:\s*(\S+)/m', (string) file_get_contents("$root/packages/$pkg/zavyn-$pkg.php"), $m);
    return $m[1] ?? '';
};
$v = array_combine(['core', 'security', 'admin-theme', 'content-builder'], array_map($version, ['core', 'security', 'admin-theme', 'content-builder']));
$entry = static fn(string $pkg, string $ver): string => "## [zavyn-$pkg $ver] - 2026-12-08\n\n- Something.\n\n";

/** @return array{int, string} exit code and output of release.sh with $changelog */
$release = static function (string $changelog) use ($root): array {
    $file = tempnam(sys_get_temp_dir(), 'zavyn-changelog-');
    file_put_contents($file, $changelog);
    exec('ZAVYN_CHANGELOG=' . escapeshellarg($file) . ' ' . escapeshellarg("$root/scripts/release.sh") . ' 2>&1', $out, $status);
    unlink($file);
    return [$status, implode("\n", $out)];
};

$marker = "$root/dist/.release-selftest";
@mkdir("$root/dist");
file_put_contents($marker, 'kept');

// Security has no entry: refused, named, nothing built or removed.
[$status, $out] = $release("# Changelog\n\n" . $entry('core', $v['core']) . $entry('admin-theme', $v['admin-theme']) . $entry('content-builder', $v['content-builder']));
$check('refused without a security entry, naming the plugin and version', $status !== 0 && str_contains($out, "zavyn-security {$v['security']} has no"), $out);
$check('dist/ left alone when refused', is_file($marker));

// An entry for another plugin with the same version does not count (core and Content Builder share 0.1.0 today).
[$status, $out] = $release("# Changelog\n\n" . $entry('content-builder', $v['core']) . $entry('security', $v['security']) . $entry('admin-theme', $v['admin-theme']));
$check('an entry for another plugin with the same version does not count', $status !== 0 && str_contains($out, "zavyn-core {$v['core']} has no"), $out);

// A heading for an older version does not count either.
[$status, $out] = $release("# Changelog\n\n" . $entry('core', '0.0.9') . $entry('security', $v['security']) . $entry('admin-theme', $v['admin-theme']) . $entry('content-builder', $v['content-builder']));
$check('a heading for an older version does not count', $status !== 0 && str_contains($out, "zavyn-core {$v['core']} has no"), $out);

unlink($marker);
exit($fail > 0 ? 1 : 0);
