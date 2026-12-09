# Zavyn

Zavyn is a free, open-source set of four WordPress plugins for people who build sites and hand them over to a
client: a settings hub with export, import and handover profiles, practical security hardening, a cleaner wp-admin
that can carry your own name, and a flexible-content page builder on ACF. Every feature is in the free plugins; there
is no paid version, licence or store.

![The Zavyn settings hub, Security tab](docs/images/settings-security.png)

## The four plugins

| Plugin | Folder | What it does |
|---|---|---|
| **Zavyn Core** | `packages/core` | Required by the others. One **Zavyn** settings menu with a tab per module and a Tools tab: settings export and import, handover profiles (also from a saved library, and to many sites of a multisite network), hardening report emails, a diagnostics bundle for support, a read-only Site care dashboard widget, white-label and a simplified menu for client roles, and a Debug panel on development sites. |
| **Zavyn Security** | `packages/security` | XML-RPC hardening, login throttling, user enumeration protection, security headers and a CSP report endpoint, safe SVG uploads for chosen users, and an audit log of logins and blocked requests (10 to 200 events). |
| **Zavyn Admin Theme** | `packages/admin-theme` | A cleaner wp-admin for client sites: accent colours, login logo, default avatar, footer text, white-label name, self-hosted fonts. |
| **Zavyn Content Builder** | `packages/content-builder` | A flexible-content page builder on ACF Pro or Secure Custom Fields: text, media, slider, accordion, embeds, FAQ (with FAQ structured data), pricing table and call to action, chosen per post type. Templates can be overridden in a theme. |

Each plugin has its own `readme.txt` (WordPress.org format) and a `README.md` for developers. User documentation is
in [docs/](docs/README.md); changes are in [CHANGELOG.md](CHANGELOG.md).

| | |
|---|---|
| ![Tools tab: export, import and handover profile](docs/images/settings-tools.png) | ![Admin theme tab](docs/images/settings-admin-theme.png) |
| ![Content builder tab](docs/images/settings-content-builder.png) | ![Audit log](docs/images/audit-log.png) |
| ![Site care dashboard widget](docs/images/site-care-widget.png) | ![Demo page with the FAQ and pricing table layouts](docs/images/demo-page.png) |

## Requirements

- WordPress 6.0 or newer (tested up to 7.2), PHP 8.1 or newer.
- Zavyn Content Builder also needs ACF Pro or Secure Custom Fields.
- Development: PHP with Composer, Node.js with pnpm 9 (`npx pnpm@9`), and Docker for the smoke test and the demo.

## Build

```sh
composer install          # PHPUnit and the autoloader for the packages
npx pnpm@9 install        # esbuild, TypeScript, Playwright
npx pnpm@9 build          # compiles assets/src into each package's assets/dist
scripts/release.sh        # one installable zip per plugin in dist/, and their SHA-256
```

`scripts/release.sh` builds `dist/<plugin>-<version>.zip` for all four plugins. Each zip ships its own Composer
autoloader, so a site needs no Composer to install it. Two runs give byte-identical zips. A plugin is only built when
`CHANGELOG.md` has a section for the version in its plugin header.

## Test

```sh
scripts/check.sh                       # quick gate: php -l on changed files, tsc, build, self-tests, PHPUnit, readme and docs checks, reproducible zips
scripts/check.sh --all --php81 --smoke # full gate: every PHP file, PHP 8.1 in Docker, and the live WordPress smoke test
```

- **Self-tests** (`scripts/*-selftest.php`) are plain PHP scripts with assertions, for example the SVG sanitizer,
  uninstall, the handover profile and the privacy guard (no outbound calls).
- **PHPUnit** unit tests are in `tests/unit`.
- **Smoke test** (`scripts/smoke.sh`) starts WordPress in Docker with `@wordpress/env`, installs the four plugins
  through Composer, runs `scripts/smoke/checks.php` and Playwright browser checks (with accessibility checks), then
  repeats on the release zips and on a multisite network. `scripts/smoke.sh --keep` leaves the site running at
  http://localhost:8890.

## Demo

```sh
scripts/demo.sh start single    # one site at http://localhost:8891 with the four zips and a demo page
scripts/demo.sh start network   # the same as a multisite network with two client sites
scripts/demo.sh status
scripts/demo.sh stop
```

Every start resets the database. Log in with `admin` / `password`. Mail is never sent; it is written to
`scripts/demo/mail/`.

## Contributing and security

See [CONTRIBUTING.md](CONTRIBUTING.md). Please report vulnerabilities privately as described in
[SECURITY.md](SECURITY.md), not in a public issue.

## Licence

GPL-2.0-or-later. Copyright Zawdam. The full licence text is in each plugin's `LICENSE` file. The bundled Crimson Text
and Nunito fonts are under the SIL Open Font License 1.1 (`packages/admin-theme/assets/fonts/`).
