<?php
namespace Zavyn\Security\Wp;

final class Gutenberg {
    // Prevent Gutenberg assets from loading
    public static function register(): void {
        add_filter('use_widgets_block_editor', '__return_false', 10);
        add_filter('use_block_editor_for_post', '__return_false', 10);

        add_action('wp_enqueue_scripts', function () {
            wp_dequeue_style('wp-block-library');
            wp_dequeue_style('wp-block-library-theme');
        }, 100);
    }
}
