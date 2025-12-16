<?php
declare(strict_types=1);

namespace Zavyn\Blocks\Cpt;

final class NewsPostType
{
    public static function register(): void
    {
        add_action('init', [self::class, 'registerPostType']);
        add_action('init', [self::class, 'registerOptionsPage']);

        // If Blocks boots late run immediately
        if (did_action('init') > 0) {
            self::registerPostType();
            self::registerOptionsPage();
        }
    }

    public static function registerPostType(): void
    {
        // prevent double registration if called twice
        if (post_type_exists('news')) {
            return;
        }

        $labels = [
            'name'           => _x('News', 'Post type general name', 'zavyn-blocks'),
            'singular_name'  => _x('News item', 'Post type singular name', 'zavyn-blocks'),
            'menu_name'      => _x('News', 'Admin Menu text', 'zavyn-blocks'),
            'name_admin_bar' => _x('News item', 'Add New on Toolbar', 'zavyn-blocks'),
            'add_new'        => __('Add news', 'zavyn-blocks'),
            'add_new_item'   => __('Add news', 'zavyn-blocks'),
            'new_item'       => __('New news', 'zavyn-blocks'),
            'edit_item'      => __('Edit news', 'zavyn-blocks'),
            'view_item'      => __('View news', 'zavyn-blocks'),
            'all_items'      => __('All news', 'zavyn-blocks'),
        ];

        $args = [
            'labels'             => $labels,
            'public'             => true,
            'publicly_queryable' => true,
            'show_ui'            => true,
            'show_in_menu'       => true,
            'show_in_rest'       => true,

            'query_var'          => true,
            'rewrite'            => [
                'slug'       => 'news',
                'with_front' => false,
            ],

            'capability_type'    => 'post',
            'map_meta_cap'       => true,

            'has_archive'        => true,
            'hierarchical'       => false,

            'menu_position'      => 5,
            'menu_icon'          => 'dashicons-megaphone',

            'supports'           => [
                'title',
                'editor',
                'excerpt',
                'author',
                'thumbnail',
                'revisions',
            ],
        ];

        register_post_type('news', $args);
    }

    public static function registerOptionsPage(): void
    {
        if (!function_exists('acf_add_options_page')) {
            return;
        }

        acf_add_options_page([
            'page_title'  => __('News Archive', 'zavyn-blocks'),
            'menu_title'  => __('Archive settings', 'zavyn-blocks'),
            'menu_slug'   => 'news-archive',
            'capability'  => 'manage_options',
            'redirect'    => false,
            'post_id'     => 'news_archive',
            'parent_slug' => 'edit.php?post_type=news',
        ]);
    }
}
