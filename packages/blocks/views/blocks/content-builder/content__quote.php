<?php
if (! defined('ABSPATH')) {
    exit;
}

/** @var array $block */
$content = $block['content__quote__text'] ?? '';
$sign = $block['content__quote__sign'] ?? '';

if ($content) { ?>
    <blockquote>
        <p><?= esc_html($content); ?></p>
        <?php if ($sign) { ?>
            <cite><?= esc_html($sign); ?></cite>
        <?php } ?>
    </blockquote>
<?php } ?>
