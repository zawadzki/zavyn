<?php
// Self-test for the SVG upload sanitizer. Run: php scripts/svg-sanitizer-selftest.php (exit 1 on failure).
declare(strict_types=1);

require __DIR__ . '/../packages/security/src/Wp/SvgUploads.php';

use Zavyn\Security\Wp\SvgUploads;

$fail = 0;
$check = static function (string $label, bool $ok) use (&$fail): void {
    echo ($ok ? 'ok   ' : 'FAIL ') . $label . PHP_EOL;
    $fail += $ok ? 0 : 1;
};

$ns = 'xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink"';
$safe = static fn (?string $out): bool => $out !== null
    && preg_match('#<script|onload|onclick|onbegin|javascript:|foreignobject|<animate|<set\b|<a\b|data:|evil|@import#i', $out) !== 1;

$check('script element removed', $safe(SvgUploads::sanitize("<svg $ns><script>alert(1)</script></svg>")));
$check('onload on root removed', $safe(SvgUploads::sanitize("<svg $ns onload=\"alert(1)\"/>")));
$check('javascript: href removed', $safe(SvgUploads::sanitize("<svg $ns><use href=\"javascript:alert(1)\"/><use xlink:href=\" JaVaScRiPt:alert(1)\"/></svg>")));
$check('foreignObject removed', $safe(SvgUploads::sanitize("<svg $ns><foreignObject><body xmlns=\"http://www.w3.org/1999/xhtml\" onload=\"alert(1)\"/></foreignObject></svg>")));
$check('animate href rewrite removed', $safe(SvgUploads::sanitize("<svg $ns><a><animate attributeName=\"href\" values=\"javascript:alert(1)\"/><text>x</text></a><set attributeName=\"onclick\" to=\"alert(1)\"/></svg>")));
$check('entity declarations rejected', SvgUploads::sanitize("<!DOCTYPE svg [<!ENTITY x \"&#60;script&#62;\">]><svg $ns>&x;</svg>") === null);
$check('external href and data: removed', $safe(SvgUploads::sanitize("<svg $ns><use href=\"https://evil.test/a.svg#x\"/><use href=\"data:image/svg+xml,evil\"/></svg>")));
$check('unsafe css removed', $safe(SvgUploads::sanitize("<svg $ns><style>@import url(https://evil.test/x.css);</style><rect style=\"fill:url(https://evil.test/a)\"/><rect style=\"background:u\\72l(evil)\"/></svg>")));
$check('css split by nested element removed', $safe(SvgUploads::sanitize("<svg $ns xmlns:h=\"urn:h\"><style>u<h:a>z</h:a>rl(//evil)</style><style>@im<h:b/>port '//evil';</style></svg>")));
$check('css hidden by comment markers removed', $safe(SvgUploads::sanitize("<svg $ns><style>a{content:\"/*\"} @import url(//evil); b{content:\"*/\"}</style></svg>")));
$check('image-set removed', $safe(SvgUploads::sanitize("<svg $ns><style>a{background:image-set(\"//evil/a.png\" 1x)}</style><rect style=\"background:-webkit-image-set('//evil/b.png' 1x)\"/></svg>")));
$check('utf-16 entity declarations rejected', SvgUploads::sanitize((string) mb_convert_encoding("<?xml version=\"1.0\" encoding=\"UTF-16\"?><!DOCTYPE svg [<!ENTITY x \"y\">]><svg $ns><text>&x;</text></svg>", 'UTF-16', 'UTF-8')) === null);
$check('payload after 2048 bytes still sanitized', $safe(SvgUploads::sanitize('<?xml version="1.0"?><!--' . str_repeat('x', 4096) . "--><svg $ns><script>alert(1)</script></svg>")));
$check('non-svg root rejected', SvgUploads::sanitize('<html><body onload="alert(1)"/></html>') === null);
$check('malformed xml rejected', SvgUploads::sanitize("<svg $ns><g></svg>") === null);
$check('gzip (svgz content) rejected', SvgUploads::sanitize((string) gzencode("<svg $ns/>")) === null);

$icon = "<svg $ns viewBox=\"0 0 24 24\"><defs><linearGradient id=\"g\"><stop offset=\"0\" stop-color=\"#f00\"/></linearGradient></defs>"
    . "<path d=\"M0 0h24v24H0z\" fill=\"url(#g)\" style=\"fill:url(#g)\"/><use xlink:href=\"#g\"/><text x=\"1\">Hi</text></svg>";
$out = (string) SvgUploads::sanitize($icon);
$check('benign icon kept intact', str_contains($out, 'viewBox="0 0 24 24"') && str_contains($out, 'fill="url(#g)"')
    && str_contains($out, 'style="fill:url(#g)"') && str_contains($out, 'xlink:href="#g"') && str_contains($out, '<stop offset="0" stop-color="#f00"/>')
    && str_contains($out, '>Hi</text>'));

exit($fail > 0 ? 1 : 0);
