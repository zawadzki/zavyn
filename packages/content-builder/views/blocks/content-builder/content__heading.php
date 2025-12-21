<?php
if (! defined('ABSPATH')) {
    exit;
}

/** @var array $block */
$headline = $block['content__heading'] ?? '';
$size = $block['content__heading__size'] ?? 'h2';

$allowed = ['h2', 'h3', 'h4', 'h5'];
$tag     = in_array($size, $allowed, true) ? $size : 'h2';

if ($headline) { ?>
    <<?= esc_html($tag); ?> id="<?= esc_attr(sanitize_title($headline)); ?>">
        <?= esc_html($headline); ?>
    </<?= esc_html($tag); ?>>
<?php } ?>
