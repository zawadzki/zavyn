<?php

use Zavyn\ContentBuilder\Admin\Views;
use Zavyn\ContentBuilder\Render\Source;

if (!defined('ABSPATH')) exit;

$id = (int) ($id ?? get_the_ID());

$content__lead   = Source::leadForPost($id);
$content_builder = Source::rowsForPost($id);

if ($content__lead !== '' || $content_builder !== []) : ?>
    <article class="l-article">
        <?php if (!empty($content__lead)) : ?>
            <div class="l-article__lead">
                <?= wpautop((string) $content__lead); ?>
            </div>
        <?php endif; ?>

        <?php Views::render('blocks/content-builder.php', [
            'content_builder' => $content_builder,
            'post_id'         => $id,
        ]); ?>
    </article>
<?php endif; ?>
