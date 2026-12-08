=== Zavyn Admin Theme ===
Contributors: zawdam
Tags: admin theme, branding, white label, login logo, acf
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 8.1
Stable tag: 0.1.2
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

= 0.1.2 =
* Custom admin footer text, Pro white-label.

== Upgrade Notice ==

= 0.1.2 =
First release.

== External services ==

This plugin's server code does not contact any external service. With a Zavyn Pro licence, Zavyn Core checks the licence and offers updates for it through the Zavyn licence store, sending the licence key, the site URL and the plugin's name; see the External services section of Zavyn Core.

The admin theme stylesheet loads the Crimson Text and Nunito fonts from Google Fonts (`fonts.googleapis.com` and `fonts.gstatic.com`, by Google; terms: https://policies.google.com/terms, privacy: https://policies.google.com/privacy). The stylesheet is used in wp-admin, on the login screen and on front-end pages that show the admin bar, so the browsers of those visitors send their IP address and browser details to Google when they load the fonts.
