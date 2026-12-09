<?php
declare(strict_types=1);

namespace Zavyn\ContentBuilder\Render\Layouts;

final class FilesAttachments
{
    /**
     * @param array{layout:string,id:string,index:int,v:int,data:array<string,mixed>} $base
     * @param array<string,mixed> $raw
     * @return array{layout:string,id:string,index:int,v:int,data:array<string,mixed>}|null
     */
    public static function normalize(array $base, array $raw): ?array
    {
        $rows = $raw['files__attachments'] ?? null;
        if (!is_array($rows) || $rows === []) {
            return null;
        }

        $items = [];
        foreach ($rows as $row) {
            if (!is_array($row)) continue;

            $file = $row['files__attachments__file'] ?? null;
            if (!is_array($file)) continue;

            $url = isset($file['url']) ? (string) $file['url'] : '';
            $title = isset($file['title']) ? (string) $file['title'] : '';
            if ($url === '' || $title === '') continue;

            $ext = '';
            $pi = pathinfo($url);
            if (!empty($pi['extension'])) {
                $ext = strtolower((string) $pi['extension']);
            }

            $size = null;
            if (!empty($file['ID'])) {
                $attached = get_attached_file((int) $file['ID']);
                if (is_string($attached) && $attached !== '' && file_exists($attached)) {
                    $size = size_format((int) filesize($attached));
                }
            }

            $items[] = [
                'url'   => $url,
                'title' => $title,
                'ext'   => $ext !== '' ? $ext : null,
                'size'  => $size, // e.g. "1.2 MB"
            ];
        }

        if ($items === []) {
            return null;
        }

        $base['data'] = [
            'items' => $items,
        ];

        return $base;
    }

    /**
     * @param array<string,mixed> $data
     * @param array<string,mixed> $block
     * @return list<string>
     */
    public static function validate(array $data, array $block = []): array
    {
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
    }
}
