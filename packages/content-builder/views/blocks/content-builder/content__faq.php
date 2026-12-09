<?php
if (!defined('ABSPATH')) exit;

use Zavyn\ContentBuilder\Render\Layouts\ContentFaq;

/** @var array $block */
$items = $block['data']['items'] ?? [];
if (!is_array($items) || $items === []) return;
?>
<div class="l-accordion l-faq">
    <?php foreach ($items as $it):
        $id = (string) $it['id'];
        ?>
        <div class="l-accordion__control">
            <input class="visually-hidden" id="<?= esc_attr($id); ?>" type="checkbox">
            <h3>
                <label for="<?= esc_attr($id); ?>">
                    <span><?= esc_html((string) $it['question']); ?></span>
                    <i class="icon icon-chevron-down"></i>
                </label>
            </h3>
        </div>

        <div class="l-accordion__panel" id="<?= esc_attr($id . '_panel'); ?>">
            <?= wp_kses_post((string) $it['answer']); ?>
        </div>
    <?php endforeach; ?>
</div>
<?php // Panels start closed only where JavaScript runs and content-builder.js is loaded to open them; otherwise every answer stays visible.
if (apply_filters('zavyn/content_builder/front_assets', true)) : ?>
<script>document.currentScript.previousElementSibling.querySelectorAll('.l-accordion__panel').forEach((p) => { p.style.display = 'none'; });</script>
<?php endif; ?>
<script type="application/ld+json"><?= ContentFaq::jsonLd($items); // phpcs:ignore WordPress.Security.EscapeOutput -- JSON with < and > hex-escaped ?></script>
