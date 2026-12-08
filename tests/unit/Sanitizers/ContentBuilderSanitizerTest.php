<?php
declare(strict_types=1);

namespace Zavyn\Tests\Sanitizers;

use Zavyn\ContentBuilder\Admin\Settings\ContentBuilderSanitizer;
use Zavyn\ContentBuilder\Package;
use Zavyn\Tests\TestCase;

/** Layout names come from the real acf-json group shipped with Content Builder. */
final class ContentBuilderSanitizerTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $GLOBALS['wp_test']['post_types'] = ['post' => 'post', 'page' => 'page', 'attachment' => 'attachment'];
    }

    public function testOnlyAvailablePostTypesAreEnabled(): void
    {
        $out = ContentBuilderSanitizer::sanitize(['cb_enabled_post_types' => ['page', 'POST', 'nope', 'attachment', 3]]);

        self::assertSame(['page', 'post'], $out['cb_enabled_post_types']);
    }

    public function testASinglePostTypeStringIsAccepted(): void
    {
        self::assertSame(['page'], ContentBuilderSanitizer::sanitize(['cb_enabled_post_types' => 'page'])['cb_enabled_post_types']);
        self::assertSame([], ContentBuilderSanitizer::sanitize(['cb_enabled_post_types' => ''])['cb_enabled_post_types']);
    }

    public function testLayoutsAreLimitedToKnownLayoutsWithoutDuplicates(): void
    {
        $out = ContentBuilderSanitizer::sanitize([
            'cb_enabled_post_types' => ['page'],
            'cb_layouts_by_post_type' => ['page' => ['content__text', 'content__text', 'evil__layout', '', 7, 'content__heading']],
        ]);

        self::assertSame(['content__text', 'content__heading'], $out['cb_layouts_by_post_type']['page']);
    }

    public function testHiddenEmptyLayoutFieldMeansNoLayouts(): void
    {
        $out = ContentBuilderSanitizer::sanitize(['cb_enabled_post_types' => ['page'], 'cb_layouts_by_post_type' => ['page' => '']]);

        self::assertSame([], $out['cb_layouts_by_post_type']['page']);
    }

    public function testFieldTogglesAreAllowListedZeroOrOne(): void
    {
        $out = ContentBuilderSanitizer::sanitize([
            'cb_enabled_post_types' => ['page', 'post'],
            'cb_fields_by_post_type' => ['page' => ['content__lead' => 'on', 'injected' => 1]],
        ]);

        self::assertSame(['content__lead' => 1], $out['cb_fields_by_post_type']['page']);
        self::assertSame(['content__lead' => 0], $out['cb_fields_by_post_type']['post']);
    }

    public function testSettingsOfOtherPostTypesAndUnknownKeysAreKept(): void
    {
        $this->option(Package::OPTION, [
            'cb_layouts_by_post_type' => ['product' => ['content__text']],
            'cb_fields_by_post_type' => ['product' => ['content__lead' => 1]],
            'custom' => 'kept',
        ]);

        $out = ContentBuilderSanitizer::sanitize(['cb_enabled_post_types' => ['page']]);

        self::assertSame(['content__text'], $out['cb_layouts_by_post_type']['product']);
        self::assertSame(['content__lead' => 1], $out['cb_fields_by_post_type']['product']);
        self::assertSame([], $out['cb_layouts_by_post_type']['page']);
        self::assertSame('kept', $out['custom']);
    }

    public function testNonArrayInputEnablesNothing(): void
    {
        $out = ContentBuilderSanitizer::sanitize(false);

        self::assertSame([], $out['cb_enabled_post_types']);
        self::assertSame([], $out['cb_layouts_by_post_type']);
    }
}
