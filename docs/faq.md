# FAQ

## About Zavyn

### Is there a paid version?

No. Every feature of the four plugins is free, and the code is open source under GPL-2.0-or-later. There is no
licence, store or upgrade.

### I had a paid Zavyn licence before. What changes?

Nothing to do. Every feature is now on for every site, and your settings stay as they are. The licence settings are
gone, and the site no longer contacts the licence store. When you delete Zavyn Core, its uninstall still removes the old
licence options and the daily licence check.

## Install and updates

### How are the plugins updated?

Like any other WordPress plugin installed in `wp-content/plugins`. Copies in `mu-plugins` get no updates, because
WordPress never updates must-use plugins; update those with Composer or by copying the new version.

### What does deleting a plugin remove?

Deactivating keeps all settings. Deleting a plugin from **Plugins** removes its own data on every site of a network:
Core removes saved handover profiles, report settings and its scheduled events; Security removes its settings and the
audit log (with the IP addresses in it); Admin Theme and Content Builder remove their settings. Pages you built and
images in the Media Library stay. Plugins in `mu-plugins` are never deleted this way.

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

The audit log, the users allowed to upload SVG files, and the login logo and default avatar images. A handover
profile also leaves out every module except Admin Theme and Security. Settings that were never saved on the source
site are not exported, and import keeps the target site's values for them.

### Why can users no longer log in with their email address?

**Apply recommended hardening** (and a handover profile) turns on **Disable email login** together with the other
default security options, so users must log in with their username. Turn the option off on the **Security** tab if
your users need email login.

## White-label

### Why does the Plugins screen still say Zavyn with white-label on?

WordPress takes plugin names from each plugin's own header, which a plugin cannot change at run time. The Plugins
screen, the update screens and Content Builder's "requires ACF" notice therefore still say Zavyn. Everything inside the
Zavyn admin screens uses your name.

## Privacy

### Does Zavyn contact third-party services?

No plugin makes a request to an external service on its own: there is no licence check, update server or usage data.
The Admin Theme fonts are bundled and served from your own site. The Content Builder **Media Embed** layout loads
YouTube (privacy-enhanced mode) or Vimeo players in visitors' browsers, only where an editor adds one. The hardening
report email is sent with WordPress's own mail function to the addresses you enter. Each plugin's readme lists this
under External services.

## Other

### Does the audit log work on SQLite?

No. It needs MySQL or MariaDB. See [Security](modules/security.md#audit-log).

### My site is behind a proxy or CDN and every login is locked.

Zavyn Security uses `REMOTE_ADDR`. If the proxy does not pass the visitor's address there, all visitors share one
address. Return the real address from the `zavyn/security/client_ip` filter. See
[Security](modules/security.md#login-throttle).
