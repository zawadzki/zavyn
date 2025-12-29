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

        if (!isset($block['data']) || !is_array($block['data'])) {
            $errors[] = 'Missing/invalid "data" (must be array)';
        }

        if ($errors !== []) {
            return $errors;
        }

        /** @var string $layout */
        $layout = $block['layout'];
        /** @var array<string,mixed> $data */
        $data = $block['data'];

        $validators = self::layoutValidators();
        $validator  = $validators[$layout] ?? null;

        if (is_callable($validator)) {
            foreach ($validator($data, $block) as $e) {
                $errors[] = $e;
            }
        }

        return $errors;
    }

    /**
     * Shared validator for ImageItem payloads
     *
     * Shape from ImageItem::normalize():
     * - href: string|null
     * - src: string
     * - w: int>=0
     * - h: int>=0
     * - alt: string
     * - caption: string
     *
     * @param mixed $item
     * @param string $path e.g. "media__gallery.data.items[0]"
     * @param bool $requireHref Whether href must be non-empty string
     * @return list<string>
     */
    private static function validateImageItem(mixed $item, string $path, bool $requireHref): array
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

    /**
     * @return array<string, callable(array<string,mixed>, array<string,mixed>): list<string>>
     */
    private static function layoutValidators(): array
    {
        return [
            // -------------------
            // Content
            // -------------------

            'content__heading' => static function (array $data): array {
                $errors = [];

                if (!isset($data['text']) || !is_string($data['text']) || trim($data['text']) === '') {
                    $errors[] = 'content__heading.data.text must be non-empty string';
                }

                if (!isset($data['tag']) || !is_string($data['tag'])) {
                    $errors[] = 'content__heading.data.tag must be string';
                } else {
                    $allowed = ['h2', 'h3', 'h4', 'h5'];
                    if (!in_array($data['tag'], $allowed, true)) {
                        $errors[] = 'content__heading.data.tag must be one of: ' . implode(', ', $allowed);
                    }
                }

                if (!isset($data['id']) || !is_string($data['id'])) {
                    $errors[] = 'content__heading.data.id must be string';
                }

                return $errors;
            },

            'content__quote' => static function (array $data): array {
                $errors = [];

                if (!isset($data['text']) || !is_string($data['text']) || trim($data['text']) === '') {
                    $errors[] = 'content__quote.data.text must be non-empty string';
                }

                if (array_key_exists('sign', $data) && $data['sign'] !== null && !is_string($data['sign'])) {
                    $errors[] = 'content__quote.data.sign must be string|null';
                }

                return $errors;
            },

            'content__text' => static function (array $data): array {
                $errors = [];

                if (!isset($data['html']) || !is_string($data['html']) || trim($data['html']) === '') {
                    $errors[] = 'content__text.data.html must be non-empty string (HTML)';
                }

                return $errors;
            },

            'content__twocolumn' => static function (array $data): array {
                $errors = [];

                if (!array_key_exists('heading', $data) && !array_key_exists('text', $data)) {
                    $errors[] = 'content__twocolumn.data must contain "heading" and/or "text"';
                    return $errors;
                }

                if (array_key_exists('heading', $data) && $data['heading'] !== null) {
                    if (!is_array($data['heading'])) {
                        $errors[] = 'content__twocolumn.data.heading must be array|null';
                    } else {
                        $h = $data['heading'];

                        if (!isset($h['tag']) || !is_string($h['tag'])) {
                            $errors[] = 'content__twocolumn.data.heading.tag must be string';
                        } else {
                            $allowed = ['h2', 'h3', 'h4'];
                            if (!in_array($h['tag'], $allowed, true)) {
                                $errors[] = 'content__twocolumn.data.heading.tag must be one of: ' . implode(', ', $allowed);
                            }
                        }

                        if (!isset($h['text']) || !is_string($h['text']) || trim($h['text']) === '') {
                            $errors[] = 'content__twocolumn.data.heading.text must be non-empty string';
                        }
                    }
                }

                if (array_key_exists('text', $data) && $data['text'] !== null && !is_string($data['text'])) {
                    $errors[] = 'content__twocolumn.data.text must be string|null';
                }

                return $errors;
            },

            'content__masthead' => static function (array $data): array {
                $errors = [];

                if (!isset($data['items']) || !is_array($data['items']) || $data['items'] === []) {
                    $errors[] = 'content__masthead.data.items must be non-empty array';
                    return $errors;
                }

                foreach ($data['items'] as $i => $item) {
                    if (!is_array($item)) {
                        $errors[] = "content__masthead.data.items[$i] must be array";
                        continue;
                    }

                    if (array_key_exists('title', $item) && $item['title'] !== null && !is_string($item['title'])) {
                        $errors[] = "content__masthead.data.items[$i].title must be string|null";
                    }

                    if (array_key_exists('text', $item) && $item['text'] !== null && !is_string($item['text'])) {
                        $errors[] = "content__masthead.data.items[$i].text must be string|null";
                    }

                    $t1 = $item['title'] ?? null;
                    $t2 = $item['text'] ?? null;
                    if (($t1 === null || (is_string($t1) && trim($t1) === '')) &&
                        ($t2 === null || (is_string($t2) && trim($t2) === ''))) {
                        $errors[] = "content__masthead.data.items[$i] must have title or text";
                    }
                }

                return $errors;
            },

            'content__links' => static function (array $data): array {
                $errors = [];

                if (!isset($data['items']) || !is_array($data['items']) || $data['items'] === []) {
                    $errors[] = 'content__links.data.items must be non-empty array';
                    return $errors;
                }

                foreach ($data['items'] as $i => $item) {
                    if (!is_array($item)) {
                        $errors[] = "content__links.data.items[$i] must be array";
                        continue;
                    }

                    if (empty($item['url']) || !is_string($item['url'])) {
                        $errors[] = "content__links.data.items[$i].url must be non-empty string";
                    }
                    if (empty($item['title']) || !is_string($item['title'])) {
                        $errors[] = "content__links.data.items[$i].title must be non-empty string";
                    }
                    if (!isset($item['target']) || !is_string($item['target']) || trim($item['target']) === '') {
                        $errors[] = "content__links.data.items[$i].target must be non-empty string";
                    }
                    if (!isset($item['rel']) || !is_string($item['rel']) || trim($item['rel']) === '') {
                        $errors[] = "content__links.data.items[$i].rel must be non-empty string";
                    }
                }

                return $errors;
            },

            // -------------------
            // Files
            // -------------------

            'files__attachments' => static function (array $data): array {
                $errors = [];

                if (!isset($data['items']) || !is_array($data['items']) || $data['items'] === []) {
                    $errors[] = 'files__attachments.data.items must be non-empty array';
                    return $errors;
                }

                foreach ($data['items'] as $i => $item) {
                    if (!is_array($item)) {
                        $errors[] = "files__attachments.data.items[$i] must be array";
                        continue;
                    }

                    if (empty($item['url']) || !is_string($item['url'])) {
                        $errors[] = "files__attachments.data.items[$i].url must be non-empty string";
                    }
                    if (empty($item['title']) || !is_string($item['title'])) {
                        $errors[] = "files__attachments.data.items[$i].title must be non-empty string";
                    }

                    if (array_key_exists('ext', $item) && $item['ext'] !== null && !is_string($item['ext'])) {
                        $errors[] = "files__attachments.data.items[$i].ext must be string|null";
                    }

                    if (array_key_exists('size', $item) && $item['size'] !== null && !is_string($item['size'])) {
                        $errors[] = "files__attachments.data.items[$i].size must be string|null";
                    }
                }

                return $errors;
            },

            // -------------------
            // Media
            // -------------------

            'media__embed' => static function (array $data): array {
                $errors = [];

                if (!isset($data['provider']) || !is_string($data['provider'])) {
                    $errors[] = 'media__embed.data.provider must be string';
                } else {
                    $allowed = ['youtube', 'vimeo'];
                    if (!in_array($data['provider'], $allowed, true)) {
                        $errors[] = 'media__embed.data.provider must be one of: ' . implode(', ', $allowed);
                    }
                }

                if (!isset($data['id']) || !is_string($data['id']) || trim($data['id']) === '') {
                    $errors[] = 'media__embed.data.id must be non-empty string';
                }

                if (!isset($data['embed_url']) || !is_string($data['embed_url']) || trim($data['embed_url']) === '') {
                    $errors[] = 'media__embed.data.embed_url must be non-empty string';
                }

                if (array_key_exists('loading', $data) && !is_string($data['loading'])) {
                    $errors[] = 'media__embed.data.loading must be string';
                }

                return $errors;
            },

            'media__slider' => static function (array $data): array {
                $errors = [];

                if (!isset($data['items']) || !is_array($data['items']) || $data['items'] === []) {
                    $errors[] = 'media__slider.data.items must be non-empty array';
                    return $errors;
                }

                foreach ($data['items'] as $i => $item) {
                    if (!is_array($item)) {
                        $errors[] = "media__slider.data.items[$i] must be array";
                        continue;
                    }
                    if (empty($item['src']) || !is_string($item['src'])) {
                        $errors[] = "media__slider.data.items[$i].src must be non-empty string";
                    }
                    if (!array_key_exists('alt', $item) || (!is_string($item['alt']) && $item['alt'] !== null)) {
                        $errors[] = "media__slider.data.items[$i].alt must be string|null";
                    }
                    if (!array_key_exists('caption', $item) || !is_string($item['caption'])) {
                        $errors[] = "media__slider.data.items[$i].caption must be string";
                    }
                }

                foreach (['arrows', 'bullets', 'loop', 'peek'] as $k) {
                    if (array_key_exists($k, $data) && !is_bool($data[$k])) {
                        $errors[] = "media__slider.data.$k must be bool";
                    }
                }

                if (array_key_exists('speed', $data) && !is_int($data['speed'])) {
                    $errors[] = 'media__slider.data.speed must be int';
                }

                return $errors;
            },

            'media__gallery' => static function (array $data): array {
                $errors = [];

                if (!isset($data['items']) || !is_array($data['items']) || $data['items'] === []) {
                    $errors[] = 'media__gallery.data.items must be non-empty array';
                    return $errors;
                }

                foreach ($data['items'] as $i => $item) {
                    foreach (self::validateImageItem($item, "media__gallery.data.items[$i]", requireHref: true) as $e) {
                        $errors[] = $e;
                    }
                }

                return $errors;
            },

            'media__photos' => static function (array $data): array {
                $errors = [];

                if (!isset($data['items']) || !is_array($data['items']) || $data['items'] === []) {
                    $errors[] = 'media__photos.data.items must be non-empty array';
                    return $errors;
                }

                foreach ($data['items'] as $i => $item) {
                    foreach (self::validateImageItem($item, "media__photos.data.items[$i]", requireHref: true) as $e) {
                        $errors[] = $e;
                    }
                }

                if (array_key_exists('multi', $data) && !is_bool($data['multi'])) {
                    $errors[] = 'media__photos.data.multi must be bool';
                }

                return $errors;
            },

            'media__logos' => static function (array $data): array {
                $errors = [];

                if (!isset($data['items']) || !is_array($data['items']) || $data['items'] === []) {
                    $errors[] = 'media__logos.data.items must be non-empty array';
                    return $errors;
                }

                foreach ($data['items'] as $i => $item) {
                    if (!is_array($item)) {
                        $errors[] = "media__logos.data.items[$i] must be array";
                        continue;
                    }

                    if (empty($item['src']) || !is_string($item['src'])) {
                        $errors[] = "media__logos.data.items[$i].src must be non-empty string";
                    }

                    if (!array_key_exists('alt', $item) || (!is_string($item['alt']) && $item['alt'] !== null)) {
                        $errors[] = "media__logos.data.items[$i].alt must be string|null";
                    }

                    if (!array_key_exists('caption', $item) || !is_string($item['caption'])) {
                        $errors[] = "media__logos.data.items[$i].caption must be string";
                    }
                }

                return $errors;
            },

            // -------------------
            // UI
            // -------------------

            'ui__accordion' => static function (array $data): array {
                $errors = [];

                if (!isset($data['items']) || !is_array($data['items']) || $data['items'] === []) {
                    $errors[] = 'ui__accordion.data.items must be non-empty array';
                    return $errors;
                }

                foreach ($data['items'] as $i => $item) {
                    if (!is_array($item)) {
                        $errors[] = "ui__accordion.data.items[$i] must be array";
                        continue;
                    }
                    if (empty($item['title']) || !is_string($item['title'])) {
                        $errors[] = "ui__accordion.data.items[$i].title must be non-empty string";
                    }
                    if (!array_key_exists('content', $item) || !is_string($item['content'])) {
                        $errors[] = "ui__accordion.data.items[$i].content must be string";
                    }
                    foreach (['id', 'panel_id'] as $k) {
                        if (empty($item[$k]) || !is_string($item[$k])) {
                            $errors[] = "ui__accordion.data.items[$i].$k must be non-empty string";
                        }
                    }
                }

                return $errors;
            },
        ];
    }
}
