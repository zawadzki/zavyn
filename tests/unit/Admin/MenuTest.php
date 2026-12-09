<?php
declare(strict_types=1);

namespace Zavyn\Tests\Admin;

use Zavyn\AdminTheme\Admin\Settings\AdminThemeSanitizer;
use Zavyn\Core\Admin\Menu;
use Zavyn\Tests\TestCase;

/** Simplified admin menu by role: the role filter and the stored role list. */
final class MenuTest extends TestCase
{
    public function testARoleInTheListHidesTheMenus(): void
    {
        self::assertTrue(Menu::hidesFor(['editor'], ['shop_manager', 'editor']));
        self::assertTrue(Menu::hidesFor(['subscriber', 'editor'], ['editor']), 'any of the user\'s roles');
        self::assertFalse(Menu::hidesFor(['administrator'], ['editor']));
        self::assertFalse(Menu::hidesFor(['editor'], []), 'no roles listed: nobody');
    }

    public function testAListedRoleSimplifiesWhileLoggedIn(): void
    {
        $GLOBALS['wp_test']['user_roles'] = ['editor'];
        self::assertFalse(Menu::simplified(), 'no roles listed');

        $this->filter('zavyn/menu/simplified_roles', static fn(): array => ['editor']);
        self::assertTrue(Menu::simplified());

        unset($GLOBALS['wp_test']['user_roles']);
        self::assertFalse(Menu::simplified(), 'logged out');
    }

    public function testTheStoredRoleListIsSanitized(): void
    {
        self::assertSame('editor,shop_manager', AdminThemeSanitizer::sanitizeRoles(' Editor , shop_manager,,editor, " '));
        self::assertSame('', AdminThemeSanitizer::sanitizeRoles(''));
        self::assertCount(20, explode(',', AdminThemeSanitizer::sanitizeRoles(implode(',', array_map(static fn(int $i): string => "role$i", range(1, 30))))));
    }
}
