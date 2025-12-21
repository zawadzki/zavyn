<?php
if (!defined('ABSPATH')) {
    exit;
}

/** @var array $block */
$source       = $block['media__embed__source'] ?? '';
$youtube_url  = $block['media__embed__youtube'] ?? '';
$vimeo_url    = $block['media__embed__vimeo'] ?? '';

$embedUrl = null;

// Extract YouTube ID from URL
$youtubeIdFromUrl = static function (string $url): ?string {
    if ($url === '') {
        return null;
    }

    // youtu.be/ID
    if (preg_match('~youtu\.be/([^?&/]+)~', $url, $m)) {
        return $m[1];
    }

    // youtube.com/watch?v=ID or /embed/ID
    if (preg_match('~(v=|/embed/)([^?&/]+)~', $url, $m)) {
        return $m[2];
    }

    return null;
};

// Extract Vimeo ID from URL
$vimeoIdFromUrl = static function (string $url): ?string {
    if ($url === '') {
        return null;
    }

    if (preg_match('~vimeo\.com/(?:video/)?([0-9]+)~', $url, $m)) {
        return $m[1];
    }

    return null;
};

if ($source === 'youtube') {
    $id = $youtubeIdFromUrl($youtube_url);
    if ($id) {
        $embedUrl = 'https://www.youtube-nocookie.com/embed/' . $id;
    }
}

if ($source === 'vimeo') {
    $id = $vimeoIdFromUrl($vimeo_url);
    if ($id) {
        $embedUrl = 'https://player.vimeo.com/video/' . $id;
    }
}

if (!$embedUrl) {
    return;
}
?>

<div class="l-article__media">
    <figure>
        <iframe
            src="<?= esc_url($embedUrl); ?>"
            frameborder="0"
            allow="accelerometer; autoplay; encrypted-media; gyroscope; picture-in-picture"
            referrerpolicy="strict-origin-when-cross-origin"
            allowfullscreen
            loading="lazy">
        </iframe>
    </figure>
</div>
