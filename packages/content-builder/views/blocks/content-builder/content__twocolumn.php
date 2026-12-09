<?php
if (! defined('ABSPATH')) {
    exit;
}

/** @var array $block */

$data    = (array) ($block['data'] ?? []);
$heading = isset($data['heading']) && is_array($data['heading']) ? $data['heading'] : null;
$text    = (string) ($data['text'] ?? '');
?>

<div class="l-article__cols">
    <?php if ($heading) : ?>
    <div class="l-article__block__col">
        <<?= esc_html((string) ($heading['tag'] ?? 'h2')); ?>>
        <?= esc_html((string) ($heading['text'] ?? '')); ?>
    </<?= esc_html((string) ($heading['tag'] ?? 'h2')); ?>>
</div>
<?php endif; ?>

<?php if ($text !== '') : ?>
    <div class="l-article__block__col">
        <div class="l-article__block">
            <?= wp_kses_post($text); ?>
        </div>
    </div>
<?php endif; ?>
</div>
