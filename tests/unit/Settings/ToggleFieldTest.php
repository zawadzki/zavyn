<?php
declare(strict_types=1);

namespace Zavyn\Tests\Settings;

use Zavyn\Core\Admin\Settings\Render\Fields\ToggleField;
use Zavyn\Tests\TestCase;

/** The text after a switch says its state, not "Enabled" whatever the value. */
final class ToggleFieldTest extends TestCase
{
    public function testStateTextFollowsTheValue(): void
    {
        self::assertStringContainsString('<span class="z-toggle-state__on">On</span><span class="z-toggle-state__off" hidden>Off</span>', ToggleField::state(true));
        self::assertStringContainsString('<span class="z-toggle-state__on" hidden>On</span><span class="z-toggle-state__off">Off</span>', ToggleField::state(false));
    }
}
