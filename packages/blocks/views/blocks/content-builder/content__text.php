<?php
if (! defined('ABSPATH')) {
    exit;
}

/** @var array $block */
$content = $block['content__text'] ?? '';

if ($content) { ?>
    <div class="l-article__block">
        <?= wp_kses_post($content); ?>
    </div>
<?php } ?>