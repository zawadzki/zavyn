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

## Updates

Zavyn has no update channel or licence of its own and sends nothing to a store. Install new versions the way
WordPress installs any plugin. Must-use copies are updated with Composer or by copying the new version.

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
