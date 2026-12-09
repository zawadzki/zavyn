<?php
/**
 * Zavyn demo import. Run from the WordPress root (or with --path):
 *
 *     wp eval-file scripts/demo/import-demo.php           # create or refresh the demo
 *     wp eval-file scripts/demo/import-demo.php force     # also when the demo page was edited by hand
 *
 * It creates one page, "Zavyn demo", with a sample of every Content Builder layout. The Pro layouts (FAQ, pricing
 * table, call to action) are added only when License::allows('layout_library'); otherwise the page gets a note instead.
 * It then applies the recommended hardening as a handover profile (HandoverProfile::applyProfile(): provider
 * sanitizers, the recommended preset, the setup flag and a handover_applied audit event), the same path the
 * Apply handover profile button uses.
 *
 * Everything it creates is marked with the _zavyn_demo post meta key. A re-run deletes only those posts and
 * creates them again; it never touches other content. If someone edited the demo page after the last import, it
 * stops, unless run with the force argument (WP-CLI's eval-file takes positional arguments only, not --force).
 */
// No declare(strict_types=1): wp eval-file evals this file, where it cannot be the first statement.

use Zavyn\ContentBuilder\Acf\FieldGroups;
use Zavyn\ContentBuilder\Package as ContentBuilder;
use Zavyn\Core\Admin\Settings\Kernel\SettingsRegistrar;
use Zavyn\Core\Admin\Settings\Store\HandoverProfile;
use Zavyn\Core\Services\License;
use Zavyn\Security\Package as Security;

const ZAVYN_DEMO_META = '_zavyn_demo';
const ZAVYN_DEMO_FIELD = 'field_5ee6ab5b7f5de'; // the content_builder flexible content field

$missing = array_keys(array_filter([
    'WP-CLI' => !defined('WP_CLI'),
    'Zavyn Core' => !class_exists(HandoverProfile::class),
    'Zavyn Content Builder' => !class_exists(FieldGroups::class),
    'ACF Pro or Secure Custom Fields' => !function_exists('update_field'),
]));
if ($missing !== []) {
    fwrite(STDERR, "Run with WP-CLI on a site with Zavyn Core, Zavyn Security, Zavyn Content Builder and ACF Pro or Secure Custom Fields active. Missing: " . implode(', ', $missing) . ".\n");
    exit(1);
}
$force = in_array('force', (array) ($args ?? []), true);

// 1. Previous demo content: refuse if the page was edited by hand after the last import.
$old = get_posts(['post_type' => 'any', 'post_status' => 'any', 'numberposts' => -1, 'meta_key' => ZAVYN_DEMO_META, 'fields' => 'ids']);
$oldAttachments = get_posts(['post_type' => 'attachment', 'post_status' => 'inherit', 'numberposts' => -1, 'meta_key' => ZAVYN_DEMO_META, 'fields' => 'ids']);
foreach ($old as $id) {
    if (get_post_type($id) === 'page' && get_post_meta($id, ZAVYN_DEMO_META, true) !== get_post_field('post_modified_gmt', $id) && !$force) {
        WP_CLI::error("The demo page (ID $id) was edited after the last import. Nothing was changed. Run again with the force argument to replace it: wp eval-file scripts/demo/import-demo.php force");
    }
}
foreach (array_unique(array_merge($old, $oldAttachments)) as $id) {
    get_post_type($id) === 'attachment' ? wp_delete_attachment($id, true) : wp_delete_post($id, true);
}

// 2. Content Builder on pages: add "page" to the enabled post types if needed (through the provider sanitizer).
SettingsRegistrar::registerOptions();
$cb = (array) get_option(ContentBuilder::OPTION, []);
$enabled = (array) ($cb['cb_enabled_post_types'] ?? []);
$layouts = (array) ($cb['cb_layouts_by_post_type'] ?? []);
if (!in_array('page', $enabled, true) || !array_key_exists('page', $layouts)) {
    $cb['cb_enabled_post_types'] = array_values(array_unique(array_merge($enabled, ['page'])));
    // Without an entry the sanitizer stores page => [] (configured to none), so the Add block menu would be empty.
    $layouts['page'] ??= array_keys(FieldGroups::getLayoutChoicesFromJson());
    $cb['cb_layouts_by_post_type'] = $layouts;
    update_option(ContentBuilder::OPTION, $cb);
}

// 3. One generated image for the image layouts (a plain PNG, no download), marked as demo content.
$image = 0;
if (function_exists('imagecreatetruecolor')) {
    $img = imagecreatetruecolor(800, 450);
    imagefill($img, 0, 0, imagecolorallocate($img, 114, 135, 253));
    imagefilledrectangle($img, 40, 40, 760, 410, imagecolorallocate($img, 239, 241, 245));
    $dir = wp_upload_dir()['path'];
    $file = $dir . '/' . wp_unique_filename($dir, 'zavyn-demo.png');
    imagepng($img, $file);
    $image = wp_insert_attachment(['post_mime_type' => 'image/png', 'post_title' => 'Zavyn demo image', 'post_status' => 'inherit'], $file);
    require_once ABSPATH . 'wp-admin/includes/image.php';
    wp_update_attachment_metadata($image, wp_generate_attachment_metadata($image, $file));
    update_post_meta($image, ZAVYN_DEMO_META, '1');
}

