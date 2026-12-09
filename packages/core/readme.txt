=== Zavyn Core ===
Contributors: zawdam
Tags: agency, white label, handover, settings export, admin
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 8.1
Stable tag: 1.0.0
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

The shared core of the Zavyn suite: one settings hub, settings export and import, and client handover.

== Description ==

Zavyn is a free, open-source set of WordPress plugins for people who build and hand over client sites. Zavyn Core is the base the other plugins need: Zavyn Security, Zavyn Admin Theme and Zavyn Content Builder. Every feature is included; there is no paid version.

* One **Zavyn** menu with a settings tab for each installed module, and a **Tools** tab for the site-wide tools.
* **First-run notice** with a one-click "Apply recommended hardening".
* **Settings export and import:** download every Zavyn module's settings as one JSON file and import it on another site. Every value goes through the module's own checks.
* **Handover profile:** export this site's admin branding and security settings as a profile, then apply it on a client site in one step. Applying a profile saves branding and security settings, turns on the recommended hardening (including turning off login with an email address) and records the handover in the audit log.
* **Saved handover profile library:** save handover profiles under a name on your own site, then apply, download or delete them.
* **Network handover (multisite):** apply one handover profile, or one from the main site's library, to many sites from Network Admin → Settings → Handover profile.
* **White-label** (with Zavyn Admin Theme): your own name in the menu and header, with no Zavyn logo, footer credit or first-run notice.
* **Simplified menu for client roles** (with Zavyn Admin Theme): users with a role you list, such as a client administrator, do not see the Zavyn settings and Debug menus. The pages stay reachable by their address.
* **Site care dashboard widget:** a read-only box on the WordPress dashboard for the client: which hardening is on, whether a WordPress update is available and the last five audit events. It changes nothing and sends no request.
* **Hardening report emails:** off by default. When you turn it on, WP-Cron emails a short plain-text report, weekly or monthly, to up to three addresses you type in: the site address, which protections are on, the WordPress update status and the dates and types of the last five security events. No IP addresses, usernames or account details. It is sent with WordPress's own mail function; nothing is sent to Zavyn.
* **Diagnostics bundle** for support: one JSON file from the settings page (and the Debug panel) with versions, module states, flags and settings. Passwords, salts, keys and IP addresses are removed.
* **Debug panel** under Tools, with the module list and feature flags. It only appears on development sites: `WP_ENV` is `development`, `dev` or `local`, or, when `WP_ENV` is not set, `WP_DEBUG` is on.

== Installation ==

1. Upload `zavyn-core` (and any other Zavyn modules) to `wp-content/plugins/` and activate them. Composer installs put them there. Sites that run them as must-use plugins: see README.md for the move.
2. The plugin zips ship their own autoloader. A copy of the source needs a Composer autoloader (`composer install`), or point core at one with the `ZAVYN_VENDOR_AUTOLOAD` constant.
3. Open **Zavyn** in wp-admin. Apply the recommended hardening or review each tab.

The full steps are in README.md.

== Frequently Asked Questions ==

= Is there a paid version? =

No. Every feature is free and the code is open source under the GPL.

= How are the plugins updated? =

Like any other WordPress plugin installed in `wp-content/plugins`. WordPress never updates must-use plugins, so copies in `mu-plugins` (Bedrock and older installs) are updated with Composer or by copying the new version.

= What does white-label hide, and what does it not hide? =

It hides the Zavyn name everywhere in the Zavyn admin screens: the admin menu, the Debug menu and page, the admin bar, the page header and logo link, the settings panels and their notices, the audit log page, the security help texts, the integrity notices, the Admin Theme footer credit and version, and the first-run notice. WordPress shows plugin names from each plugin's own header, so the Plugins screen, the update screens and Zavyn Content Builder's "requires ACF" notice still say Zavyn; white-label cannot rename them. Technical PHP class names in the Debug panel tables also stay.

= What is never part of an export or a handover profile? =

The audit log, the users allowed to upload SVG files and the login logo and avatar images.

== Screenshots ==

1. The Zavyn settings hub with one tab per module.
2. The Tools tab: export and import, and the handover profile.
3. The first-run notice with "Apply recommended hardening".
4. A white-labelled admin menu and header.
5. The Debug panel (development sites).

== Changelog ==

= 1.0.0 =
* All features are free: settings import, applying a handover profile, the saved profile library, the network handover (to every chosen site), white-label, the simplified menu, the site care widget, report emails and the diagnostics bundle need no licence.
* Removed: the licence box, licence checks, the store update channel and the upgrade link. The plugin makes no request to external services.
* Changed: the "Licence and tools" tab is now "Tools".
* Fixed: the site care widget and the hardening report list every security switch as On or Off.

= 1.0.0-rc.3 =
* New: deleting the plugin removes its data (saved profiles, report settings, scheduled events).
* Changed: the site tools (export and import, handover, saved profiles, report emails, diagnostics) have their own tab.
* Fixed: settings switches say "On" or "Off".
* Fixed: the network handover lists sites by title.

= 1.0.0-rc.2 =
* New: hardening report emails. Turn them on to email a short plain-text status report, weekly or monthly, to up to three addresses you choose. No IP addresses, usernames or account details are included. Off by default.
* New: on a multisite network, the network handover screen lists the main site's saved handover profiles and applies the one you choose to the selected sites. Each site's audit log names the profile.
* Fixed: applying a handover profile on a single site now says "partly applied" and names the plugin when a part was skipped because its plugin is not active, instead of "applied".
* Fixed: the result message of a handover apply no longer shows again after a later action on the same page.

= 1.0.0-rc.1 =
* New: a library of saved handover profiles. Save the current settings or a profile file under a name, then apply, download or delete it. The audit log names the profile when you apply it.
* New: a read-only Site care box on the WordPress dashboard for your client: which hardening is on, whether a WordPress update is available and the last five audit events.
* New: hide the Zavyn settings and Debug menus from the client roles you choose. The pages stay reachable by their address.
* New: the GPL-2.0 licence text ships with the plugin.
* Fixed: a partly applied handover profile no longer marks the site as fully set up.

= 0.1.0 =
* First release.

== Upgrade Notice ==

= 1.0.0 =
First stable release. Every feature is free: the licence box is gone and nothing needs to be activated. Settings are kept.

= 1.0.0-rc.3 =
Third release candidate for 1.0.0. Test it on a staging site first.

= 1.0.0-rc.2 =
Second release candidate for 1.0.0. Test it on a staging site first.

= 1.0.0-rc.1 =
Release candidate for 1.0.0. Test it on a staging site first.

= 0.1.0 =
First release.

== External services ==

Zavyn Core makes no request to any external service: no licence check, no update server, no usage data. The hardening report email (off by default) is sent with WordPress's own mail function to the addresses the site owner enters, through the site's own mail setup. Updates come the normal WordPress way.
