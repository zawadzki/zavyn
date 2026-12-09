<?php
declare(strict_types=1);

namespace Zavyn\Tests\ContentBuilder;

use Zavyn\ContentBuilder\Acf\FieldGroups;
use Zavyn\ContentBuilder\Admin\Views;
use Zavyn\ContentBuilder\I18n\AcfTranslations;
use Zavyn\ContentBuilder\Render\Normalizer;
use Zavyn\Tests\TestCase;

/** The layout library: FAQ, pricing table and call to action, rendered with the shipped views. */
final class LayoutLibraryTest extends TestCase
{
    private const VIEWS = __DIR__ . '/../../../packages/content-builder/views/blocks/content-builder/';
    private const JSON = __DIR__ . '/../../../packages/content-builder/acf-json/group_5ee6ab4ba9c70.json';

    /** Normalizes one saved row and renders its view, as views/blocks/content-builder.php does. */
    private function render(array $raw): string
    {
        $block = Normalizer::normalizeBlock($raw, 0);
        if ($block === null) {
            return '';
        }
        ob_start();
        Views::renderFile(self::VIEWS . $raw['acf_fc_layout'] . '.php', ['block' => $block, 'layout' => $raw['acf_fc_layout'], 'post_id' => 1]);
        return (string) ob_get_clean();
    }

    public function testFlatRowsAreWrappedInTheLayoutCloneOnSave(): void
    {
        // content__cta keeps its clone field; content__heading was expanded seamlessly (its own fields are flat).
        $field = ['name' => 'content_builder', 'layouts' => [
            ['name' => 'content__cta', 'sub_fields' => [['name' => 'cb_clone__content_cta', 'type' => 'clone']]],
            ['name' => 'content__heading', 'sub_fields' => [['name' => 'content__heading', 'type' => 'text']]],
        ]];
        $flat = [['acf_fc_layout' => 'content__cta', 'content__cta__heading' => 'H'], ['acf_fc_layout' => 'content__heading', 'content__heading' => 'T']];
        self::assertSame(
            [['acf_fc_layout' => 'content__cta', 'cb_clone__content_cta' => ['content__cta__heading' => 'H']], ['acf_fc_layout' => 'content__heading', 'content__heading' => 'T']],
            FieldGroups::wrapFlatRowsInClone($flat, 1, $field)
        );

        $editor = [['acf_fc_layout' => 'content__cta', 'field_cb_clone_content_cta' => ['field_x' => 'H']]];
        self::assertSame($editor, FieldGroups::wrapFlatRowsInClone($editor, 1, $field), 'editor rows (field keys) untouched');
        self::assertSame($flat, FieldGroups::wrapFlatRowsInClone($flat, 1, ['name' => 'other']), 'other fields untouched');
    }

    public function testPanelsAreNotClosedWhenTheFrontAssetsAreOff(): void
    {
        $this->filter('zavyn/content_builder/front_assets', static fn(): bool => false); // a theme drives the accordion itself
        $html = $this->render(['acf_fc_layout' => 'content__faq', 'content__faq' => [
            ['content__faq__question' => 'Q?', 'content__faq__answer' => '<p>A.</p>'],
        ]]);

        self::assertSame(1, substr_count($html, '<script'), 'only the JSON-LD: no closer without the script that opens panels');
    }

    public function testFaqRendersAnAccordionAndFaqPageData(): void
    {
        $html = $this->render(['acf_fc_layout' => 'content__faq', 'content__faq' => [
            ['content__faq__question' => 'Do you <b>ship</b>?', 'content__faq__answer' => '<p>Yes, <strong>worldwide</strong>.</p>'],
            ['content__faq__question' => 'Empty answer', 'content__faq__answer' => ''],
            ['content__faq__question' => 'Break out?', 'content__faq__answer' => '</script><script>alert(1)</script>No.'],
        ]]);

        self::assertSame(2, substr_count($html, 'class="l-accordion__control"'), 'rows without an answer are dropped');
        self::assertStringContainsString('Do you &lt;b&gt;ship&lt;/b&gt;?', $html);
        self::assertStringContainsString('<strong>worldwide</strong>', $html);
        self::assertSame(2, substr_count($html, '<script'), 'only the panel-closing script and the JSON-LD script tag');
        self::assertStringNotContainsString('style="display: none;"', $html, 'panels are not hidden by markup: visible without JavaScript');

        preg_match('#<script type="application/ld\+json">(.*)</script>#s', $html, $m);
        $data = json_decode($m[1] ?? '', true);
        self::assertSame('FAQPage', $data['@type'] ?? null);
        self::assertSame('Do you ship?', $data['mainEntity'][0]['name']);
        self::assertSame('Yes, worldwide.', $data['mainEntity'][0]['acceptedAnswer']['text']);
        self::assertSame('No.', $data['mainEntity'][1]['acceptedAnswer']['text']);
    }

