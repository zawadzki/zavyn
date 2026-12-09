=== Zavyn Core ===
Contributors: zawdam
Tags: agency, white label, handover, settings export, admin
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 8.1
Stable tag: 1.0.0-rc.3
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

The shared core of the Zavyn suite: one settings hub, settings export and import, client handover and the Zavyn Pro licence.

== Description ==

Zavyn is a set of WordPress plugins for agencies that build and hand over client sites. Zavyn Core is the base the other plugins need: Zavyn Security, Zavyn Admin Theme and Zavyn Content Builder.

= Free =

* One **Zavyn** menu with a settings tab for each installed module.
* **First-run notice** with a one-click "Apply recommended hardening".
* **Settings export:** download every Zavyn module's settings as one JSON file.
* **Handover profile export:** download this site's admin branding and security settings as a profile.
* **Debug panel** under Tools, with the module list and feature flags. It only appears on development sites: `WP_ENV` is `development`, `dev` or `local`, or, when `WP_ENV` is not set, `WP_DEBUG` is on.

= Zavyn Pro =

* **Settings import** from an export file. Every value goes through the module's own checks.
* **Apply handover profile:** set up a client site in one step. Applying a profile saves branding and security settings, turns on the recommended hardening (including turning off login with an email address) and records the handover in the audit log.
* **Network handover (multisite):** apply one handover profile to many sites from Network Admin → Settings → Handover profile. The licence is per site, so only sites with their own active Pro licence get the profile; the others are skipped and listed.
* **White-label** (with Zavyn Admin Theme): your own name in the menu and header, with no Zavyn logo, footer credit or first-run notice.
* **Longer audit history** (up to 200 events instead of 50) in Zavyn Security.
* **Diagnostics bundle** for support: one JSON file from the settings page (and the Debug panel) with versions, module states, flags and settings. The licence key, passwords, salts and IP addresses are removed.
* **Updates from the Zavyn store** for Zavyn plugins installed as regular plugins (see the FAQ).
* **Site care dashboard widget:** a read-only box on the WordPress dashboard for the client: which hardening is on, the licence status, whether a WordPress update is available and the last five audit events. It changes nothing and sends no request.

= Zavyn Agency =

The Agency licence includes everything in Pro, plus:

* **Saved handover profile library:** save handover profiles under a name on your own site, then apply, download or delete them. A downloaded profile is applied on a client site with Apply handover profile.
* **Simplified menu for client roles** (with Zavyn Admin Theme): users with a role you list, such as a client administrator, do not see the Zavyn settings and Debug menus. The pages stay reachable by their address.
* **Hardening report emails:** off by default. When you turn it on, WP-Cron emails a short plain-text report, weekly or monthly, to up to three addresses you type in: the site address, which protections are on, the licence status (never the key), the WordPress update status and the dates and types of the last five security events. No IP addresses, usernames or account details. It is sent with WordPress's own mail function; nothing is sent to Zavyn.

Pro needs a licence key, entered and activated in the **Zavyn Pro licence** box on the **Licence and tools** tab of the settings page.

== Installation ==

1. Upload `zavyn-core` (and any other Zavyn modules) to `wp-content/plugins/` and activate them. Composer installs put them there. Sites that run them as must-use plugins: see README.md for the move.
2. The plugin zips ship their own autoloader. A copy of the source needs a Composer autoloader (`composer install`), or point core at one with the `ZAVYN_VENDOR_AUTOLOAD` constant.
3. Open **Zavyn** in wp-admin. Apply the recommended hardening or review each tab.
4. For Pro, enter your licence key in the **Zavyn Pro licence** box and click **Activate**.

The full steps are in README.md.

== Frequently Asked Questions ==

= What does the licence check send? =

Activation, the daily check and the update check send the licence key, the site URL and the product name to the Zavyn licence store. WordPress adds its usual user agent, which includes the WordPress version.

= What happens if the licence server is down? =

Pro keeps working for 7 days after the last successful check. The licence box shows the date it ends.

= My site uses DISABLE_WP_CRON. Does Pro still work? =

