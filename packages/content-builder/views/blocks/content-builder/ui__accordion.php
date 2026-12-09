<?php
if (!defined('ABSPATH')) exit;

/** @var array $block */
$data = $block['data'] ?? [];
$items = $data['items'] ?? [];
if (!is_array($items) || $items === []) return;
?>
<div class="l-accordion">
    <?php foreach ($items as $it):
        if (!is_array($it)) continue;
        $title = (string)($it['title'] ?? '');
        $content = (string)($it['content'] ?? '');
        $id = (string)($it['id'] ?? '');
        $panelId = (string)($it['panel_id'] ?? '');
        if ($title === '' || $id === '') continue;
        ?>
        <div class="l-accordion__control">
            <input class="visually-hidden" id="<?= esc_attr($id); ?>" type="checkbox">
            <h3>
                <label for="<?= esc_attr($id); ?>">
                    <span><?= esc_html($title); ?></span>
                    <i class="icon icon-chevron-down"></i>
                </label>
            </h3>
        </div>

        <div class="l-accordion__panel" id="<?= esc_attr($panelId); ?>">
            <?= wp_kses_post($content); ?>
        </div>
    <?php endforeach; ?>
</div>
<?php // Panels start closed only where JavaScript runs and content-builder.js is loaded to open them; otherwise every answer stays visible.
if (apply_filters('zavyn/content_builder/front_assets', true)) : ?>
<script>document.currentScript.previousElementSibling.querySelectorAll('.l-accordion__panel').forEach((p) => { p.style.display = 'none'; });</script>
<?php endif; ?>
