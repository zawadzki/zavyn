# Changelog

All notable changes to the Zavyn plugins are documented in this file. The format is based on
[Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and the plugins use [Semantic Versioning](https://semver.org/).

The four plugins carry their own version numbers, so each release has its own heading, `## [<plugin> <version>]`.
`scripts/release.sh` refuses to build a plugin without a heading for the version in its plugin header, and copies
that section next to the zip as `dist/<plugin>-<version>-CHANGELOG.md`.

The 0.1.x versions are the first releases of the current code (Milestones 1 to 4, started on 2026-12-08). The
1.0.0-rc.1 versions are the release candidate from Milestone 5, 1.0.0-rc.2 the one from Milestone 6, 1.0.0-rc.3 the one from Milestone 7, and 1.0.0 is the first stable release (Milestone 8). The milestone of each entry is in brackets.

## [Unreleased]

## [zavyn-core 1.0.0] - 2026-12-09

First stable release. All features are now free: Free, Pro and Agency are one plugin set. Zavyn is open source under
GPL-2.0-or-later and has no licence, store or paid version (M8).

### Added

- Modules are kernel-managed units with a Modules tab to turn them on and off; dependency rules keep required modules
  on (merged from main).
- The Debug panel can run on production when the Debug module is enabled, for users who manage Zavyn;
  `ZAVYN_DEBUG_PANEL_DISABLED` turns it off everywhere (merged from main).
- `scripts/dist.sh` builds one self-contained bundle (MU plugins, loader and autoload bridge) with a signed checksum
  file; `minisign.pub` is the release key. More Polish translations (merged from main).

### Changed

- Every feature that needed a Pro or Agency licence is on for everyone: settings import, applying a handover profile,
  the saved profile library, the network handover (to every chosen site, no per-site licence), white-label, the
  simplified menu by role, the site care widget, hardening report emails and the diagnostics bundle. Stored settings
  and option names are unchanged (M8).
- Settings page: the "Licence and tools" tab is now "Tools"; no Pro, Agency or licence labels are left in the admin,
  the readme or the translations (M8).

### Removed

- The licence box, the licence key and state, the daily licence check, the connection to the licence store, the
  store update channel, the upgrade link and the Pro and Agency notices. The plugin header no longer sets an Update URI,
  so updates come the normal WordPress way. Uninstall still deletes the old licence options, cron event and update
  cache on sites that had them (M8).
- The site care widget, the report email and the diagnostics bundle no longer contain a licence status. The plugin
  makes no request to external services (M8).

### Fixed

- Site care widget and hardening report: every Security switch is listed as On or Off; switches that are off are no
  longer left out (M8).

## [zavyn-security 1.0.0] - 2026-12-09

First stable release. All features are free (M8).

### Changed

- Limit XML-RPC methods and the SVG upload switch are on by default; nobody can upload SVG files until users are
  listed. Apply recommended hardening also limits XML-RPC methods and still leaves SVG uploads alone (merged from main).
- The audit log keeps 10 to 200 events on every site (it was 50 without a Pro licence). Stored settings are
  unchanged (M8).
- No Pro labels or licence notes in the settings, the audit log page, the readme or the translations (M8).

### Removed

- The plugin header no longer sets an Update URI, so updates come the normal WordPress way (M8).

### Fixed

- The site care widget and the hardening report list every Security switch, also the ones that are off (M8).

## [zavyn-admin-theme 1.0.0] - 2026-12-09

First stable release. All features are free (M8).

### Changed

- White-label and simplified menu roles work without a licence; their settings lose the "(Pro)" and "(Agency)"
  labels and licence notes (M8).

### Removed

- The plugin header no longer sets an Update URI, so updates come the normal WordPress way (M8).

### Fixed

- Settings page: the settings box uses the width of the screen (up to 1200 px) instead of about 800 px, and fits a
  phone without page scroll (M8).

## [zavyn-content-builder 1.0.0] - 2026-12-09

First stable release. All features are free (M8).

### Added

- Two columns and masthead layouts; gallery lightbox, Swiper slider, click-to-play YouTube and Vimeo embeds and an
  accessible accordion (content-builder-ui.js, loaded only on pages that render the builder). Nothing is loaded from
  YouTube or Vimeo until the visitor clicks Play (merged from main).
- Layout registry with one ACF JSON group per layout (cloned into the builder field), a normalized blocks cache and a
  read-only REST export at `zavyn/v1/content-builder/<id>` (published, viewable and not password-protected posts,
  otherwise editors only) (merged from main).

### Changed

- The layout library (FAQ, pricing table, call to action) is in the Add block menu on every site; the field help
  loses its "(Pro)" labels (M8).

### Removed

- The plugin header no longer sets an Update URI, so updates come the normal WordPress way (M8).

### Fixed

- Accordion and FAQ answers are visible when JavaScript is off; with JavaScript they start closed and open on click as
  before (M8).

## [zavyn-core 1.0.0-rc.3] - 2026-12-09

### Added

- Deleting the plugin from the Plugins screen removes its data on every site of a network; deactivating keeps everything (the licence key and state, saved handover profiles, report settings, the setup flag, feature and module switches, both cron events and the update cache) (M7).

### Fixed

- Plugin updates from the Zavyn store show in Dashboard → Updates right after a licence is activated, instead of up to 12 hours later; deactivating removes them at once (M7).
- Settings page: the licence box, export and import, handover profile, saved profiles, report emails and diagnostics are on their own "Licence and tools" tab (hash #tools), shown once and spaced like the other tabs, instead of under every module tab (M7).
- Settings switches show "On" or "Off", following the switch, instead of "Enabled" whatever their state (M7).
- The network handover lists and reports each site by title and address (M7).

## [zavyn-security 1.0.0-rc.3] - 2026-12-09

### Added

- Deleting the plugin from the Plugins screen removes its data on every site of a network; deactivating keeps everything (its settings, the audit log with its IP addresses, and the login, XML-RPC and CSP rate-limit transients) (M7).

### Fixed

- While email login is off, the login form asks for "Username" instead of "Username or Email Address" (M7).

## [zavyn-admin-theme 1.0.0-rc.3] - 2026-12-09

### Added

- Deleting the plugin from the Plugins screen removes its data on every site of a network; deactivating keeps everything (its settings; logo and avatar images stay in the Media Library) (M7).

### Fixed

- An empty admin footer field keeps the WordPress footer text, as its help says; it no longer shows another company name. The right side reads "Zavyn Admin Theme <version>" instead of "Theme version" (hidden with white-label) (M7).
- Styles for the "On"/"Off" text next to settings switches; the default avatar switch reads "Use for every user"; spacing for the "Licence and tools" tab (M7).

## [zavyn-content-builder 1.0.0-rc.3] - 2026-12-09

### Added

- Deleting the plugin from the Plugins screen removes its data on every site of a network; deactivating keeps everything (its settings; pages and their blocks stay) (M7).
- A small front-end stylesheet and script, loaded only on pages that show the builder: accordion and FAQ answers open on click, pricing cards, the call to action box, slider arrows and image grids. Themes win over these styles; `zavyn/content_builder/front_assets` turns them off (M7).

### Fixed

- The plugin URL is set on every request, not only in wp-admin, so the plugin's files load on the site (M7).
- The Quote layout field help is English ("Quote text", "Author or source") and translatable (M7).

## [zavyn-core 1.0.0-rc.2] - 2026-12-09

### Added

- Hardening report emails (Agency, off by default): a plain-text status report sent by WP-Cron weekly or monthly to up to three addresses the site owner types in, with the privacy note on the settings screen and in the docs. No licence key, IP address, username or account data. A lost schedule is recreated, and the screen warns when WP-Cron is off, the send is missing or it is more than two periods late (M6).
- The network handover lists the main site's saved profile library (Agency on the main site) and applies a saved profile to the selected sites; each site's audit event names it (M6).
- Polish translations for the new strings (M6).

### Fixed

- Applying a handover profile file or a saved profile on a single site says "partly applied" and names the skipped plugins, instead of "applied" (M6).
- An earlier apply result no longer shows again after a later action in the other handover panel (M6).

## [zavyn-security 1.0.0-rc.2] - 2026-12-09

### Added

- `report_sent` audit event ("Hardening report emailed") with the number of recipients, never their addresses (M6).

### Changed

- The site care hardening and activity rows are served on every request, so the scheduled report can read them from WP-Cron (M6).

## [zavyn-admin-theme 1.0.0-rc.2] - 2026-12-09

### Changed

- Version bump with the other plugins; no code changes (M6).

## [zavyn-content-builder 1.0.0-rc.2] - 2026-12-09

### Changed

- Version bump with the other plugins; no code changes (M6).

## [zavyn-core 1.0.0-rc.1] - 2026-12-09

### Added

- Saved handover profile library (Agency): save the current settings or a profile file under a name, then apply, download or delete it; the audit event names the profile (M5).
- Agency tier for Pro licences bought at an agency price; the price is kept with the licence state (M5).
- Site care dashboard widget (Pro): read-only hardening, licence, WordPress update and recent activity summary for the client (M5).
- Simplified menu (Agency): users with a role listed in Admin Theme's setting do not see the Zavyn settings and Debug menus; the pages stay reachable (M5).
- LICENSE file with the GPL-2.0 text and the GPL notice in the main file (M5).

### Fixed

- A partly applied handover profile no longer marks the site as set up, and a profile with hardening but no Security running reports Security as skipped (M5).

## [zavyn-security 1.0.0-rc.1] - 2026-12-09

### Added

- Hardening and recent activity rows for the core site care dashboard widget (M5).
- The `handover_applied` audit event records the saved profile name (M5).
- LICENSE file with the GPL-2.0 text and the GPL notice in the main file (M5).

### Changed

- The report-only Content Security Policy no longer allows fonts.googleapis.com and fonts.gstatic.com (M5).

## [zavyn-admin-theme 1.0.0-rc.1] - 2026-12-09

### Added

- Simplified menu roles setting (Agency) in the white-label area (M5).
- LICENSE file with the GPL-2.0 text and the GPL notice in the main file; the SIL Open Font License texts of the bundled fonts (M5).

### Changed

- The Crimson Text and Nunito fonts are bundled (SIL Open Font License 1.1) and served from the site; the admin, login screen and admin bar no longer load Google Fonts (M5).

### Fixed

- Code samples in settings descriptions (the CSS variable names under the accent pickers) are no longer faded below 4.5:1 contrast (M5).

## [zavyn-content-builder 1.0.0-rc.1] - 2026-12-09

### Added

- LICENSE file with the GPL-2.0 text and the GPL notice in the main file (M5).

## [zavyn-core 0.1.0] - 2026-12-08

### Added

- First-run setup notice with "Apply recommended hardening", dismissible and shown once (M1).
- Settings export as JSON (free) and import (Pro); every imported value goes through the plugin's own sanitizer, and the licence key and audit log are never exported (M1).
- Zavyn Pro licensing: licence box with Activate and Deactivate, remote activation against the licence store, daily re-check with a 7-day offline grace period (M2).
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
