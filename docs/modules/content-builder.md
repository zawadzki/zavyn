# Zavyn Content Builder

A flexible-content page builder on ACF Pro or Secure Custom Fields. Editors add blocks (layouts) to a post; the theme
prints them with a shortcode. Settings are on the **Zavyn → Content builder** tab and are stored in the
`zavyn_content_builder` option. Requires Zavyn Core and ACF Pro or Secure Custom Fields; without either, the plugin shows
a notice and the editor fields do not load.

## Settings

- **Enabled post types** (`cb_enabled_post_types`): the post types whose edit screen gets the builder. Only public post
  types with an admin screen are offered.
- **Per post type** (`cb_layouts_by_post_type`, `cb_fields_by_post_type`): for each enabled post type, which layouts the
  **Add block** menu offers, and whether the **Lead** field (`content__lead`) is shown. A post type that was never
  configured offers every layout.

Unticking a layout only removes it from the **Add block** menu for that post type. Blocks already saved with it keep
rendering, stay editable and survive a save.

## Layouts

| Layout | Name | |
|---|---|---|
| Heading | `content__heading` | |
| Text | `content__text` | |
| Quote | `content__quote` | |
| Links | `content__links` | |
| Separator | `content__separator` | |
| Files | `files__attachments` | |
| Media Embed (YouTube, Vimeo) | `media__embed` | loads the player from YouTube or Vimeo in the visitor's browser |
| Gallery | `media__gallery` | |
| Logos | `media__logos` | |
| Photos | `media__photos` | |
| Slider | `media__slider` | |
| Accordion | `ui__accordion` | |
| FAQ | `content__faq` | **Pro**: an accordion plus schema.org `FAQPage` structured data |
| Pricing table | `content__pricing` | **Pro**: plans with name, price, billing period, one feature per line, a button and an optional highlight |
| Call to action | `content__cta` | **Pro**: a heading, a short text and one button |

### Layout library (Pro)

FAQ, Pricing table and Call to action form the layout library, gated by `License::allows('layout_library')`. Without
an active licence the **Add block** menu does not offer them. Blocks saved while the licence was active keep rendering
on the front end and stay editable, so pages never lose content when a licence ends.

## Showing the blocks on the site

The builder does not change `the_content`. Print the blocks with the `content_builder` shortcode, for example in a
template:

```php
<?php echo do_shortcode('[content_builder]'); ?>
```

Without an `id` the shortcode uses the current post; `[content_builder id="42"]` prints another post's blocks. It prints
nothing for a post type that is not enabled.

## Templates

Each layout has a template in the plugin's `views/blocks/content-builder/<name>.php`. To change one, copy it to your
theme as `zavyn/content-builder/blocks/content-builder/<name>.php` (child theme first, then parent theme). The
`zavyn/content-builder/views/theme_base` filter changes the `zavyn/content-builder` folder name. Templates print plain
markup with `l-` classes (for example `l-faq`, `l-pricing`, `l-cta`) for the theme to style.

On pages that show the blocks, the plugin loads a small stylesheet and script (`assets/dist/css/content-builder.css` and
`assets/dist/js/content-builder.js`): readable spacing, pricing cards, the call to action box, accordion and FAQ panels
that open on click, and slider arrows. The styles are weak on purpose (`:where()`), so a theme that styles the same
classes wins. A theme with its own styles and scripts for these blocks can turn them off:

```php
add_filter('zavyn/content_builder/front_assets', '__return_false');
```

## Translations

Strings use the `zavyn-content-builder` text domain. A Polish translation is included.

## Pro items

| Item | Gate |
|---|---|
| FAQ, Pricing table and Call to action in the Add block menu | `License::allows('layout_library')` |
