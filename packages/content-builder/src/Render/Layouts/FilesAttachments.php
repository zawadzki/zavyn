<?php
declare(strict_types=1);

namespace Zavyn\ContentBuilder\Render\Layouts;

final class FilesAttachments
{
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
}
