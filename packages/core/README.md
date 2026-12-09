# Zavyn Core

Kernel for the Zavyn suite. The other Zavyn plugins (Security, Admin Theme, Content Builder) are modules that core loads.

## Requirements

- WordPress 6.0 or newer, PHP 8.1 or newer.
- A Composer autoloader that covers the Zavyn packages (run `composer install`).

## Install

1. **Copy the packages.** All four Zavyn packages are regular plugins. Put `zavyn-core`, and any of `zavyn-security`, `zavyn-admin-theme` and `zavyn-content-builder`, in `wp-content/plugins/`. That is where `composer install` puts them as `wordpress-plugin` packages, with `composer/installers` and an `installer-paths` entry for `type:wordpress-plugin` (Bedrock has both). `scripts/smoke/composer.json` in this repository is a working example: it installs from path repositories into `plugins/`, with `vendor/` beside it in `wp-content/`.
2. **Activate them** on the Plugins screen (or `wp plugin activate zavyn-core zavyn-security ...`). Activate Zavyn Core too: the other three show a notice and stay off without it. The load order does not matter.
3. **Make an autoloader available.** Core needs a `vendor/autoload.php` that includes the Zavyn namespaces. It looks in these places, in order:
   - `wp-content/plugins/zavyn-core/vendor/autoload.php` (the release zip ships it, so it wins)
   - `<project root>/vendor/autoload.php` (Bedrock)
   - `wp-content/vendor/autoload.php`

   The release zips need none of this (`scripts/release.sh` builds `dist/<plugin>-<version>.zip` for all four; two runs give byte-identical zips): each zip ships its own `vendor/` for its own namespace, and Security, Admin Theme and Content Builder load theirs from their main file. A store update replaces the folder together with its `vendor/`. A plain copy of the source without Composer has no autoloader: run `composer install`, or point core at one with the `ZAVYN_VENDOR_AUTOLOAD` constant or the `zavyn/core/autoload_candidates` filter. Without an autoloader, core shows an admin notice and does not start.

