# Agency handover

How to set up client sites the same way and hand them over: licences, settings transfer, handover profiles,
white-label and multisite.

## Licences are per site

A Zavyn Pro licence is activated for one site: the key and the activation answer are stored in that site's options
(`zavyn_license_key`, `zavyn_license_state`). Each client site needs its own activation, within the number of sites
the licence allows; when it is full, the licence box says the licence is already active on its maximum number of sites; deactivate it on another site first. On multisite, each site of the
network is activated separately. Every Pro feature checks `License::allows()` on the site where it runs.

## Settings export and import

To copy all Zavyn settings from one site to another, use **Export settings** (free) on the source site and
**Import settings** (Pro) on the target. Each module's settings go through that module's own sanitizer on the target.
The licence key, the audit log, the users allowed to upload SVG files and the logo and avatar images are never
transferred. Details: [Core](modules/core.md#settings-export-and-import).

## Handover profile

The handover profile is a smaller export for client sites: admin branding (the Admin Theme settings) and the security
settings, plus a request to apply the recommended hardening. Other modules' settings are not included, and neither are
images, SVG upload users, the licence key or the audit log.

1. On your template site, click **Export handover profile** (free) in the **Handover profile** panel.
2. On the client site, with an active licence, choose the file and click **Apply handover profile** (Pro,
   `License::allows('handover_profile')`).

Applying saves both settings through the client site's own sanitizers, turns on the recommended hardening (as the
first-run **Apply recommended hardening** does, including **Disable email login**), marks the site as set up so the
first-run notice is not shown, and writes a `handover_applied` event to the client site's audit log.

## Saved profile library (Agency)

With an Agency licence (`License::allows('agency')`), the **Handover profile** panel also keeps a library of named
profiles: save this site's current settings, or a profile file, under a name, then **Apply**, **Download** or
**Delete** any saved profile. Applying writes the same `handover_applied` audit event, with the profile name.

The library is per site: it lives on the site where you saved the profiles. To use a saved profile on a client site,
click **Download** and apply the file there with **Apply handover profile**, or to many sites with the network handover.
The network handover does not read the library itself yet (planned for Milestone 6).

## White-label

With **White-label (Pro)** on in **Zavyn → Admin theme**, the client sees your name instead of Zavyn in the admin menu,
header and panels; the Zavyn logo link, footer credit and first-run notice are hidden. It is part of the handover
profile, so a profile from a white-labelled template site turns it on. It needs an active licence on the client site
(`License::allows('white_label')`); if that licence ends, the Zavyn branding comes back. The Plugins screen and the update
screens still show the plugin names from the plugin headers. Details: [Admin Theme](modules/admin-theme.md#white-label-pro).

## Multisite

On a network, the network admin can apply one profile to many sites at once.

1. **Network-activate** the Zavyn plugins. The screen refuses to apply anything while a Zavyn plugin is active on the
   main site only, because the client sites would get settings without the plugins that use them.
2. Open **Network Admin → Settings → Handover profile**. Export the main site's profile with the link on that screen,
   or use a profile from any site.
3. Choose the profile file and the sites, or **All sites**, and click **Apply to the selected sites**. Archived, spam and
   deleted sites are not listed.

Each chosen site is switched to in turn:

- **Licence per site:** the profile is applied only if that site has its own active Pro licence
  (`License::allows('handover_profile')` on that site). Other sites are skipped and listed as "no active Pro licence".
- **Sanitizers and audit per site:** each site's own sanitizers clean the values, and each site records its own
  `handover_applied` event.
- **Partly applied sites:** a plugin that is active on some sites but not network-activated does not run in the network
  admin, so its part of the profile (Admin Theme or Security settings) cannot be applied there. The site is then listed
  as **partly applied** with the skipped plugin named, it is not counted in "applied to N sites", its own values for
  that part are left as they were, and its audit event lists the skipped part. It is not marked as set up, so its
  first-run notice still shows. A profile with the recommended hardening but no Security running counts Security as
  skipped, because only Security hardens. Network-activate the plugin and apply again.

Single sites never see this screen.
