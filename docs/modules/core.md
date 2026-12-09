# Zavyn Core

Zavyn Core is the base the other plugins need. It adds the **Zavyn** admin menu, loads the modules, and holds the
features that are shared between them.

## Settings hub

**Zavyn** in the admin menu opens one page with a tab per active module (Security, Admin theme, Content builder).
The page needs `manage_options`. Below the tabs:

| Panel | Free | Pro |
|---|---|---|
| Zavyn Pro licence | key, Activate, Deactivate, status | the same |
| Export and import | **Export settings** | **Import settings** |
| Handover profile | **Export handover profile** | **Apply handover profile**; with Agency, the saved profile library |
| Hardening report emails | a note that this is an Agency feature | with Agency: weekly or monthly report email to up to three addresses, see [Agency handover](../agency-handover.md#hardening-report-emails-agency) |
| Support diagnostics | a note that this is a Pro feature | **Download diagnostics bundle** |

## Settings export and import

- **Export settings (free)** downloads one JSON file with the settings of every module that has a settings tab.
- **Import settings (Pro, `License::allows('settings_import')`)** reads that file. Each module's settings are saved
  through that module's own sanitizer, so invalid values are cleaned or dropped. Import replaces each module's settings
  in full; there is no preview.
- **Never transferred:** the licence key, the audit log, the users allowed to upload SVG files, and the login logo and
  default avatar images. User and image IDs only make sense on the site they came from, so import keeps the target
  site's current values for these.
- Settings that were never saved on the source site are not in the export, and import leaves them unchanged.

The handover profile, a smaller export for client sites, is described in [Agency handover](../agency-handover.md).

## Licence and updates (Pro)

A feature is Pro when it is declared with `requires_pro`, and code checks it with `License::allows()`. A site is Pro
while a licence store has activated its key for this site.

- **Store address:** the `ZAVYN_LICENSE_SERVER` constant or the `zavyn/license/server_url` filter. With no address,
  nothing is Pro and no request is sent.
- **Product:** the `ZAVYN_LICENSE_ITEM_ID` constant or the `zavyn/license/item_id` filter. Without an ID the requests
  name the product `Zavyn Pro`.
- **State:** the last answer is kept in the `zavyn_license_state` option, the key in `zavyn_license_key`.
- **Daily re-check:** after the first activation attempt, the `zavyn_license_check` wp-cron event checks the licence
  once a day, until **Deactivate**, also while the key is expired or invalid.
- **Offline grace:** when the store cannot be reached, Pro continues for 7 days after the last successful check. The
  licence box shows the end date.
- **Agency tier:** an Agency licence includes Pro and turns on the Agency features (`License::allows('agency')`) once
  the key is active on the site and the licence store reports it as an Agency licence. See [Agency handover](../agency-handover.md#agency-licence).
- **Other licence services:** return a `LicenseProvider` from the `zavyn/license/provider` filter.
- **Upgrade link:** when the `zavyn/pro/checkout_url` filter returns a URL and the site is not Pro, the licence box shows
  a **Get Zavyn Pro** button. No URL is built in.

**What is sent to the store.** On Activate, Deactivate, the daily check and WordPress update checks: the licence key,
the site URL and the product name or ID (update checks also send each plugin's slug and name). When WordPress installs
an update, the zip is fetched from the store with the key and the site URL. WordPress adds its usual user agent.

**Updates (Pro, `License::allows('pro_updates')`).** With an active licence, WordPress offers new versions of all four
Zavyn plugins from the store when they are installed in `wp-content/plugins`. The package link WordPress stores is a
link to your own site, signed with `AUTH_KEY`, for one plugin, valid for 10 minutes; the licence key never appears in
it. Must-use copies get no updates (WordPress never updates must-use plugins).

**Known limit:** a site without working wp-cron (for example `DISABLE_WP_CRON` without a system cron calling
`wp-cron.php`) never re-checks the licence, so Pro ends 7 days after the last check.

## Support diagnostics (Pro)

**Download diagnostics bundle** (`License::allows('diagnostics_bundle')`, `manage_options`) saves one JSON file for
support: PHP, WordPress and Zavyn versions, the licence status (never the key), module states, feature flags, Zavyn
settings and the last 20 audit events. Values under secret-looking names (passwords, keys, salts, tokens, IP addresses),
the stored licence key, licence-key-shaped text and IP addresses are replaced with `[redacted]`. Each download writes
a `diagnostics_exported` event to the audit log. Modules can add data with the `zavyn/diagnostics/bundle` filter; it
is redacted too.

## Debug panel

**Tools → Zavyn Debug** shows the module kernel, feature flags, options and assets. It exists only on development
sites: `WP_ENV` is `development`, `dev` or `local`, or `WP_ENV` is not set and `WP_DEBUG` is on.

## Feature flags

Flags live in the `zavyn_features` option. Modules declare their defaults with the `zavyn/features/defaults` filter.
A flag alone never unlocks a Pro feature: Pro features also check `License::allows()`.

## Writing settings from code

Each module's sanitizer is attached on `init` on every request, so `update_option()` from code, WP-CLI or cron is
checked like the settings form. Always write the whole array, merged with the stored one, for example:

```php
update_option('zavyn_security', array_merge(get_option('zavyn_security', []), ['audit_max' => 100]));
```

A partial array saves every missing toggle as off. Code that runs before `init` must call
`SettingsRegistrar::registerOptions()` first.
