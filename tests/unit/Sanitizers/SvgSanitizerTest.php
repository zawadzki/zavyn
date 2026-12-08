<?php
declare(strict_types=1);

namespace Zavyn\Tests\Sanitizers;

use PHPUnit\Framework\Attributes\DataProvider;
use Zavyn\Security\Wp\SvgUploads;
use Zavyn\Tests\TestCase;

/** The cases of scripts/svg-sanitizer-selftest.php, which stays as the quick gate check. */
final class SvgSanitizerTest extends TestCase
{
    private const NS = 'xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink"';
    private const UNSAFE = '#<script|onload|onclick|onbegin|javascript:|foreignobject|<animate|<set\b|<a\b|data:|evil|@import#i';

    /** @return array<string,array{string}> */
    public static function unsafe(): array
    {
        $ns = self::NS;
        return [
            'script element'          => ["<svg $ns><script>alert(1)</script></svg>"],
            'onload on root'          => ["<svg $ns onload=\"alert(1)\"/>"],
            'javascript: href'        => ["<svg $ns><use href=\"javascript:alert(1)\"/><use xlink:href=\" JaVaScRiPt:alert(1)\"/></svg>"],
            'foreignObject'           => ["<svg $ns><foreignObject><body xmlns=\"http://www.w3.org/1999/xhtml\" onload=\"alert(1)\"/></foreignObject></svg>"],
            'animate href rewrite'    => ["<svg $ns><a><animate attributeName=\"href\" values=\"javascript:alert(1)\"/><text>x</text></a><set attributeName=\"onclick\" to=\"alert(1)\"/></svg>"],
            'external and data: href' => ["<svg $ns><use href=\"https://evil.test/a.svg#x\"/><use href=\"data:image/svg+xml,evil\"/></svg>"],
            'unsafe css'              => ["<svg $ns><style>@import url(https://evil.test/x.css);</style><rect style=\"fill:url(https://evil.test/a)\"/><rect style=\"background:u\\72l(evil)\"/></svg>"],
            'css split by element'    => ["<svg $ns xmlns:h=\"urn:h\"><style>u<h:a>z</h:a>rl(//evil)</style><style>@im<h:b/>port '//evil';</style></svg>"],
            'css comment markers'     => ["<svg $ns><style>a{content:\"/*\"} @import url(//evil); b{content:\"*/\"}</style></svg>"],
            'image-set'               => ["<svg $ns><style>a{background:image-set(\"//evil/a.png\" 1x)}</style><rect style=\"background:-webkit-image-set('//evil/b.png' 1x)\"/></svg>"],
            'payload after 2048 bytes' => ['<?xml version="1.0"?><!--' . str_repeat('x', 4096) . "--><svg $ns><script>alert(1)</script></svg>"],
        ];
    }

    #[DataProvider('unsafe')]
    public function testUnsafeContentIsRemoved(string $svg): void
    {
        $out = SvgUploads::sanitize($svg);

        self::assertNotNull($out);
        self::assertDoesNotMatchRegularExpression(self::UNSAFE, $out);
    }

    /** @return array<string,array{string}> */
    public static function rejected(): array
    {
        $ns = self::NS;
        return [
            'entity declarations'        => ["<!DOCTYPE svg [<!ENTITY x \"&#60;script&#62;\">]><svg $ns>&x;</svg>"],
            'utf-16 entity declarations' => [(string) mb_convert_encoding("<?xml version=\"1.0\" encoding=\"UTF-16\"?><!DOCTYPE svg [<!ENTITY x \"y\">]><svg $ns><text>&x;</text></svg>", 'UTF-16', 'UTF-8')],
            'non-svg root'               => ['<html><body onload="alert(1)"/></html>'],
            'malformed xml'              => ["<svg $ns><g></svg>"],
            'gzip (svgz)'                => [(string) gzencode("<svg $ns/>")],
        ];
    }

    #[DataProvider('rejected')]
    public function testFileIsRejected(string $svg): void
    {
        self::assertNull(SvgUploads::sanitize($svg));
    }

    public function testBenignIconIsKeptIntact(): void
    {
        $ns = self::NS;
        $out = (string) SvgUploads::sanitize("<svg $ns viewBox=\"0 0 24 24\"><defs><linearGradient id=\"g\"><stop offset=\"0\" stop-color=\"#f00\"/></linearGradient></defs>"
            . "<path d=\"M0 0h24v24H0z\" fill=\"url(#g)\" style=\"fill:url(#g)\"/><use xlink:href=\"#g\"/><text x=\"1\">Hi</text></svg>");

        foreach (['viewBox="0 0 24 24"', 'fill="url(#g)"', 'style="fill:url(#g)"', 'xlink:href="#g"', '<stop offset="0" stop-color="#f00"/>', '>Hi</text>'] as $part) {
            self::assertStringContainsString($part, $out);
        }
    }
}
