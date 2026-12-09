=== Zavyn Security ===
Contributors: zawdam
Tags: security, hardening, xml-rpc, svg, audit log
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 8.1
Stable tag: 1.0.0
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Practical WordPress hardening for client sites: XML-RPC, login throttling, user enumeration, security headers, safe SVG uploads and an audit log.

== Description ==

Zavyn Security is a module of the free, open-source Zavyn suite and needs Zavyn Core. Every option is a switch on the **Zavyn → Security** tab, and the first-run notice can turn on the recommended set in one click.

* **XML-RPC hardening:** login rate limits, `system.multicall` protection, pingbacks off, and an optional method allow-list.
* **Login:** login throttling per username and per IP address, and an option to turn off login with an email address.
* **User enumeration protection:** blocks `?author=N` scans, author archives for visitors, the public users REST route and the users sitemap, and removes author names from oEmbed responses.
* **Security headers** and a CSP report endpoint.
* **Safe SVG uploads** for the users you choose. Every file is cleaned against an allow-list; scripts, event handlers and external references are removed, and unsafe files are rejected.
* **Audit log** of logins, XML-RPC calls and blocked requests: the last 50 events by default, up to 200. Read it under **Zavyn → Audit log** on any site.
* The security settings are part of the **handover profile** (see Zavyn Core).
* The hardening and recent activity rows of the **Site care** dashboard widget (see Zavyn Core).

== Installation ==

1. Install Zavyn Core first.
2. Upload `zavyn-security` to `wp-content/plugins/` and activate it. Sites that run it as a must-use plugin: see "Moving from must-use plugins" in Zavyn Core's README.
3. Open **Zavyn → Security**, or use "Apply recommended hardening" in the first-run notice.

== Frequently Asked Questions ==

= Which database does it need? =

MySQL or MariaDB. The audit log uses MySQL's `LAST_INSERT_ID(expr)`, so SQLite-backed sites are not supported.

= Will "Apply recommended hardening" lock anyone out? =

It turns off login with an email address, so users must log in with their username. It leaves SVG uploads as they are, and options that are already on stay on.

= My site is behind a proxy or CDN. Is the login throttle safe? =

Only if WordPress sees each visitor's own IP. If every request arrives with the proxy's IP, 20 failed logins from anyone lock every login, admins included. Make your proxy restore the visitor IP, or return it from the `zavyn/security/client_ip` filter.

= How is it updated? =

Like any other WordPress plugin installed in `wp-content/plugins`. WordPress never updates must-use plugins, so a copy in `mu-plugins` is updated with Composer or by copying the new version.

= Is the audit log exported? =

No. Audit events never leave the site, in a settings export or a handover profile.

== Screenshots ==

1. The Security tab with the hardening switches.
2. The Zavyn → Audit log page.
3. Choosing the users who may upload SVG files.

== Changelog ==

= 1.0.0 =
* All features are free: the audit log keeps 10 to 200 events on every site.
* Fixed: the site care widget and the hardening report list every switch, also the ones that are off.

= 1.0.0-rc.3 =
* New: deleting the plugin removes its settings and the audit log.
* Fixed: the login form asks for "Username" while email login is off.

= 1.0.0-rc.2 =
* New: a "Hardening report emailed" audit log event when Zavyn Core sends a hardening report. It records how many people got the report, never their addresses.
* Changed: the hardening and recent activity rows for the Site care box are also available to the scheduled report, which runs outside the admin screens.

= 1.0.0-rc.1 =
* New: hardening and recent activity rows for the Site care dashboard box in Zavyn Core.
* New: the "Handover profile applied" audit event records the name of the saved profile.
* New: the GPL-2.0 licence text ships with the plugin.
* Changed: the report-only Content Security Policy no longer allows Google Fonts, which the admin theme no longer loads.

= 0.1.1 =
* DOM allow-list SVG sanitizer, audit log stored outside the settings option, case-insensitive users REST block, longer audit history.

== Upgrade Notice ==

= 1.0.0 =
First stable release. Every feature is free: the licence box is gone and nothing needs to be activated. Settings are kept.

= 1.0.0-rc.3 =
Third release candidate for 1.0.0. Test it on a staging site first.

= 1.0.0-rc.2 =
Second release candidate for 1.0.0. Test it on a staging site first.

= 1.0.0-rc.1 =
Release candidate for 1.0.0. Test it on a staging site first.

= 0.1.1 =
First release.

== External services ==

This plugin makes no request to any external service. The Content-Security-Policy report endpoint only receives reports that visitors' browsers send to your own site.
