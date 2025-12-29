<?php
if (! defined('ABSPATH')) {
    exit;
}

/** @var array $block */

$data  = (array) ($block['data'] ?? []);
$items = $data['items'] ?? [];
$items = is_array($items) ? $items : [];

if ($items === []) {
    return;
}
?>

<div class="l-article__block">
    <?php foreach ($items as $item) : ?>
        <?php
        $item  = is_array($item) ? $item : [];
        $title = isset($item['title']) ? (string) $item['title'] : '';
        $text  = isset($item['text']) ? (string) $item['text'] : '';
        ?>
        <div class="l-article__masthead">
            <?php if ($title !== '') : ?>
                <div class="l-article__masthead__col">
                    <h4><?= esc_html($title); ?></h4>
                </div>
            <?php endif; ?>

            <?php if ($text !== '') : ?>
                <div class="l-article__masthead__col">
                    <?= wp_kses_post($text); ?>
                </div>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
</div>
