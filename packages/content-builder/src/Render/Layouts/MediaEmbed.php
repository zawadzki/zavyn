<?php
declare(strict_types=1);

namespace Zavyn\ContentBuilder\Render\Layouts;

final class MediaEmbed
{
    /**
     * @param array{layout:string,id:string,index:int,v:int,data:array<string,mixed>} $base
     * @param array<string,mixed> $raw
     * @return array{layout:string,id:string,index:int,v:int,data:array<string,mixed>}|null
     */
    public static function normalize(array $base, array $raw): ?array
    {
        $source = isset($raw['media__embed__source']) ? (string) $raw['media__embed__source'] : '';
        $youtubeUrl = isset($raw['media__embed__youtube']) ? (string) $raw['media__embed__youtube'] : '';
        $vimeoUrl   = isset($raw['media__embed__vimeo']) ? (string) $raw['media__embed__vimeo'] : '';

        $provider = null;
        $id = null;
        $embedUrl = null;

        if ($source === 'youtube') {
            $id = self::youtubeIdFromUrl($youtubeUrl);
            if ($id) {
                $provider = 'youtube';
                $embedUrl = 'https://www.youtube-nocookie.com/embed/' . $id;
            }
        } elseif ($source === 'vimeo') {
            $id = self::vimeoIdFromUrl($vimeoUrl);
            if ($id) {
                $provider = 'vimeo';
                $embedUrl = 'https://player.vimeo.com/video/' . $id;
            }
        }

        if (!$embedUrl || !$provider || !$id) {
            return null;
        }

        $base['data'] = [
            'provider'  => $provider,
            'id'        => $id,
            'embed_url' => $embedUrl,
            'loading'   => 'lazy',
        ];

        return $base;
    }

    /**
     * Layout-specific contract validation
     *
     * @param array<string,mixed> $data
     * @param array<string,mixed> $block Full normalized block (envelope)
     * @return list<string>
     */
    public static function validate(array $data, array $block = []): array
    {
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
    }

    private static function youtubeIdFromUrl(string $url): ?string
    {
        $url = trim($url);
        if ($url === '') return null;

        if (preg_match('~youtu\.be/([^?&/]+)~', $url, $m)) return $m[1];
        if (preg_match('~(v=|/embed/)([^?&/]+)~', $url, $m)) return $m[2];

        return null;
    }

    private static function vimeoIdFromUrl(string $url): ?string
    {
        $url = trim($url);
        if ($url === '') return null;

        if (preg_match('~vimeo\.com/(?:video/)?([0-9]+)~', $url, $m)) return $m[1];

        return null;
    }
}
