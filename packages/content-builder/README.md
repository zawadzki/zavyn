# Zavyn Content Builder

A flexible-content page builder for the Zavyn suite, built on ACF. It needs **Zavyn Core**, and ACF Pro or SCF.

## Requirements

- PHP 8.1 or newer, and Zavyn Core.
- ACF Pro or Secure Custom Fields. Without either, the plugin shows a notice and does not start the editor.

## What it provides

- **Layouts:** heading, text, quote, links, separator, attachments, embed (YouTube and Vimeo), gallery, logos, photos, slider and accordion. Templates live in `views/blocks/content-builder/`.
- **Layout library (Zavyn Pro, feature `layout_library`):** three more layouts. **FAQ** shows questions and answers as an accordion and prints schema.org `FAQPage` structured data, so search engines can show the answers. **Pricing table** compares plans (name, price, billing period, one feature per line, a button, an optional highlight). **Call to action** is a heading, a short text and one button. The editor's **Add block** menu offers them only while `License::allows('layout_library')` is true. Blocks saved earlier stay: they keep rendering and stay editable in the editor when the licence ends, so pages never lose content. Like the other layouts they print plain markup (`l-faq`, `l-pricing`, `l-cta`) for your theme to style; override the templates in your theme as usual.
- **Settings (Zavyn → Content builder):** choose the post types that use the builder, and which layouts and fields each post type gets. Unticking a layout only removes it from the **Add block** menu for that post type: blocks already saved with it keep rendering, stay editable and survive a save.
- **Translations:** strings use the `zavyn-content-builder` text domain, and a Polish translation is included.

## Export and import

These settings are included in the Zavyn settings export, and Zavyn Pro can import them.
