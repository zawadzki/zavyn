<?php
declare(strict_types=1);

namespace Zavyn\ContentBuilder\Cpt;

use Zavyn\ContentBuilder\Package;
use Zavyn\Core\Support\Hooks;

final class NewsPostType
{
    public static function register(Hooks $hooks): void
    {
        $hooks->action(Package::ID, 'init', [self::class, 'registerPostType'], 10, 0);
        $hooks->action(Package::ID, 'init', [self::class, 'registerOptionsPage'], 20, 0);

        // If ContentBuilder boots late run immediately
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
            'name'           => _x('News', 'Post type general name', Package::TD),
            'singular_name'  => _x('News item', 'Post type singular name', Package::TD),
            'menu_name'      => _x('News', 'Admin Menu text', Package::TD),
            'name_admin_bar' => _x('News item', 'Add New on Toolbar', Package::TD),
            'add_new'        => __('Add news', Package::TD),
            'add_new_item'   => __('Add news', Package::TD),
            'new_item'       => __('New news', Package::TD),
            'edit_item'      => __('Edit news', Package::TD),
            'view_item'      => __('View news', Package::TD),
            'all_items'      => __('All news', Package::TD),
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
            'page_title'  => __('News Archive', Package::TD),
            'menu_title'  => __('Archive settings', Package::TD),
            'menu_slug'   => 'news-archive',
            'capability'  => 'manage_options',
            'redirect'    => false,
            'post_id'     => 'news_archive',
            'parent_slug' => 'edit.php?post_type=news',
        ]);
    }
}
