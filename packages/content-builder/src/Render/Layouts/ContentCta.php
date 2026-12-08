<?php
declare(strict_types=1);

namespace Zavyn\ContentBuilder\Render\Layouts;

/** Call to action (layout library, Pro): a heading, a short text and one button. */
final class ContentCta
{
    public static function normalize(array $base, array $raw): ?array
    {
        $heading = trim((string) ($raw['content__cta__heading'] ?? ''));
        $link = self::link($raw['content__cta__link'] ?? null);
        if ($heading === '' || $link === null) {
            return null;
        }

        $base['data'] = [
            'heading' => $heading,
            'text'    => trim((string) ($raw['content__cta__text'] ?? '')),
            'link'    => $link,
        ];
        return $base;
    }

    /**
     * An ACF link field (return format array) as url, title and target, or null when it has no URL or title.
     *
     * @return array{url:string, title:string, target:string}|null
     */
    public static function link(mixed $link): ?array
    {
        if (!is_array($link)) {
            return null;
        }
        $url = trim((string) ($link['url'] ?? ''));
        $title = trim((string) ($link['title'] ?? ''));
        if ($url === '' || $title === '') {
            return null;
        }
        return ['url' => $url, 'title' => $title, 'target' => ($link['target'] ?? '') === '_blank' ? '_blank' : '_self'];
    }
}
