<?php
declare(strict_types=1);

namespace Zavyn\ContentBuilder\Render;

final class Contract
{
    /**
     * Normalized Content Builder block envelope
     *
     * @phpstan-type NormalizedBlock array{
     *   layout: non-empty-string,
     *   id: non-empty-string,
     *   index: int,
     *   v: int,
     *   data: array<string,mixed>
     * }
     */

    /**
     * Debug-only assertion, throws when invalid
     *
     * @param array<string,mixed> $block
     */
    public static function assertBlock(array $block): void
    {
        $errors = self::validateBlock($block);

        if ($errors !== []) {
            $layout = isset($block['layout']) ? (string) $block['layout'] : 'unknown';
            $id     = isset($block['id']) ? (string) $block['id'] : 'unknown';

            throw new \InvalidArgumentException(
                'Invalid normalized Content Builder block [' . $layout . '/' . $id . ']: ' . implode('; ', $errors)
            );
        }
    }

    /**
     * Validate normalized block envelope and, if known, its layout-specific data shape
     *
     * @param array<string,mixed> $block
     * @return list<string>
     */
    public static function validateBlock(array $block): array
    {
        $errors = [];

        if (!isset($block['layout']) || !is_string($block['layout']) || trim($block['layout']) === '') {
            $errors[] = 'Missing/invalid "layout" (must be non-empty string)';
        }

        if (!isset($block['id']) || !is_string($block['id']) || trim($block['id']) === '') {
            $errors[] = 'Missing/invalid "id" (must be non-empty string)';
        }

        if (!array_key_exists('index', $block) || !is_int($block['index'])) {
            $errors[] = 'Missing/invalid "index" (must be int)';
        }

        if (!array_key_exists('v', $block) || !is_int($block['v']) || $block['v'] < 1) {
            $errors[] = 'Missing/invalid "v" (must be int >= 1)';
        }

        if (!isset($block['data']) || !is_array($block['data'])) {
            $errors[] = 'Missing/invalid "data" (must be array)';
        }

        if ($errors !== []) {
            return $errors;
        }

        /** @var string $layout */
        $layout = (string) $block['layout'];
        /** @var array<string,mixed> $data */
        $data = $block['data'];

        // Layout-specific validation (self-contained on layout class)
        $entry = LayoutRegistry::get($layout);
        $cls   = $entry['normalizer'] ?? null;

        if (is_string($cls) && $cls !== '' && class_exists($cls) && method_exists($cls, 'validate')) {
            /** @var mixed $out */
            $out = $cls::validate($data, $block);

            if (is_array($out)) {
                foreach ($out as $e) {
                    if (is_string($e) && $e !== '') {
                        $errors[] = $e;
                    }
                }
            }
        }

        return $errors;
    }

    /**
     * Shared validator for ImageItem payloads
     *
     * @param mixed $item
     * @param string $path e.g. "media__gallery.data.items[0]"
     * @param bool $requireHref Whether href must be non-empty string
     * @return list<string>
     */
    public static function validateImageItem(mixed $item, string $path, bool $requireHref): array
    {
        $errors = [];

        if (!is_array($item)) {
            return ["$path must be array"];
        }

        // src
        if (empty($item['src']) || !is_string($item['src'])) {
            $errors[] = "$path.src must be non-empty string";
        }

        // href
        if ($requireHref) {
            if (empty($item['href']) || !is_string($item['href'])) {
                $errors[] = "$path.href must be non-empty string";
            }
        } else {
            if (array_key_exists('href', $item) && $item['href'] !== null && !is_string($item['href'])) {
                $errors[] = "$path.href must be string|null";
            }
        }

        // dims
        if (!array_key_exists('w', $item) || !is_int($item['w']) || $item['w'] < 0) {
            $errors[] = "$path.w must be int >= 0";
        }
        if (!array_key_exists('h', $item) || !is_int($item['h']) || $item['h'] < 0) {
            $errors[] = "$path.h must be int >= 0";
        }

        // strings
        foreach (['alt', 'caption'] as $k) {
            if (!array_key_exists($k, $item) || !is_string($item[$k])) {
                $errors[] = "$path.$k must be string";
            }
        }

        return $errors;
    }
}
