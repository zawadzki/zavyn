<?php
if (!defined('ABSPATH')) exit;

/** @var array $block */
$plans = $block['data']['plans'] ?? [];
if (!is_array($plans) || $plans === []) return;
?>
<div class="l-pricing">
    <?php foreach ($plans as $plan):
        $link = $plan['link'] ?? null;
        ?>
        <div class="l-pricing__plan<?= !empty($plan['featured']) ? ' is-featured' : ''; ?>">
            <h3 class="l-pricing__name"><?= esc_html((string) $plan['name']); ?></h3>
            <p class="l-pricing__price">
                <strong><?= esc_html((string) $plan['price']); ?></strong>
                <?php if ((string) $plan['period'] !== ''): ?>
                    <span class="l-pricing__period"><?= esc_html((string) $plan['period']); ?></span>
                <?php endif; ?>
            </p>
            <?php if (!empty($plan['features'])): ?>
                <ul class="l-pricing__features">
                    <?php foreach ((array) $plan['features'] as $feature): ?>
                        <li><?= esc_html((string) $feature); ?></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
            <?php if (is_array($link)): ?>
                <a class="l-pricing__button button" href="<?= esc_url($link['url']); ?>" target="<?= esc_attr($link['target']); ?>"<?= $link['target'] === '_blank' ? ' rel="noopener"' : ''; ?>><?= esc_html($link['title']); ?></a>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
</div>
