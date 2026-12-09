=== Zavyn Content Builder ===
Contributors: zawdam
Tags: acf, flexible content, page builder, layouts, secure custom fields
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 8.1
Stable tag: 1.0.0-rc.3
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A flexible-content page builder on ACF Pro or Secure Custom Fields, with ready layouts and per-post-type settings.

== Description ==

Zavyn Content Builder is a module of the Zavyn suite and needs Zavyn Core, plus ACF Pro or Secure Custom Fields.

= Free =

* **Layouts:** heading, text, quote, links, separator, attachments, YouTube and Vimeo embeds, gallery, logos, photos, slider and accordion.
* **Per-post-type settings:** choose which post types use the builder, and which layouts and fields each one gets.
* **Templates** you can override in your theme.
* English and Polish.

= Zavyn Pro =

* **Layout library:** FAQ (with FAQ structured data for search engines), pricing table and call to action. Pages that already use them keep showing them if the licence ends.
* **Updates from the Zavyn store.** Content Builder is a regular plugin, so WordPress offers its new versions in Dashboard → Updates while the Pro licence is active.

== Installation ==

1. Install Zavyn Core and ACF Pro or Secure Custom Fields.
2. Upload `zavyn-content-builder` to `wp-content/plugins/` and activate it.
3. Open **Zavyn → Content builder** and choose the post types.

== Frequently Asked Questions ==

= Does it work with the free ACF? =

It needs the flexible content field, so use ACF Pro or Secure Custom Fields.

= Where do updates come from? =

With an active Zavyn Pro licence, from the Zavyn store. The download link carries your licence key and site URL, and is only used with the Zavyn store.

== Screenshots ==

1. The builder in the post editor with several layouts.
2. The Content builder settings tab.
3. A page built with the gallery, slider and accordion layouts.

== Changelog ==

= 1.0.0-rc.3 =
* New: blocks are styled on any theme, and accordion and FAQ answers open on click.
* New: deleting the plugin removes its settings; your pages stay.
* Fixed: the Quote layout field help is in English.

= 1.0.0-rc.2 =
* Maintenance release alongside Zavyn Core 1.0.0-rc.2. No changes to the content builder.

= 1.0.0-rc.1 =
* New: the GPL-2.0 licence text ships with the plugin.

= 0.1.0 =
* First release.

== Upgrade Notice ==

= 1.0.0-rc.3 =
Third release candidate for 1.0.0. Test it on a staging site first.

= 1.0.0-rc.2 =
Second release candidate for 1.0.0. Test it on a staging site first.

= 1.0.0-rc.1 =
Release candidate for 1.0.0. Test it on a staging site first.

= 0.1.0 =
First release.

== External services ==

The plugin's own server code does not contact any external service. With a Zavyn Pro licence, Zavyn Core checks the licence and offers updates for it through the Zavyn licence store, sending the licence key, the site URL and the plugin's name; see the External services section of Zavyn Core.

The Embed layout shows YouTube and Vimeo videos that an editor adds. Visitors' browsers then load the player from `www.youtube-nocookie.com` (YouTube's privacy-enhanced mode, by Google; terms: https://www.youtube.com/t/terms, privacy: https://policies.google.com/privacy) or `player.vimeo.com` (Vimeo; terms: https://vimeo.com/terms, privacy: https://vimeo.com/privacy), which receive the visitor's IP address and browser details. Nothing is loaded from these services unless an editor adds an Embed block.
