# FAQ

## Licences and Pro

### Does Pro keep working if the licence store is down?

Yes, for 7 days after the last successful licence check. The licence box shows the date the grace period ends.

### My site uses `DISABLE_WP_CRON`. Does Pro still work?

Only if a system cron calls `wp-cron.php`. The licence is checked again once a day by the `zavyn_license_check`
wp-cron event. Without any cron, the check never runs and Pro ends 7 days after the last check.

### What does the site send to the licence store, and when?

The licence key, the site URL and the product name or ID, when you click **Activate** or **Deactivate**, once a day after
the first activation attempt (until **Deactivate**, also for an expired or invalid key), and when WordPress checks for
updates (then also each plugin's slug and name). Updates are downloaded from the store with the key and site URL.
Nothing is sent before a key is entered, and nothing at all while no store address is set. See
[Core](modules/core.md#licence-and-updates-pro).

### Do I need one licence per site on multisite?

Yes. Licences are stored per site, so each site of a network needs its own activation. The network handover skips
sites without one. See [Agency handover](agency-handover.md#multisite).

### What happens to Pro content when a licence ends?

Saved FAQ, Pricing table and Call to action blocks keep rendering and stay editable; they are only removed from the
**Add block** menu. White-label switches off and the Zavyn branding comes back. The audit log is shown with at most 50
events again. Import, handover apply, diagnostics and store updates stop until the licence is active again.

## Install and updates

### Which plugins get updates from the Zavyn store?

All four, with an active licence, when they are installed in `wp-content/plugins`. Copies in `mu-plugins` get no
updates, because WordPress never updates must-use plugins; update those with Composer or by copying the new version.

### What does deleting a plugin remove?

Deactivating keeps all settings. Deleting a plugin from **Plugins** removes its own data on every site of a network:
Core removes the licence key and state, saved handover profiles, report settings and its scheduled checks; Security
removes its settings and the audit log (with the IP addresses in it); Admin Theme and Content Builder remove their
settings. Pages you built and images in the Media Library stay. Plugins in `mu-plugins` are never deleted this way.
Deactivate the licence in the licence box first: deleting does not free the site's activation on the store.

### How do I move from must-use plugins to regular plugins?

Settings stay, because they are stored in the database. Zavyn and its hardening are off between steps 1 and 3, so do it
in one go:

1. Delete `zavyn-core`, `zavyn-security` and `zavyn-admin-theme` and your loader file from `wp-content/mu-plugins/`.
   Never keep a copy in both places.
2. Put the same plugins in `wp-content/plugins/` (with Composer: remove any `installer-paths` override for them and run
   `composer update`).
3. Activate them: `wp plugin activate zavyn-core zavyn-security zavyn-admin-theme`.

If you want to stay on must-use plugins with Composer, list the three packages in an `installer-paths` entry for your
mu-plugins folder before you run `composer update`; otherwise the update moves them to `plugins` and a hand-written
loader file breaks the site.

### Core says "Composer autoload not found".

Core could not find an autoloader. The zip files ship one; for a copy of the source, run `composer install`, or set the
`ZAVYN_VENDOR_AUTOLOAD` constant. See [Getting started](getting-started.md#install).

## Settings, export and handover

### What is left out of a settings export or a handover profile?

The licence key, the audit log, the users allowed to upload SVG files, and the login logo and default avatar images.
A handover profile also leaves out every module except Admin Theme and Security. Settings that were never saved on the
source site are not exported, and import keeps the target site's values for them.

### Why can users no longer log in with their email address?

**Apply recommended hardening** (and a handover profile) turns on **Disable email login** together with the other default security options, so users must log in with their
username. Turn the option off on the **Security** tab if your users need email login.

## White-label

### Why does the Plugins screen still say Zavyn with white-label on?

WordPress takes plugin names from each plugin's own header, which a plugin cannot change at run time. The Plugins
screen, the update screens and Content Builder's "requires ACF" notice therefore still say Zavyn. Everything inside the
Zavyn admin screens uses your name.

## Other

### Does Zavyn contact third-party services?

Core contacts the Zavyn licence store only (see above). The Admin Theme fonts are bundled and served from your own
site. The Content Builder **Media Embed** layout loads YouTube or Vimeo players in visitors' browsers when an editor adds one.

### Does the audit log work on SQLite?

No. It needs MySQL or MariaDB. See [Security](modules/security.md#audit-log).

### My site is behind a proxy or CDN and every login is locked.

Zavyn Security uses `REMOTE_ADDR`. If the proxy does not pass the visitor's address there, all visitors share one
address. Return the real address from the `zavyn/security/client_ip` filter. See
[Security](modules/security.md#login-throttle).
