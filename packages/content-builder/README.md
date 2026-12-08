# Zavyn Content Builder

A flexible-content page builder for the Zavyn suite, built on ACF. It needs **Zavyn Core**, and ACF Pro or SCF.

## Requirements

- PHP 8.1 or newer, and Zavyn Core.
- ACF Pro or Secure Custom Fields. Without either, the plugin shows a notice and does not start the editor.

## What it provides

- **Layouts:** heading, text, quote, links, separator, attachments, embed (YouTube and Vimeo), gallery, logos, photos, slider and accordion. Templates live in `views/blocks/content-builder/`.
- **Settings (Zavyn → Content builder):** choose the post types that use the builder, and which layouts and fields each post type gets.
- **Translations:** strings use the `zavyn-content-builder` text domain, and a Polish translation is included.

## Export and import

These settings are included in the Zavyn settings export, and Zavyn Pro can import them.
