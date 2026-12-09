# Getting started

## Requirements

- WordPress 6.0 or newer and PHP 8.1 or newer.
- Zavyn Security needs MySQL or MariaDB for its audit log (see [Security](modules/security.md#audit-log)).
- Zavyn Content Builder needs ACF Pro or Secure Custom Fields.

## Install

**From the zip files.** Upload `zavyn-core` and any of `zavyn-security`, `zavyn-admin-theme` and
`zavyn-content-builder` under **Plugins → Add New → Upload Plugin**, or unzip them into `wp-content/plugins/`. Each zip
carries its own `vendor/` autoloader, so nothing else is needed.

**With Composer.** The four packages (`zavyn/core`, `zavyn/security`, `zavyn/admin-theme`, `zavyn/content-builder`)
are of type `wordpress-plugin`. With `composer/installers` and an `installer-paths` entry for
`type:wordpress-plugin`, `composer install` puts them in `wp-content/plugins/` (Bedrock has both). Core then uses the
project autoloader. It looks for an autoloader in this order:

1. `wp-content/plugins/zavyn-core/vendor/autoload.php` (shipped in the zip)
2. `<project root>/vendor/autoload.php` (Bedrock)
3. `wp-content/vendor/autoload.php`

You can also point core at an autoloader with the `ZAVYN_VENDOR_AUTOLOAD` constant or the
`zavyn/core/autoload_candidates` filter. Without one, core shows an admin notice and does not start.

**As must-use plugins.** Core, Security and Admin Theme can still run from `wp-content/mu-plugins/` with a loader file,
but WordPress never updates must-use plugins, so these copies are updated with Composer or by copying the new
version. Moving to regular plugins is described in the [FAQ](faq.md#how-do-i-move-from-must-use-plugins-to-regular-plugins).

## Activate

Activate Zavyn Core and the modules on the **Plugins** screen, or with WP-CLI:

```sh
wp plugin activate zavyn-core zavyn-security zavyn-admin-theme zavyn-content-builder
```

The modules show a notice and stay off while Zavyn Core is not active. The load order does not matter. On multisite,
network-activate them if you want to use the network handover (see [Client handover](handover.md#multisite)).

## The first-run notice

After activation, administrators see a **Welcome to Zavyn.** notice on every admin screen until they click
**Apply recommended hardening** or **Dismiss**. The notice lists what Apply changes. Both choices store the
`zavyn_setup_done` option, so the notice does not come back. It is not shown while white-label is on.

**Apply recommended hardening** asks each module to switch on its recommended options. With Zavyn Security this turns
on every security option whose default is on:

- XML-RPC hardening, Block XML-RPC pingbacks
- Disable email login: users must then log in with their username, not their email address
- Login throttle, Security headers, CSP report endpoint, User enumeration hardening, Audit log

It does not turn options off, and it does not change **Allow SVG uploads** or **Limit XML-RPC methods**.

## Settings

Everything is under the **Zavyn** admin menu, with one tab per module. The page needs the `manage_options` capability.
The last tab, **Tools**, holds settings export and import, the handover profile, saved profiles, report emails and
support diagnostics. Each module page describes its tab:

- [Core](modules/core.md), [Security](modules/security.md), [Admin Theme](modules/admin-theme.md),
  [Content Builder](modules/content-builder.md)

## Demo content

To see every Content Builder layout on a test site, run the demo import (in the Zavyn source repository, not in the
plugin zips) from the WordPress root of a site with Zavyn Core, Zavyn Security, Zavyn Content Builder and ACF Pro or Secure Custom Fields active:

```sh
wp eval-file <repository>/scripts/demo/import-demo.php
```

It creates a published page, **Zavyn demo**, with one block of each layout except Embed (it would load a YouTube or Vimeo player) and a generated image for the image
layouts, including the layout library (FAQ, Pricing table, Call to action), and turns Content Builder on for pages if
it is off. It also applies the recommended hardening as a handover profile, so it changes the security settings like
**Apply recommended hardening** does (including **Disable email login**) and writes a `handover_applied` audit event.
Use it on test sites, not on a client's live site.

Everything it creates is marked with the `_zavyn_demo` post meta key. Running it again deletes only that content and
creates it again. If the demo page was edited after the last import, it stops and changes nothing; add the
`force` argument to replace it anyway (`wp eval-file` takes positional arguments, so it is `force`, not `--force`):

```sh
wp eval-file <repository>/scripts/demo/import-demo.php force
```
