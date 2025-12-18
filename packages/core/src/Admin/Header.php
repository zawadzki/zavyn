<?php
declare(strict_types=1);

namespace Zavyn\Core\Admin;

use Zavyn\Core\Package;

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

        echo '<div class="z-header" role="region" aria-label="Zavyn bar">';
        echo '  <div class="z-header__inner">';
        echo '    <a href="https://zawdam.dev" target="_blank" rel="nofollow" class="z-header__brand"><i class="z-icon z-icon-zavyn-brand"></i> <h1>' . esc_html__('Zavyn', Package::TD) . '</h1></a>';
        echo '  </div>';
        echo '</div>';
    }
}
