<?php
declare(strict_types=1);

namespace Zavyn\Core\Admin;

final class Header
{
    public static function register(): void
    {
        add_action('in_admin_header', [self::class, 'render'], 5);
    }

    public static function render(): void
    {
        if (!Screen::isZavynSettingsPage()) {
            return;
        }

        self::bar(Branding::name());
    }

    /** The bar above Zavyn screens. White-labelled: the title only, no Zavyn logo or link. */
    public static function bar(string $title): void
    {
        echo '<div class="z-header" role="region" aria-label="' . esc_attr($title) . '">';
        echo '  <div class="z-header__inner">';
        if (Branding::whiteLabel()) {
            echo '    <span class="z-header__brand"><h1>' . esc_html($title) . '</h1></span>';
        } else {
            echo '    <a href="https://zawdam.dev" target="_blank" rel="nofollow" class="z-header__brand"><i class="z-icon z-icon-zavyn-brand"></i> <h1>' . esc_html($title) . '</h1></a>';
        }
        echo '  </div>';
        echo '</div>';
    }
}
