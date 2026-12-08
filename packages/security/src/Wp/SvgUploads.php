<?php
declare(strict_types=1);

namespace Zavyn\Security\Wp;

use DOMDocument;
use DOMElement;
use DOMNode;
use Zavyn\Core\Support\Hooks;
use Zavyn\Security\Admin\Settings\SecurityOptions;
use Zavyn\Security\Package as SecurityPackage;

final class SvgUploads
{
    private const SVG_NS = 'http://www.w3.org/2000/svg';
    private const XLINK_NS = 'http://www.w3.org/1999/xlink';

    /** Allowed element local names (lowercase). No script, foreignObject, animate/set, a, image, iframe. */
    private const ELEMENTS = [
        'svg', 'g', 'defs', 'symbol', 'use', 'title', 'desc', 'metadata', 'switch',
        'path', 'rect', 'circle', 'ellipse', 'line', 'polyline', 'polygon',
        'text', 'tspan', 'textpath',
        'lineargradient', 'radialgradient', 'stop', 'clippath', 'mask', 'pattern', 'marker', 'style',
        'filter', 'feblend', 'fecolormatrix', 'fecomponenttransfer', 'fecomposite', 'feconvolvematrix',
        'fediffuselighting', 'fedisplacementmap', 'fedistantlight', 'fedropshadow', 'feflood',
        'fefunca', 'fefuncb', 'fefuncg', 'fefuncr', 'fegaussianblur', 'femerge', 'femergenode',
        'femorphology', 'feoffset', 'fepointlight', 'fespecularlighting', 'fespotlight', 'fetile', 'feturbulence',
    ];

    /** Allowed attribute names (lowercase, without namespace prefix). Event handlers are never listed. */
    private const ATTRIBUTES = [
        'id', 'class', 'style', 'lang', 'tabindex', 'role', 'aria-label', 'aria-hidden', 'aria-labelledby', 'aria-describedby',
        'version', 'baseprofile', 'viewbox', 'preserveaspectratio', 'width', 'height', 'x', 'y', 'x1', 'x2', 'y1', 'y2',
        'cx', 'cy', 'r', 'rx', 'ry', 'fx', 'fy', 'fr', 'd', 'points', 'pathlength', 'transform', 'href',
        'fill', 'fill-opacity', 'fill-rule', 'stroke', 'stroke-width', 'stroke-opacity', 'stroke-linecap',
        'stroke-linejoin', 'stroke-miterlimit', 'stroke-dasharray', 'stroke-dashoffset', 'opacity', 'color',
        'display', 'visibility', 'overflow', 'clip-path', 'clip-rule', 'clippathunits', 'mask', 'maskunits',
        'maskcontentunits', 'filter', 'filterunits', 'primitiveunits', 'marker-start', 'marker-mid', 'marker-end',
        'markerwidth', 'markerheight', 'markerunits', 'refx', 'refy', 'orient',
        'gradientunits', 'gradienttransform', 'spreadmethod', 'offset', 'stop-color', 'stop-opacity',
        'patternunits', 'patterncontentunits', 'patterntransform',
        'font-family', 'font-size', 'font-style', 'font-weight', 'font-variant', 'letter-spacing', 'word-spacing',
        'text-anchor', 'text-decoration', 'dominant-baseline', 'alignment-baseline', 'baseline-shift',
        'dx', 'dy', 'rotate', 'textlength', 'lengthadjust', 'startoffset', 'method', 'spacing', 'space',
        'shape-rendering', 'text-rendering', 'image-rendering', 'color-interpolation', 'color-interpolation-filters',
        'flood-color', 'flood-opacity', 'lighting-color', 'mix-blend-mode', 'isolation', 'vector-effect',
        'in', 'in2', 'result', 'mode', 'type', 'values', 'operator', 'k1', 'k2', 'k3', 'k4', 'stddeviation',
        'edgemode', 'kernelmatrix', 'kernelunitlength', 'order', 'divisor', 'bias', 'targetx', 'targety',
        'preservealpha', 'surfacescale', 'diffuseconstant', 'specularconstant', 'specularexponent',
        'azimuth', 'elevation', 'z', 'pointsatx', 'pointsaty', 'pointsatz', 'limitingconeangle',
        'scale', 'xchannelselector', 'ychannelselector', 'radius', 'basefrequency', 'numoctaves', 'seed',
        'stitchtiles', 'tablevalues', 'slope', 'intercept', 'amplitude', 'exponent',
        'requiredfeatures', 'requiredextensions', 'systemlanguage', 'media',
    ];

    public static function register(Hooks $hooks): void
    {
        // Ensure WP accepts SVG ext/type for allowed users
        $hooks->filter(SecurityPackage::ID, 'wp_check_filetype_and_ext', [self::class, 'filetypeAndExt'], 10, 5);

        // Sanitize on upload (media form) and sideload (REST /wp/v2/media, media_sideload_image)
        $hooks->filter(SecurityPackage::ID, 'wp_handle_upload_prefilter', [self::class, 'sanitizeUpload'], 10, 1);
        $hooks->filter(SecurityPackage::ID, 'wp_handle_sideload_prefilter', [self::class, 'sanitizeUpload'], 10, 1);

        // XML-RPC uploads (wp_upload_bits) write the original bytes and skip both prefilters: reject instead.
        $hooks->filter(SecurityPackage::ID, 'wp_upload_bits', [self::class, 'rejectUploadBits'], 10, 1);
    }

    /**
     * @param array<string,mixed>|string $args
     * @return array<string,mixed>|string A string makes wp_upload_bits() fail with that error.
     */
    public static function rejectUploadBits(array|string $args): array|string
    {
        if (!is_array($args)) {
            return $args;
        }

        $ext = strtolower((string) pathinfo((string) ($args['name'] ?? ''), PATHINFO_EXTENSION));
        if ($ext === 'svg' || $ext === 'svgz') {
            return __('SVG files cannot be uploaded through this method. Use the media library.', SecurityPackage::TD);
        }

        return $args;
    }