Yes, if a system cron calls `wp-cron.php`. The licence is checked again once a day through wp-cron. Without any cron, Pro switches off 7 days after the last check.

= Which plugins get updates from the Zavyn store? =

All four Zavyn plugins, when they are installed in `wp-content/plugins`. WordPress never updates must-use plugins, so copies in `mu-plugins` (Bedrock and older installs) are updated with Composer or by copying the new version.

= What does white-label hide, and what does it not hide? =

It hides the Zavyn name everywhere in the Zavyn admin screens: the admin menu, the Debug menu and page, the admin bar, the page header and logo link, the settings panels and their notices (the licence box is titled "Licence"), the audit log page, the security help texts, the integrity notices, the Admin Theme footer credit and version, and the first-run notice. WordPress shows plugin names from each plugin's own header, so the Plugins screen, the update screens and Zavyn Content Builder's "requires ACF" notice still say Zavyn; white-label cannot rename them. Technical PHP class names in the Debug panel tables also stay.

= Is the licence key part of an export or a handover profile? =

No. The licence key, the audit log, the users allowed to upload SVG files and the login logo and avatar images are never part of an export or a handover profile.

== Screenshots ==

1. The Zavyn settings hub with one tab per module.
2. The Zavyn Pro licence box with an active licence.
3. Export and import, and the handover profile.
4. The first-run notice with "Apply recommended hardening".
5. A white-labelled admin menu and header.
6. The Debug panel (development sites).

== Changelog ==

= 1.0.0-rc.3 =
* New: deleting the plugin removes its data (licence key, saved profiles, report settings, scheduled checks). Deactivate the licence first.
* Fixed: store updates show in Dashboard → Updates right after you activate a licence.
* Changed: the licence box and the site tools (export and import, handover, saved profiles, report emails, diagnostics) have their own "Licence and tools" tab.
* Fixed: settings switches say "On" or "Off".
* Fixed: the network handover lists sites by title.

= 1.0.0-rc.2 =
* New (Agency): hardening report emails. Turn them on to email a short plain-text status report, weekly or monthly, to up to three addresses you choose. No licence key, IP addresses, usernames or account details are included. Off by default.
* New (Agency): on a multisite network, the network handover screen lists the main site's saved handover profiles and applies the one you choose to the selected sites. Each site's audit log names the profile.
* Fixed: applying a handover profile on a single site now says "partly applied" and names the plugin when a part was skipped because its plugin is not active, instead of "applied".
* Fixed: the result message of a handover apply no longer shows again after a later action on the same page.

= 1.0.0-rc.1 =
* New (Agency): a library of saved handover profiles. Save the current settings or a profile file under a name, then apply, download or delete it. The audit log names the profile when you apply it.
* New (Agency): an Agency licence tier for agencies that hand over client sites.
* New (Pro): a read-only Site care box on the WordPress dashboard for your client: which hardening is on, the licence status, whether a WordPress update is available and the last five audit events.
* New (Agency): hide the Zavyn settings and Debug menus from the client roles you choose. The pages stay reachable by their address.
* New: the GPL-2.0 licence text ships with the plugin.
* Fixed: a partly applied handover profile no longer marks the site as fully set up.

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

Zavyn Core connects to one external service, the Zavyn licence store: an Easy Digital Downloads Software Licensing server run by the plugin author. Nothing is sent before a site owner enters a licence key, and nothing at all while no licence store address is set (the `ZAVYN_LICENSE_SERVER` constant or the `zavyn/license/server_url` filter).

* **Licence checks:** when you click Activate or Deactivate in the licence box, and once a day from the first activation attempt until you click Deactivate (also while the key is expired or invalid), core sends the licence key, the site URL and the product name to the licence store, to find out whether the licence is valid for this site.
* **Updates:** when WordPress checks for plugin updates on a site with an active licence, core sends the licence key, the site URL and each Zavyn plugin's slug and name, to get the latest version. When WordPress installs an update, core downloads the zip from the licence store with the licence key and site URL. The key never appears in a URL that WordPress stores or shows.
* WordPress adds its usual user agent to these requests, which includes the WordPress version and the site URL.

The free features never contact the licence store.
