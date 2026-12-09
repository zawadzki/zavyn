<?php
declare(strict_types=1);

namespace Zavyn\Tests\Admin;

use Zavyn\AdminTheme\Package as AdminTheme;
use Zavyn\AdminTheme\Setup;
use Zavyn\Tests\TestCase;

/** Admin footer: no vendor name by default, the site's own text when set. */
final class AdminFooterTest extends TestCase
{
    public function testEmptyFooterKeepsTheWordPressText(): void
    {
        $this->option(AdminTheme::OPTION, ['default_admin_footer' => '']);
        self::assertSame('Thank you for creating with WordPress.', Setup::leftAdminFooter('Thank you for creating with WordPress.'));

        $this->option(AdminTheme::OPTION, false); // never saved
        self::assertSame('WP', Setup::leftAdminFooter('WP'));
    }

    public function testCustomFooterReplacesIt(): void
    {
        $this->option(AdminTheme::OPTION, ['default_admin_footer' => ' Site cared for by Demo Agency ']);
        self::assertSame('Site cared for by Demo Agency', Setup::leftAdminFooter('WP'));
    }
}
