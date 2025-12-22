<?php

use Zavyn\ContentBuilder\Admin\Views;

if (!defined('ABSPATH')) exit;

$id = (int) ($id ?? get_the_ID());

$content__lead    = $id ? get_field('content__lead', $id) : null;
$content_builder = $id ? get_field('content_builder', $id) : null;

if ($content__lead || $content_builder) : ?>
    <article class="l-article">
        <?php if (!empty($content__lead)) : ?>
            <div class="l-article__lead">
                <?= wpautop((string) $content__lead); ?>
            </div>
        <?php endif; ?>

        <?php Views::render('blocks/content-builder.php', [
                'content_builder' => is_array($content_builder) ? $content_builder : [],
                'post_id'         => (int) $id,
        ]); ?>
    </article>
<?php endif; ?>
