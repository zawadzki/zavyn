<?php
declare(strict_types=1);

namespace Zavyn\ContentBuilder\Render\Layouts;

final class MediaEmbed
{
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
