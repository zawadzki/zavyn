# Zavyn Core

Kernel for the Zavyn suite. The other Zavyn plugins (Security, Admin Theme, Content Builder) are modules that core loads.

## Requirements

- WordPress 6.0 or newer, PHP 8.1 or newer.
- Installed as a must-use plugin (`wp-content/mu-plugins/zavyn-core`), or through Composer as `zavyn/core` (`wordpress-muplugin`).

## What it provides

- **Settings hub:** the **Zavyn** admin menu, with one tab per module. Admins with `manage_options` can open it.
- **Feature flags** (`zavyn_features` option, `zavyn/features/defaults` filter) and a module kernel with dependency checks.
- **First-run notice:** shown to admins until they dismiss it or click **Apply recommended hardening**. Apply asks each module to switch on its recommended options. With Zavyn Security, this includes **disabling login with an email address**. The notice lists what Apply changes, and options that are already on stay on.
- **Settings export and import:** at the bottom of the settings page.
- **Licence key:** stored in the `zavyn_license_key` option. See *Pro features* below.
- **Debug panel:** under Tools.

## Settings export and import

- **Export (free)** downloads a JSON file with the settings of every module that has a settings tab.
- **Import (Zavyn Pro)** reads that file. Each module's settings are saved through the module's own sanitizer, so invalid values are cleaned or dropped.
- **Never transferred:** the licence key, the audit log, users allowed to upload SVG files, and the login logo and default avatar images. User and image IDs only make sense on the site they came from, so import keeps the target site's current values for these.
- **Settings that were never saved** on the source site are not in the export. Import leaves the target site's values for them unchanged.
- **Whole replacement:** import replaces each module's settings in full. There is no preview of the changes yet.

## Pro features

`Zavyn\Core\Services\License::allows($feature)` decides whether a Pro feature can be used. A feature is Pro when its default is declared as `['default' => …, 'requires_pro' => true]`. Pro is decided by the `zavyn/license/is_pro` filter.

> The licence check is local only for now: any well-formed key enables Pro. Remote activation is planned.

## Development

From the repository root:

- `scripts/check.sh` lints changed PHP files, type-checks, builds the assets, and runs the self-tests.
- `scripts/check.sh --all` lints every PHP file.
