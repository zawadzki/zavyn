# Changelog

All notable changes to the Zavyn plugins are documented in this file. The format is based on
[Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and the plugins use [Semantic Versioning](https://semver.org/).

The four plugins carry their own version numbers, so each release has its own heading, `## [<plugin> <version>]`.
`scripts/release.sh` refuses to build a plugin without a heading for the version in its plugin header, and copies
that section next to the zip as `dist/<plugin>-<version>-CHANGELOG.md`.

The versions below are the first releases of the current code. They include the work of Milestones 1 to 3 and of
Milestone 4 so far, all of which started on 2026-12-08 (first commit of each milestone). The milestone of each entry
is in brackets.

## [Unreleased]

### Added

- All four plugins: a LICENSE file with the GPL-2.0 text and the GPL notice in the main file; the release zips ship it (M5).

### Changed

- zavyn-admin-theme: the Crimson Text and Nunito fonts are bundled (SIL Open Font License 1.1) and served from the site; the admin, login screen and admin bar no longer load Google Fonts (M5).
- zavyn-security: the report-only Content Security Policy no longer allows fonts.googleapis.com and fonts.gstatic.com (M5).

### Fixed

- zavyn-admin-theme: code samples in settings descriptions (the CSS variable names under the accent pickers) are no longer faded below 4.5:1 contrast (M5).
- zavyn-core: a partly applied handover profile no longer marks the site as set up, and a profile with hardening but no Security running reports Security as skipped (M5).

## [zavyn-core 0.1.0] - 2026-12-08

### Added

- First-run setup notice with "Apply recommended hardening", dismissible and shown once (M1).
- Settings export as JSON (free) and import (Pro); every imported value goes through the plugin's own sanitizer, and the licence key and audit log are never exported (M1).
- Zavyn Pro licensing: licence box with Activate and Deactivate, remote activation against an EDD Software Licensing store, daily re-check with a 7-day offline grace period (M2).
- Pro updates from the licence store for all four plugins, with no licence key in any URL WordPress stores or prints (M2, M3).
- Handover profile for agencies: export branding and hardening, apply them to a client site in one step (Pro) (M2).
- White-label (Pro): hides Zavyn branding in menus, headers, notices, panels and the admin footer (M2, M3).
- Pro upgrade link, shown only when a checkout URL is configured (M2).
- Support diagnostics bundle (Pro): one JSON download with versions, modules, flags and settings, with secrets and IP addresses redacted (M3).
- Multisite: apply one handover profile to chosen sites, or all, from the network admin; each site's own licence and sanitizers apply (M3).
- Release zips for all four plugins, each with its own `vendor/`, built reproducibly by `scripts/release.sh` (M4).

### Changed

- All four plugins install as regular plugins in `wp-content/plugins/`; must-use installs still work but get no store updates (M3).
- Core loads the autoloader shipped in its own folder first (M4).
- The readme lists the external service (the licence store and what is sent) and the GPL-2.0-or-later licence (M4).
- Accessibility: settings row labels are tied to their fields, and the import and handover file fields have labels (M4).

### Fixed

- Settings written outside wp-admin (WP-CLI, code) now go through the plugin sanitizers (M3).
- Network handover lists a site as partly applied, naming the skipped plugin, when a plugin is not network-activated, instead of counting it as applied (M4).

## [zavyn-security 0.1.1] - 2026-12-08

### Added

- Audit log page for administrators on every environment; Pro keeps more than 50 events (M1, M2).
- Handover, diagnostics and login events in the audit log, including the parts of a handover that were skipped (M2, M3, M4).

### Fixed

- Login lockouts never stopped a correct password; they do now, with a per-IP cap across usernames (M2).
- XML-RPC rate limits and CSP reports use the configured client IP rule, so sites behind a proxy no longer share one bucket (M3).

### Changed

- The readme states the GPL-2.0-or-later licence and that the plugin itself contacts no external service (M4).

### Security

- SVG uploads are cleaned with a DOM allow-list sanitizer over the whole file; `.svgz` is rejected (M1).
- The audit log moved to its own append-only storage, so saving settings can no longer drop events (M1).
- Fixed nonce action for the user search; CSP report fields are sanitized and length-limited before logging (M1).
- User enumeration protection covers the REST users route case-insensitively, `?rest_route=`, the users sitemap and oEmbed author fields (M1, M2).
- Length caps on the user and URI fields of audit events (M2).

## [zavyn-admin-theme 0.1.2] - 2026-12-08

### Added

- Admin branding (footer text, accent colours, white-label) is part of the handover profile; images stay per site (M2).
- White-label support for the admin footer and headers (Pro) (M2, M3).

### Changed

- Ships as a regular plugin with its own autoloader in the release zip (M3, M4).
- The readme states the GPL-2.0-or-later licence and discloses the Google Fonts the admin stylesheet loads (M4).
- Accessibility: text, buttons and switches meet WCAG contrast (4.5:1 for text, 3:1 for switches); accent-coloured buttons and switches keep it with any custom accent in current browsers (CSS relative colours), and with the default accent everywhere, and field labels inside Content Builder layouts stay readable by screen readers (M4).

### Fixed

- The light-theme accent picker was labelled "For dark background"; it now says "For light background" (M4).

## [zavyn-content-builder 0.1.0] - 2026-12-08

### Added

- Layout library (Pro): FAQ with FAQPage structured data, pricing table and call to action (M3).

### Changed

- The readme states the GPL-2.0-or-later licence and lists the YouTube and Vimeo players the Embed layout loads in visitors' browsers (M4).

### Fixed

- Blocks saved with a Pro layout keep rendering and stay editable after the licence ends (M3).
- Unticking a layout for a post type no longer deletes saved blocks of that layout on the next save; the layout is only removed from the Add block menu (M4).
