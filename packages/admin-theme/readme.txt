=== Zavyn Admin Theme ===
Contributors: zawdam
Tags: admin theme, branding, white label, login logo, acf
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 8.1
Stable tag: 1.0.0-rc.3
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A cleaner wp-admin for client sites, tuned for ACF and the Classic Editor, with your colours, logo and footer.

== Description ==

Zavyn Admin Theme is a module of the Zavyn suite and needs Zavyn Core.

= Free =

* **Accent colours** for light and dark backgrounds.
* **Login screen logo.**
* **Default avatar**, optionally used for every user.
* **Custom admin footer text.**

= Zavyn Pro =

* **White-label:** your own name in the admin menu and header instead of Zavyn, with no Zavyn logo, footer credit or version, and no first-run notice. It is off until you turn it on, and the Zavyn branding comes back if the licence lapses.
* The branding settings are part of the Pro **handover profile** (see Zavyn Core). Images are not: the login logo and default avatar must be chosen on each site.
* **Simplified menu roles** (Agency licence): users with a role you list, such as a client administrator, do not see the Zavyn settings and Debug menus. The pages stay reachable by their address.

== Installation ==

1. Install Zavyn Core first.
2. Upload `zavyn-admin-theme` to `wp-content/plugins/` and activate it. Sites that run it as a must-use plugin: see "Moving from must-use plugins" in Zavyn Core's README.
3. Open **Zavyn → Admin theme**.

== Frequently Asked Questions ==

= What does white-label not hide? =

WordPress shows plugin names from each plugin's own header, so the Plugins screen, the update screens and Zavyn Content Builder's "requires ACF" notice still say Zavyn; white-label cannot rename them. Technical PHP class names in the Debug panel tables also stay.

= Does it update itself from the Zavyn store? =

Yes, with an active Pro licence, when it is installed in `wp-content/plugins`. A copy in `mu-plugins` gets no store updates, because WordPress never updates must-use plugins; update it with Composer or by copying the new version.

== Screenshots ==

1. The Admin theme tab with accent colours, logo, avatar and footer.
2. A white-labelled admin menu and header.
3. The login screen with a custom logo.

== Changelog ==

= 1.0.0-rc.3 =
* New: deleting the plugin removes its settings.
* Fixed: an empty admin footer keeps the WordPress text; no other company name is shown.
* Fixed: settings switches say "On" or "Off".

= 1.0.0-rc.2 =
* Maintenance release alongside Zavyn Core 1.0.0-rc.2. No changes to the admin theme.

= 1.0.0-rc.1 =
* New (Agency): a "Simplified menu roles" setting in the white-label area.
* New: the GPL-2.0 licence text and the SIL Open Font License texts of the bundled fonts ship with the plugin.
* Changed: the Crimson Text and Nunito fonts are bundled and served from your site. The admin, the login screen and the admin bar no longer load Google Fonts.
* Fixed: code samples in settings descriptions are no longer too faint to read (contrast below 4.5:1).

= 0.1.2 =
* Custom admin footer text, Pro white-label.

== Upgrade Notice ==

= 1.0.0-rc.3 =
Third release candidate for 1.0.0. Test it on a staging site first.

= 1.0.0-rc.2 =
Second release candidate for 1.0.0. Test it on a staging site first.

= 1.0.0-rc.1 =
Release candidate for 1.0.0. Test it on a staging site first.

= 0.1.2 =
First release.

== External services ==

This plugin's server code does not contact any external service. With a Zavyn Pro licence, Zavyn Core checks the licence and offers updates for it through the Zavyn licence store, sending the licence key, the site URL and the plugin's name; see the External services section of Zavyn Core.

The Crimson Text and Nunito fonts are bundled with the plugin (SIL Open Font License 1.1, texts in assets/fonts/) and served from your own site, so no font host is contacted.