    public function testPricingTableRendersPlansFeaturesAndSafeButtons(): void
    {
        $html = $this->render(['acf_fc_layout' => 'content__pricing', 'content__pricing' => [
            ['content__pricing__name' => 'Agency', 'content__pricing__price' => '€99', 'content__pricing__period' => 'per year',
                'content__pricing__features' => "25 sites\r\n\r\nWhite-label\n<img src=x onerror=alert(1)>", 'content__pricing__featured' => 1,
                'content__pricing__link' => ['url' => 'https://store.test/agency', 'title' => 'Buy', 'target' => '_blank']],
            ['content__pricing__name' => 'Free', 'content__pricing__price' => '0',
                'content__pricing__link' => ['url' => 'javascript:alert(1)', 'title' => 'Start']],
            ['content__pricing__name' => 'No price'],
        ]]);

        self::assertSame(2, substr_count($html, 'class="l-pricing__plan'), 'a plan without a price is dropped');
        self::assertStringContainsString('l-pricing__plan is-featured', $html);
        self::assertSame(3, substr_count($html, '<li>'), 'one item per non-empty line');
        self::assertStringContainsString('&lt;img src=x onerror=alert(1)&gt;', $html);
        self::assertStringContainsString('href="https://store.test/agency" target="_blank" rel="noopener"', $html);
        self::assertStringNotContainsString('javascript:', $html);
        self::assertStringContainsString('<span class="l-pricing__period">per year</span>', $html);
    }

    public function testCallToActionNeedsAHeadingAndAButton(): void
    {
        $html = $this->render(['acf_fc_layout' => 'content__cta', 'content__cta__heading' => 'Ready <now>?',
            'content__cta__text' => "Line one\nLine two", 'content__cta__link' => ['url' => '/contact', 'title' => 'Talk to us', 'target' => '']]);

        self::assertStringContainsString('<h2 class="l-cta__heading">Ready &lt;now&gt;?</h2>', $html);
        self::assertStringContainsString("Line one<br />\nLine two", $html);
        self::assertStringContainsString('href="/contact" target="_self">Talk to us</a>', $html);

        self::assertSame('', $this->render(['acf_fc_layout' => 'content__cta', 'content__cta__heading' => 'No button']));
        self::assertSame('', $this->render(['acf_fc_layout' => 'content__cta', 'content__cta__link' => ['url' => '/x', 'title' => 'No heading']]));
    }

    public function testNoFilterRemovesLayoutDefinitionsSoSavedBlocksLoadAndSave(): void
    {
        // Registering needs the kernel, so read the source: ACF needs every layout definition to keep stored rows.
        $src = (string) file_get_contents((new \ReflectionClass(FieldGroups::class))->getFileName());
        self::assertStringNotContainsString('acf/load_field/name=', $src); // the clone normalizer (type=clone) keeps every layout
        self::assertCount(17, FieldGroups::getLayoutChoicesFromJson());
    }

    public function testUntickedLayoutsFollowTheSettingsPerPostType(): void
    {
        $GLOBALS['wp_test']['post_types'] = ['post' => 'post', 'page' => 'page'];
        $all = array_keys(FieldGroups::getLayoutChoicesFromJson());

        $this->option('zavyn_content_builder', ['cb_enabled_post_types' => ['page', 'post'], 'cb_layouts_by_post_type' => ['page' => ['content__text', 'content__faq']]]);
        self::assertSame(array_values(array_diff($all, ['content__text', 'content__faq'])), FieldGroups::untickedLayouts('page'));
        self::assertSame([], FieldGroups::untickedLayouts('post'), 'not configured yet offers all layouts');

        $this->option('zavyn_content_builder', ['cb_enabled_post_types' => ['page'], 'cb_layouts_by_post_type' => ['page' => []]]);
        self::assertSame($all, FieldGroups::untickedLayouts('page'), 'configured to none');
        self::assertSame($all, FieldGroups::untickedLayouts('post'), 'disabled post type');
    }

    public function testTheAddMenuHidesUntickedLayoutsOnTheEditScreenOnly(): void
    {
        $GLOBALS['wp_test']['post_types'] = ['page' => 'page'];
        $this->option('zavyn_content_builder', ['cb_enabled_post_types' => ['page'], 'cb_layouts_by_post_type' => ['page' => ['content__text']]]);

        ob_start();
        FieldGroups::hideUntickedLayouts();
        self::assertSame('', ob_get_clean(), 'no screen, nothing hidden');

        $GLOBALS['wp_test']['screen'] = (object) ['post_type' => 'page'];
        ob_start();
        FieldGroups::hideUntickedLayouts();
        $css = (string) ob_get_clean();
        self::assertStringContainsString('<style id="zavyn-layout-unticked">', $css);
        self::assertStringContainsString('a[data-layout="content__faq"]', $css);
        self::assertStringNotContainsString('a[data-layout="content__text"]', $css);
        self::assertStringNotContainsString('div', $css, 'saved blocks (div.layout) are never hidden');
    }

    public function testEachLibraryLayoutHasATranslatedLabel(): void
    {
        $po = (string) file_get_contents(__DIR__ . '/../../../packages/content-builder/languages/zavyn-content-builder-pl_PL.po');
        $expected = ['layout_67a1c0f4a1b01' => 'FAQ', 'layout_67a1c0f4a1b10' => 'Pricing table', 'layout_67a1c0f4a1b20' => 'Call to action'];

        foreach ($expected as $key => $label) {
            self::assertSame($label, AcfTranslations::labelFor($key, 'fallback'), $key);
            self::assertMatchesRegularExpression('/^msgid "' . preg_quote($label, '/') . '"\nmsgstr "[^"]+"$/m', $po, "$label has a pl_PL translation");
        }
    }
}
