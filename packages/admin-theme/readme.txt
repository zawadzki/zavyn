=== Zavyn Admin Theme ===
Contributors: zawdam
Tags: admin theme, branding, white label, login logo, acf
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 8.1
Stable tag: 0.1.2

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
2. Copy `zavyn-admin-theme` into `wp-content/mu-plugins/` and require `zavyn-admin-theme/zavyn-admin-theme.php` from your loader file, after core.
3. Open **Zavyn → Admin theme**.

== Frequently Asked Questions ==

= What does white-label not hide? =

The settings page panels (licence, export and import, handover) and their notices still say Zavyn, as do the security help texts, the integrity notices, the Debug panel contents and the plugins list.

= Does it update itself from the Zavyn store? =

No. It runs as a must-use plugin, and WordPress never updates those. Update it with Composer or by copying the new version.

== Screenshots ==

1. The Admin theme tab with accent colours, logo, avatar and footer.
2. A white-labelled admin menu and header.
3. The login screen with a custom logo.

== Changelog ==

= 0.1.2 =
* Custom admin footer text, Pro white-label.
