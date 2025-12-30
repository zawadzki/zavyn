<?php
if (!defined('ABSPATH')) exit;

/** @var array $block */
$data = $block['data'] ?? [];
$items = $data['items'] ?? [];
if (!is_array($items) || $items === []) return;
?>
<div class="l-accordion" data-ui="accordion" data-ui-accordion>
    <?php foreach ($items as $it):
        if (!is_array($it)) continue;
        $title = (string)($it['title'] ?? '');
        $content = (string)($it['content'] ?? '');
        if ($title === '') continue;
        ?>
        <div class="l-accordion__item" data-acc-item>
            <h3 class="l-accordion__control">
                <button type="button" data-acc-trigger>
                    <span><?= esc_html($title); ?></span>
                    <i class="icon icon-chevron-down"></i>
                </button>
            </h3>
            <div class="l-accordion__panel" data-acc-panel hidden>
                <?= wp_kses_post($content); ?>
            </div>
        </div>
    <?php endforeach; ?>
</div>