**Must-use plugins (Bedrock and older installs).** Core, Security and Admin Theme can still run from `wp-content/mu-plugins/` with a loader file that requires each main file, core first (Bedrock's mu-plugin autoloader does this for you). WordPress never updates must-use plugins, so these copies get **no updates from the Zavyn store**; update them with Composer or by copying the new version.

**Before you run `composer update` on a must-use site.** The packages are now of type `wordpress-plugin`, so the update moves `zavyn-core`, `zavyn-security` and `zavyn-admin-theme` out of `mu-plugins` into `plugins`. Then a hand-written loader file requires files that are gone, which is a fatal error on every request. Without a loader file (Bedrock), the plugins arrive deactivated, so Zavyn and its hardening are off until you activate them. To stay on must-use plugins, list the three packages in your root `composer.json` before updating (Bedrock path shown; use your own mu-plugins path):

```json
"extra": {
  "installer-paths": {
    "web/app/mu-plugins/{$name}/": ["zavyn/core", "zavyn/security", "zavyn/admin-theme", "type:wordpress-muplugin"]
  }
}
```

**Moving from must-use plugins.** Settings are kept, because they live in the database. Zavyn and its hardening are off from step 1 until step 3, so do it in one go:

1. Delete `zavyn-core`, `zavyn-security` and `zavyn-admin-theme` from `wp-content/mu-plugins/`, and the loader file (for example `zavyn-loader.php`). Never keep a copy in both places: the classes would load twice.
2. Copy the same packages into `wp-content/plugins/`. With Composer, remove any `installer-paths` override for them and run `composer update`, which installs them there.
3. Activate them on the Plugins screen (`wp plugin activate zavyn-core zavyn-security zavyn-admin-theme`). Store updates now reach all four.

## What it provides

- **Settings hub:** the **Zavyn** admin menu, with one tab per module. Admins with `manage_options` can open it.
- **Feature flags** (`zavyn_features` option, `zavyn/features/defaults` filter) and a module kernel with dependency checks.
- **First-run notice:** shown to admins until they dismiss it or click **Apply recommended hardening**. Apply asks each module to switch on its recommended options. With Zavyn Security, this includes **disabling login with an email address**. The notice lists what Apply changes, and options that are already on stay on.
- **Settings export and import:** at the bottom of the settings page.
- **Licence:** the Zavyn Pro licence box on the settings page. See *Pro features* below.
- **Debug panel:** under Tools, only on development sites: `WP_ENV` is `development`, `dev` or `local`, or, when `WP_ENV` is not set, `WP_DEBUG` is on.
- **Diagnostics bundle (Zavyn Pro):** a **Download diagnostics bundle** button in the **Support diagnostics** panel of the settings page, and on the Debug panel. It saves one JSON file for support: PHP, WordPress and Zavyn plugin versions, the licence status (never the key), module states, feature flags, Zavyn settings and the last 20 audit events (failed logins without the typed username). Values under secret-looking names (passwords, keys, salts, tokens, IP addresses), the stored licence key, wp-config salts, licence-key-shaped text and bare IP addresses are replaced with `[redacted]`. Needs `manage_options` and a Pro licence, and writes a `diagnostics_exported` event to the audit log. Modules can add data with the `zavyn/diagnostics/bundle` filter; it is redacted too.

## Settings export and import

- **Export (free)** downloads a JSON file with the settings of every module that has a settings tab.
- **Import (Zavyn Pro)** reads that file. Each module's settings are saved through the module's own sanitizer, so invalid values are cleaned or dropped.
- **Never transferred:** the licence key, the audit log, users allowed to upload SVG files, and the login logo and default avatar images. User and image IDs only make sense on the site they came from, so import keeps the target site's current values for these.
- **Settings that were never saved** on the source site are not in the export. Import leaves the target site's values for them unchanged.
- **Whole replacement:** import replaces each module's settings in full. There is no preview of the changes yet.

## Handover profile

For agencies that set up many client sites the same way.

- **Export handover profile (free)** downloads this site's admin branding (Admin Theme) and security settings as a profile file. It uses the same format as the settings export, limited to those two modules.
- **Apply handover profile (Zavyn Pro)** reads that file on a client site. It saves both settings through each module's sanitizer and turns on the recommended hardening, as the first-run **Apply** does. It also marks the site as set up, so the first-run notice is not shown, and writes a `handover_applied` event to the audit log.
- **Not included:** images (login logo, default avatar), users allowed to upload SVG files, the licence key, the audit log and other modules' settings.
- **Multisite (Zavyn Pro):** network-activate the Zavyn plugins, then open **Network Admin → Settings → Handover profile**. Upload one profile (export it from any site, for example with the link on that screen for the main site) and choose the sites, or **All sites**. The screen refuses to apply anything while a Zavyn plugin is active on the main site only, because the client sites would get settings without the plugins that use them. Archived, spam and deleted sites are not listed. Each chosen site is switched to in turn: the profile is applied only if **that site** has an active Pro licence, because licences are stored per site; other sites are skipped and listed. Each site's own sanitizers clean the values, and each site records its own `handover_applied` audit event. A plugin active on some client sites but not network-activated does not run in the network admin, so its part of the profile (Admin Theme or Security settings) is skipped: the site is listed as partly applied with the skipped plugin named, is not counted as applied, and its audit event lists the skipped part. Network-activate the plugin and apply again. Single sites are unchanged.

## Pro features

`Zavyn\Core\Services\License::allows($feature)` decides whether a Pro feature can be used. A feature is Pro when its default is declared as `['default' => …, 'requires_pro' => true]`. Pro is decided by the `zavyn/license/is_pro` filter.

Pro needs a licence that a licence server has activated for this site. The default server is an Easy Digital Downloads Software Licensing store:

- **Server URL:** the `ZAVYN_LICENSE_SERVER` constant or the `zavyn/license/server_url` filter. With no URL, nothing is Pro.
- **Product:** the `ZAVYN_LICENSE_ITEM_ID` constant or the `zavyn/license/item_id` filter. Without an ID, the request sends the item name `Zavyn Pro`.
- **Calls:** `License::activate($key)`, `License::check()` and `License::deactivate()`. The last answer is kept in the `zavyn_license_state` option. Changing the key ends Pro until the new key is activated.
- **Offline grace:** if the server cannot be reached, Pro continues for 7 days after the last successful check.
- **Other providers:** return any `Zavyn\Core\Services\LicenseProvider` from the `zavyn/license/provider` filter.
- **Agency tier (store setup):** `License::allows('agency')` is true on a Pro site whose store price (the EDD `price_id` of the licence, sent on every activation and daily check and kept in `zavyn_license_state`) is listed by the `zavyn/license/agency_price_ids` filter, for example `add_filter('zavyn/license/agency_price_ids', static fn(): array => [3]);` in a must-use plugin or the store build. With no IDs listed, no site is Agency. The IDs are the variable prices you create in Easy Digital Downloads.

**Admin:** the **Zavyn Pro licence** box on the settings page has the key field, **Activate** and **Deactivate**, and a status line (active, grace period with its end date, expired, site limit reached, not activated). Admins with `manage_options` can use it. The stored key is never shown again; the field placeholder shows its last four characters. When the `zavyn/pro/checkout_url` filter returns a URL and the site is not Pro, the box also shows a **Get Zavyn Pro** button. No URL is built in.

**Daily re-check:** once a licence is activated, a daily wp-cron event (`zavyn_license_check`) checks it again. Without it, Pro ends 7 days after the last check. On sites with `DISABLE_WP_CRON`, a system cron must call `wp-cron.php`.

**White-label (Pro):** `Zavyn\Core\Admin\Branding::whiteLabel()` is true when `License::allows('white_label')` and the `zavyn/white_label` filter is true. Admin Theme turns that filter on from its White-label setting; the `white_label` feature flag works too. While it is on, the menu, header, Debug menu and admin-bar node use `Branding::name()` (`zavyn/white_label/name`, default "Site settings"). So do the settings page labels, the integrity notices, the Debug page and the audit log help text; the licence box is titled "Licence", and other panel texts and errors use neutral wording. The Zavyn logo link and the first-run notice are hidden. WordPress shows plugin names from each plugin's own header, so the Plugins screen, the update screens and Zavyn Content Builder's "requires ACF" notice still say Zavyn; white-label cannot rename them. Technical PHP class names in the Debug panel tables also stay.

**Updates (Pro):** with an active licence, WordPress offers new versions of Zavyn plugins from the licence store (EDD `get_version`), with no licence key in any URL WordPress stores or prints. The package URL is a link to your own site, signed (with `AUTH_KEY`) for one plugin and valid for 10 minutes; WordPress gets a fresh one each time it reads its update list. When WordPress downloads the update, core checks the link, the plugin being updated and the licence, then fetches the zip from the store with the key and site URL, server-side. The key is only sent to download URLs on the licence server's own host. Changing `AUTH_KEY` only makes open update links fail; reload the page to get new ones. Free sites and sites without a licence server get no offer. This covers every Zavyn plugin in `wp-content/plugins` (all four packages). WordPress never updates mu-plugins, so copies installed in `mu-plugins` are updated with Composer or by copying the new version.

## Writing settings from code

Each module's settings sanitizer is attached on `init`, on every request: wp-admin, the front end, REST, wp-cron and WP-CLI. So `update_option('zavyn_security', …)` from code is checked the same way as the settings form. Code that runs before `init` (for example on `plugins_loaded`) must call `Zavyn\Core\Admin\Settings\Kernel\SettingsRegistrar::registerOptions()` first. Always write the whole array, merged with the stored one: `update_option('zavyn_security', array_merge(get_option('zavyn_security', []), ['audit_max' => 100]))`. A partial array saves every missing toggle as off, which turns that hardening off. Pro limits do not depend on this: the audit history size is clamped again when it is read, and every Pro feature checks the licence at the point of use.

## Development

From the repository root:

- `scripts/check.sh` lints changed PHP files, type-checks, builds the assets, and runs the self-tests.
- `scripts/check.sh --all` lints every PHP file.
- `scripts/check.sh --smoke` (or `scripts/smoke.sh`) also starts WordPress in Docker with `@wordpress/env`, loads all four plugins and checks the settings transfer, setup notice, SVG uploads, audit log and licence gate. Needs Docker. `scripts/smoke.sh --keep` leaves the site at http://localhost:8890 (admin / password).
