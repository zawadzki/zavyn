=== Zavyn Core ===
Contributors: zawdam
Tags: agency, white label, handover, settings export, admin
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 8.1
Stable tag: 0.1.0

The shared core of the Zavyn suite: one settings hub, settings export and import, client handover and the Zavyn Pro licence.

== Description ==

Zavyn is a set of WordPress plugins for agencies that build and hand over client sites. Zavyn Core is the base the other plugins need: Zavyn Security, Zavyn Admin Theme and Zavyn Content Builder.

= Free =

* One **Zavyn** menu with a settings tab for each installed module.
* **First-run notice** with a one-click "Apply recommended hardening".
* **Settings export:** download every Zavyn module's settings as one JSON file.
* **Handover profile export:** download this site's admin branding and security settings as a profile.
* **Debug panel** under Tools, with the module list, feature flags and the security audit log. It only appears on development sites (`WP_ENVIRONMENT_TYPE` set to `local` or `development`).

= Zavyn Pro =

* **Settings import** from an export file. Every value goes through the module's own checks.
* **Apply handover profile:** set up a client site in one step. Applying a profile saves branding and security settings, turns on the recommended hardening (including turning off login with an email address) and records the handover in the audit log.
* **White-label** (with Zavyn Admin Theme): your own name in the menu and header, with no Zavyn logo, footer credit or first-run notice.
* **Longer audit history** (up to 200 events instead of 50) in Zavyn Security.
* **Updates from the Zavyn store** for Zavyn plugins installed as regular plugins (see the FAQ).

Pro needs a licence key, entered and activated in the **Zavyn Pro licence** box on the settings page.

== Installation ==

1. Copy `zavyn-core` (and any other Zavyn modules) into `wp-content/mu-plugins/`, and add a loader file there that requires each module's main file, core first. Composer and Bedrock installs do this for you.
2. Make a Composer autoloader available (`composer install`), or point core at one with the `ZAVYN_VENDOR_AUTOLOAD` constant.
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

Only Zavyn plugins installed in `wp-content/plugins`, which today is Zavyn Content Builder. WordPress never updates must-use plugins, so update Zavyn Core, Security and Admin Theme with Composer or by copying the new version.

= What does white-label hide, and what does it not hide? =

It hides the Zavyn name in the admin menu, the Debug menu and the admin bar, the Zavyn logo and link in the page header, the Admin Theme footer credit and version, and the first-run notice. The settings page panels (licence, export and import, handover) and their notices still say Zavyn, as do the security help texts, the integrity notices, the Debug panel contents and the plugins list.

= Is the licence key part of an export or a handover profile? =

No. The licence key, the audit log, the users allowed to upload SVG files and the login logo and avatar images are never part of an export or a handover profile.

== Screenshots ==

1. The Zavyn settings hub with one tab per module.
2. The Zavyn Pro licence box with an active licence.
3. Export and import, and the handover profile.
4. The first-run notice with "Apply recommended hardening".
5. A white-labelled admin menu and header.
6. The Debug panel with the audit log (development sites only).

== Changelog ==

= 0.1.0 =
* First release.