    /**
     * @param array<string,mixed> $data
     * @param array<string,mixed> $mimes
     * @return array<string,mixed>
     */
    public static function filetypeAndExt(array $data, string $file, string $filename, ?array $mimes, string $real_mime): array
    {
        if (!SecurityOptions::currentUserCanSvg()) {
            return $data;
        }

        $ext = strtolower((string) pathinfo($filename, PATHINFO_EXTENSION));
        if ($ext !== 'svg') {
            return $data;
        }

        if (!empty($data['ext']) && !empty($data['type'])) {
            return $data;
        }

        $data['ext']  = $ext;
        $data['type'] = 'image/svg+xml';

        return $data;
    }

    /**
     * While SVG uploads are enabled, every .svg upload is sanitized (not only allow-listed users'); .svgz is rejected because it cannot be inspected.
     *
     * @param array<string,mixed> $file
     * @return array<string,mixed>
     */
    public static function sanitizeUpload(array $file): array
    {
        $name = (string) ($file['name'] ?? '');
        $ext  = strtolower((string) pathinfo($name, PATHINFO_EXTENSION));

        if ($ext === 'svgz') {
            $file['error'] = __('Compressed SVG (.svgz) uploads are not allowed.', SecurityPackage::TD);
            return $file;
        }

        if ($ext !== 'svg') {
            return $file;
        }

        $tmp = (string) ($file['tmp_name'] ?? '');
        $svg = ($tmp !== '' && is_readable($tmp)) ? file_get_contents($tmp) : false;
        $clean = is_string($svg) ? self::sanitize($svg) : null;

        if ($clean === null || file_put_contents($tmp, $clean) === false) {
            $file['error'] = __('This SVG file could not be sanitized and was rejected.', SecurityPackage::TD);
        }

        return $file;
    }

    /**
     * Returns the sanitized SVG markup, or null when the input is not a safe-to-parse SVG document.
     */
    public static function sanitize(string $svg): ?string
    {
        // Entity declarations enable XXE / expansion bombs; real-world icons never need them.
        if ($svg === '' || stripos($svg, '<!ENTITY') !== false) {
            return null;
        }

        $doc = new DOMDocument();
        $prev = libxml_use_internal_errors(true);
        $ok = $doc->loadXML($svg, LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);

        $root = $doc->documentElement;
        // Byte check above misses non-UTF-8 encodings (e.g. UTF-16), so also check the parsed DTD.
        if (!$ok || ($doc->doctype !== null && $doc->doctype->entities->length > 0)
            || !$root instanceof DOMElement || !self::isSvgElement($root, 'svg')) {
            return null;
        }

        self::cleanChildren($root);
        self::cleanAttributes($root);

        $out = $doc->saveXML($root); // root only: drops doctype and processing instructions outside it
        return is_string($out) ? $out : null;
    }

    private static function cleanChildren(DOMNode $node): void
    {
        foreach (iterator_to_array($node->childNodes) as $child) {
            if ($child instanceof DOMElement) {
                if (!self::isSvgElement($child)) {
                    $node->removeChild($child);
                    continue;
                }
                self::cleanAttributes($child);
                self::cleanChildren($child);
                // Check CSS after cleanup: removing nested elements can join text into url(...) or @import.
                if (strtolower($child->localName) === 'style' && self::unsafeCss((string) $child->textContent)) {
                    $node->removeChild($child);
                }
                continue;
            }

            // Keep text and CDATA (style); drop comments, processing instructions, entity references.
            if ($child->nodeType !== XML_TEXT_NODE && $child->nodeType !== XML_CDATA_SECTION_NODE) {
                $node->removeChild($child);
            }
        }
    }

    private static function cleanAttributes(DOMElement $el): void
    {
        foreach (iterator_to_array($el->attributes) as $attr) {
            $name = strtolower((string) $attr->localName);
            $ns = (string) $attr->namespaceURI;
            $value = (string) $attr->value;

            $allowed = in_array($name, self::ATTRIBUTES, true)
                && ($ns === '' || ($ns === self::XLINK_NS && $name === 'href') || ($ns === 'http://www.w3.org/XML/1998/namespace' && $name === 'space'));

            // Only same-document references: blocks javascript:, data:, and external loads.
            if ($allowed && $name === 'href') {
                $allowed = str_starts_with(trim($value), '#');
            }

            if ($allowed && self::unsafeCss($value)) {
                $allowed = false;
            }

            if (!$allowed) {
                $el->removeAttributeNode($attr);
            }
        }
    }

    private static function isSvgElement(DOMElement $el, ?string $only = null): bool
    {
        $ns = (string) $el->namespaceURI;
        if ($ns !== self::SVG_NS && $ns !== '') {
            return false;
        }
        $name = strtolower((string) $el->localName);
        return $only !== null ? $name === $only : in_array($name, self::ELEMENTS, true);
    }

    /** Any url() that is not a #fragment, @import, script schemes, legacy expressions, or CSS escapes that could hide them. */
    private static function unsafeCss(string $value): bool
    {
        // Comments are kept on purpose: stripping them can hide real rules (e.g. "/*" inside a string).
        $v = (string) preg_replace('#\s+#', '', strtolower($value));
        return str_contains($v, '\\')
            || str_contains($v, 'javascript:')
            || str_contains($v, '@import')
            || str_contains($v, 'expression(')
            || str_contains($v, 'image-set(')
            || preg_match('#url\((?![\'"]?\#)#', $v) === 1;
    }
}
