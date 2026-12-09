# Client handover

How to set up client sites the same way and hand them over: settings transfer, handover profiles and the saved
profile library, white-label, the site-care dashboard widget, hardening report emails, the simplified client menu and
multisite. Every feature on this page is part of the free plugins.

## Settings export and import

To copy all Zavyn settings from one site to another, use **Export settings** on the source site and **Import settings**
on the target, both on the **Tools** tab. Each module's settings go through that module's own sanitizer on the target.
The audit log, the users allowed to upload SVG files and the logo and avatar images are never transferred. Details:
[Core](modules/core.md#settings-export-and-import).

## Handover profile

The handover profile is a smaller export for client sites: admin branding (the Admin Theme settings) and the security
settings, plus a request to apply the recommended hardening. Other modules' settings are not included, and neither are
images, SVG upload users or the audit log.

1. On your template site, click **Export handover profile** in the **Handover profile** panel of the **Tools** tab.
2. On the client site, choose the file and click **Apply handover profile**.

Applying saves both settings through the client site's own sanitizers, turns on the recommended hardening (as the
first-run **Apply recommended hardening** does, including **Disable email login**), marks the site as set up so the
first-run notice is not shown, and writes a `handover_applied` event to the client site's audit log.

## Saved profile library

The **Handover profile** panel also keeps a library of named profiles: save this site's current settings, or a profile
file, under a name, then **Apply**, **Download** or **Delete** any saved profile. Applying writes the same
`handover_applied` audit event, with the profile name.

The library is per site: it lives on the site where you saved the profiles. To use a saved profile on a client site,
click **Download** and apply the file there with **Apply handover profile**. On a multisite network, the network handover
lists the main site's library, so you can apply a saved profile to many sites without a file (see [Multisite](#multisite)).

## Site-care dashboard widget

Users with `manage_options` get a read-only **Site care** box on the WordPress dashboard, meant for the client:

- **Hardening:** every Security switch, by its settings name, with On or Off.
- **WordPress updates:** whether a newer WordPress version is available, from WordPress's own cached update check.
- **Recent activity:** the last five audit log events.

The widget changes nothing and sends no request. Its title has no Zavyn name, so it suits white-labelled sites. Without
Zavyn Security, the hardening and activity parts say there is nothing to show.

## Hardening report emails

The **Hardening report emails** box on the **Tools** tab of the Zavyn settings page emails a short plain-text status
report, weekly or monthly, to up to three addresses you type in. It is off by default on every site, nothing is filled
in for you (not even the site's admin email), and only users with `manage_options` can change it. Turning it off
removes the scheduled send. The settings are kept in the `zavyn_report` option, which is not part of settings exports,
handover profiles or the diagnostics bundle. Each report sent adds a `report_sent` event to the audit log with the
number of recipients, never their addresses.

**What the report contains (privacy note):** the hardening report emails a short status summary of this site to the
addresses you choose: the site address, every Security switch with On or Off, the WordPress update status, and the
dates and types of the last five security events. It does not include IP addresses, usernames, account details or
passwords. Zavyn sends the report with WordPress's own mail function, so the mail passes through your mail provider.
Nothing is sent to Zavyn.

All recipients are in one To line, so each of them sees the other addresses. Choose them with care: a forwarded report
can reach people you did not intend.

**WP-Cron and the server cron fallback:** the report is sent by WP-Cron (`zavyn_report_send`), which runs when someone
visits the site. On a site with few visits, or with `DISABLE_WP_CRON` set, the box shows a notice when cron is turned
off, the send is not scheduled, or it is more than two periods late. Then add a server cron job that calls WordPress
cron, for example every 15 minutes:

```
*/15 * * * * wget -q -O - https://example.com/wp-cron.php?doing_wp_cron >/dev/null 2>&1
```

or, with WP-CLI on the server: `wp cron event run --due-now`. No report is sent from an admin page load.

## Simplified menu for client roles

**Simplified menu roles** in **Zavyn → Admin theme** (`simplified_menu_roles`) takes comma-separated roles that can
manage the site, for example `administrator` or a custom client-admin role with `manage_options`. Other roles never
see these menus anyway. Users with a listed role do not see the Zavyn settings menu, the Debug menu or the Debug link in
the admin bar. Listing `administrator` hides the menus from you too. The pages are hidden, not blocked: the settings stay
at `wp-admin/admin.php?page=zavyn` for anyone allowed to open them. The setting is part of the Admin Theme settings, so
it travels in handover profiles.

## White-label

With **White-label** on in **Zavyn → Admin theme**, the client sees your name instead of Zavyn in the admin menu,
header and panels; the Zavyn logo link, footer credit and first-run notice are hidden. It is part of the handover
profile, so a profile from a white-labelled template site turns it on. The Plugins screen and the update screens still
show the plugin names from the plugin headers. Details: [Admin Theme](modules/admin-theme.md#white-label).

## Multisite

On a network, the network admin can apply one profile to many sites at once.

1. **Network-activate** the Zavyn plugins. The screen refuses to apply anything while a Zavyn plugin is active on the
   main site only, because the client sites would get settings without the plugins that use them.
2. Open **Network Admin → Settings → Handover profile**. Export the main site's profile with the link on that screen,
   or use a profile from any site.
3. Choose the profile file, or a **Saved profile (main site library)**, then the sites, or **All sites**, and click
   **Apply to the selected sites**. Archived, spam and deleted sites are not listed. A saved profile is named in each
   site's `handover_applied` audit event, and a profile deleted in the meantime applies nothing.

Each chosen site is switched to in turn:

- **Sanitizers and audit per site:** each site's own sanitizers clean the values, and each site records its own
  `handover_applied` event.
- **Partly applied sites:** a plugin that is active on some sites but not network-activated does not run in the network
  admin, so its part of the profile (Admin Theme or Security settings) cannot be applied there. The site is then listed
  as **partly applied** with the skipped plugin named, it is not counted in "applied to N sites", its own values for
  that part are left as they were, and its audit event lists the skipped part. This apply does not mark it as set up, so
  a site that was not set up before still shows its first-run notice. A profile with the recommended hardening but no
  Security running counts Security as skipped, because only Security hardens. Network-activate the plugin and apply
  again.

Single sites never see this screen.
