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
but WordPress never updates must-use plugins, so these copies get no updates from the Zavyn store. Moving to regular
plugins is described in the [FAQ](faq.md#how-do-i-move-from-must-use-plugins-to-regular-plugins).

## Activate

Activate Zavyn Core and the modules on the **Plugins** screen, or with WP-CLI:

```sh
wp plugin activate zavyn-core zavyn-security zavyn-admin-theme zavyn-content-builder
```

The modules show a notice and stay off while Zavyn Core is not active. The load order does not matter. On multisite,
network-activate them if you want to use the network handover (see [Agency handover](agency-handover.md#multisite)).

## The first-run notice

After activation, administrators see a **Welcome to Zavyn.** notice on every admin screen until they click
**Apply recommended hardening** or **Dismiss**. The notice lists what Apply changes. Both choices store the
`zavyn_setup_done` option, so the notice does not come back. It is not shown while white-label (Pro) is on.

**Apply recommended hardening** asks each module to switch on its recommended options. With Zavyn Security this turns
on every security option whose default is on:

- XML-RPC hardening, Block XML-RPC pingbacks
- Disable email login: users must then log in with their username, not their email address
- Login throttle, Security headers, CSP report endpoint, User enumeration hardening, Audit log

It does not turn options off, and it does not change **Allow SVG uploads** or **Limit XML-RPC methods**.

## Settings

Everything is under the **Zavyn** admin menu, with one tab per module. The page needs the `manage_options` capability.
The last tab, **Licence and tools**, holds the licence box, settings export and import, the handover profile, saved
profiles and report emails (Agency) and support diagnostics (Pro). Each module page describes its tab:

- [Core](modules/core.md), [Security](modules/security.md), [Admin Theme](modules/admin-theme.md),
  [Content Builder](modules/content-builder.md)

## Enter a licence (Pro)

Pro features need a licence key activated for this site:

1. Make sure the site knows the licence store: the `ZAVYN_LICENSE_SERVER` constant in `wp-config.php` or the
   `zavyn/license/server_url` filter. Without a store address nothing is Pro and no licence request is sent.
2. Open **Zavyn**, enter the key in the **Zavyn Pro licence** box and click **Activate**.
3. The status line shows the result: active, grace period (with its end date), expired, site limit reached or not
   activated.

The key is never shown again; the field shows its last four characters. **Deactivate** frees the activation, for
example before moving the licence to another site. What the site sends to the store is listed in
[Core](modules/core.md#licence-and-updates-pro).

## Demo content

To see every Content Builder layout on a test site, run the demo import (in the Zavyn source repository, not in the
plugin zips) from the WordPress root of a site with Zavyn Core, Zavyn Security, Zavyn Content Builder and ACF Pro or Secure Custom Fields active:

```sh
wp eval-file <repository>/scripts/demo/import-demo.php
```

It creates a published page, **Zavyn demo**, with one block of each layout and a generated image for the image
layouts, and turns Content Builder on for pages if it is off. The Pro layouts (FAQ, Pricing table, Call to action) are
added only with an active licence (`License::allows('layout_library')`); without one the page shows a note instead.
It also applies the recommended hardening as a handover profile, so it changes the security settings like
**Apply recommended hardening** does (including **Disable email login**) and writes a `handover_applied` audit event.
Use it on test sites, not on a client's live site.

Everything it creates is marked with the `_zavyn_demo` post meta key. Running it again deletes only that content and
creates it again. If the demo page was edited after the last import, it stops and changes nothing; add the
`force` argument to replace it anyway (`wp eval-file` takes positional arguments, so it is `force`, not `--force`):

```sh
wp eval-file <repository>/scripts/demo/import-demo.php force
```