// 4. The demo page.
$link = static fn(string $title, string $url = '#'): array => ['title' => $title, 'url' => $url, 'target' => ''];
$rows = [
    ['acf_fc_layout' => 'content__heading', 'content__heading' => 'Zavyn Content Builder demo', 'content__heading__size' => 'h2'],
    ['acf_fc_layout' => 'content__text', 'content__text' => '<p>This page shows one block of each layout. Edit it in the page editor, or run the import again to reset it.</p>'],
    ['acf_fc_layout' => 'content__quote', 'content__quote__text' => 'A short quote set apart from the text.', 'content__quote__sign' => 'Sample author'],
    ['acf_fc_layout' => 'content__links', 'content__links' => [['content__links__link' => $link('First link')], ['content__links__link' => $link('Second link')]]],
    ['acf_fc_layout' => 'content__separator'],
    ['acf_fc_layout' => 'ui__accordion', 'ui__accordion' => [
        ['ui__accordion__title' => 'First panel', 'ui__accordion__text' => '<p>Text of the first panel.</p>'],
        ['ui__accordion__title' => 'Second panel', 'ui__accordion__text' => '<p>Text of the second panel.</p>'],
    ]],
    ['acf_fc_layout' => 'media__embed', 'media__embed__source' => 'youtube', 'media__embed__youtube' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ'],
];
if ($image > 0) {
    $rows[] = ['acf_fc_layout' => 'media__photos', 'media__photos' => [['media__photos__photo' => $image]]];
    $rows[] = ['acf_fc_layout' => 'media__gallery', 'media__gallery' => [$image, $image]];
    $rows[] = ['acf_fc_layout' => 'media__slider', 'media__slider' => [$image, $image], 'media__slider__arrows' => 1, 'media__slider__bullets' => 1];
    $rows[] = ['acf_fc_layout' => 'media__logos', 'media__logos' => [$image, $image, $image]];
    $rows[] = ['acf_fc_layout' => 'files__attachments', 'files__attachments' => [['files__attachments__file' => $image]]];
}
$pro = License::allows(FieldGroups::PRO_FEATURE);
if ($pro) {
    $rows[] = ['acf_fc_layout' => 'content__faq', 'content__faq' => [
        ['content__faq__question' => 'What is this page?', 'content__faq__answer' => '<p>A demo of the Zavyn Content Builder layouts.</p>'],
        ['content__faq__question' => 'Can I delete it?', 'content__faq__answer' => '<p>Yes. Delete it like any other page.</p>'],
    ]];
    $rows[] = ['acf_fc_layout' => 'content__pricing', 'content__pricing' => [
        ['content__pricing__name' => 'Basic', 'content__pricing__price' => '10', 'content__pricing__period' => 'per month', 'content__pricing__features' => "One site\nEmail support", 'content__pricing__link' => $link('Choose Basic')],
        ['content__pricing__name' => 'Plus', 'content__pricing__price' => '25', 'content__pricing__period' => 'per month', 'content__pricing__features' => "Five sites\nPriority support", 'content__pricing__link' => $link('Choose Plus'), 'content__pricing__featured' => 1],
    ]];
    $rows[] = ['acf_fc_layout' => 'content__cta', 'content__cta__heading' => 'Ready to start?', 'content__cta__text' => 'A heading, a short text and one button.', 'content__cta__link' => $link('Get in touch')];
} else {
    $rows[] = ['acf_fc_layout' => 'content__text', 'content__text' => '<p class="zavyn-demo-pro-note">The FAQ, pricing table and call to action layouts are part of the Zavyn Pro layout library. Activate a licence and run the import again to add them.</p>'];
}

$page = wp_insert_post(['post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Zavyn demo', 'post_name' => 'zavyn-demo', 'post_content' => '[content_builder]'], true);
if (is_wp_error($page)) {
    WP_CLI::error('Could not create the demo page: ' . $page->get_error_message());
}
update_field(ZAVYN_DEMO_FIELD, $rows, $page);
clean_post_cache($page);
update_post_meta($page, ZAVYN_DEMO_META, get_post_field('post_modified_gmt', $page)); // edits change post_modified_gmt

// 5. Recommended hardening as a handover profile: the security settings with every recommended option on, through
// the same path as Apply handover profile (sanitizers, preset, setup flag, audit event). Other settings are kept.
$security = (array) get_option(Security::OPTION, []);
$profile = ['zavyn_export' => 1, 'profile' => 'handover', 'hardening' => 'recommended', 'options' => ['zavyn_security' => $security + Security::DEFAULTS]];
$skipped = HandoverProfile::applyProfile($profile);

WP_CLI::success(sprintf(
    'Demo page %d: %s (%d blocks%s). Recommended hardening applied%s.',
    $page,
    get_permalink($page),
    count($rows),
    $pro ? ', Pro layouts included' : ', Pro layouts need a licence',
    $skipped === [] ? '' : ' (skipped: ' . implode(', ', $skipped) . ')'
));
