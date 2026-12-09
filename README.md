<p align="center">
  <a href="https://zawdam.dev/">
    <img alt="zawdam.dev" src="https://zawdam.dev/logo.svg?ver=1.0" height="100">
  </a>
</p>
<h1 align="center" style="margin-top:0;padding-top:0;display:block;">zavyn</h1>

Zavyn is a free, open-source set of four WordPress plugins for people who build sites and hand them over to a
client: a settings hub with export, import and handover profiles, practical security hardening, a cleaner wp-admin
that can carry your own name, and a flexible-content page builder on ACF. Every feature is in the free plugins; there
is no paid version, licence or store.

Under the hood it is a modular framework built for clean architecture and predictable behaviour: a lightweight kernel
manages the modules and their dependencies, it works with both **Bedrock (Roots)** and **vanilla WordPress**, as MU
plugins or standard plugins, and production installs need no Composer.

![The Zavyn settings hub, Security tab](docs/images/settings-security.png)

## The four plugins

| Plugin | Folder | What it does |
|---|---|---|
| **Zavyn Core** | `packages/core` | Required by the others. The kernel and one **Zavyn** settings menu with a tab per module, a Modules tab to turn modules on and off, and a Tools tab: settings export and import, handover profiles (also from a saved library, and to many sites of a multisite network), hardening report emails, a diagnostics bundle for support, a read-only Site care dashboard widget, white-label and a simplified menu for client roles, and a Debug panel (always on development sites; on production only when the Debug module is enabled, for users who manage Zavyn). |
| **Zavyn Security** | `packages/security` | XML-RPC hardening, login throttling, user enumeration protection, security headers and a CSP report endpoint, safe SVG uploads for chosen users, and an audit log of logins and blocked requests (10 to 200 events). |
| **Zavyn Admin Theme** | `packages/admin-theme` | A cleaner wp-admin for client sites: accent colours, login logo, default avatar, footer text, white-label name, self-hosted fonts. |
| **Zavyn Content Builder** | `packages/content-builder` | A flexible-content page builder on ACF Pro or Secure Custom Fields: text, two columns, masthead, media, gallery with lightbox, slider, accordion, click-to-play video embeds, FAQ (with FAQ structured data), pricing table and call to action, chosen per post type. Layouts live in a registry with one ACF JSON group per layout; normalized blocks are cached. Templates can be overridden in a theme. |

Each plugin has its own `readme.txt` (WordPress.org format) and a `README.md` for developers. User documentation is
in [docs/](docs/README.md); changes are in [CHANGELOG.md](CHANGELOG.md).

| | |
|---|---|
| ![Tools tab: export, import and handover profile](docs/images/settings-tools.png) | ![Admin theme tab](docs/images/settings-admin-theme.png) |
| ![Content builder tab](docs/images/settings-content-builder.png) | ![Audit log](docs/images/audit-log.png) |
| ![Site care dashboard widget](docs/images/site-care-widget.png) | ![Demo page with the FAQ and pricing table layouts](docs/images/demo-page.png) |

## Module system

Zavyn is built around a **kernel-driven module system** that gives explicit control over how functionality is
registered, loaded and composed. Each module is a self-contained unit that declares what it **provides** and what it
**requires**, registers itself through a manifest, and is loaded deterministically by the kernel. Modules can live in
**MU plugins** (always on, infrastructure) or **standard plugins** (optional features).

- **Manifests.** Modules are discovered through `zavyn.manifest.php` files: module identifier, module class,
  dependencies and optional tags. This resolves the load order, disables incompatible modules safely and gives a clear
  runtime view of the system.
- **Kernel.** Discovers manifests, resolves dependencies, boots modules in a predictable order and exposes lifecycle
  hooks for debugging and inspection. It runs early and needs no WordPress globals beyond the integration.
- **Lifecycle.** A module is discovered through its manifest, has its dependencies resolved, registers its hooks,
  services or settings, then exposes its features to WordPress. Nothing executes implicitly. Modules that are turned
  off on the Modules tab stay installed but do not boot; dependency rules keep required modules on.

This avoids hidden side effects during plugin load, unclear load order and tight coupling between unrelated features.

## Requirements

- WordPress 6.0 or newer (tested up to 7.2), PHP 8.1 or newer.
- Zavyn Content Builder also needs ACF Pro or Secure Custom Fields.
- Development: PHP with Composer, Node.js with pnpm 9 (`npx pnpm@9`), and Docker for the smoke test and the demo.

## Install

There are two ways to install a release:

- **One zip per plugin** (`scripts/release.sh`, below): install each zip under Plugins → Add New → Upload Plugin.
  Each zip ships its own autoloader, so no Composer is needed.
- **One self-contained bundle** (`scripts/dist.sh <version>`): `release/zavyn-bundle-X.Y.Z.zip` with a `wp-content/`
  folder. Core, Admin Theme and Security go to `mu-plugins/` with a small loader and an autoload bridge, Content
  Builder goes to `plugins/`. Unzip it and copy `wp-content/*` into your site's `wp-content/`.

### Verify a bundle before installing

Bundles are published with a SHA-256 checksum file signed with **minisign**. The public key is `minisign.pub` in this
repository; treat it as the root of trust. Download `zavyn-bundle-X.Y.Z.zip`, `zavyn-bundle-X.Y.Z.SHA256SUMS`,
`zavyn-bundle-X.Y.Z.SHA256SUMS.minisig` and `minisign.pub` from the GitHub Releases page, then:

```sh
brew install minisign                                      # macOS; apt install minisign or pacman -S minisign on Linux
minisign -Vm zavyn-bundle-X.Y.Z.SHA256SUMS -p minisign.pub # expect: Signature and comment signature verified
sha256sum -c zavyn-bundle-X.Y.Z.SHA256SUMS                 # expect: zavyn-bundle-X.Y.Z.zip: OK
unzip zavyn-bundle-X.Y.Z.zip
cp -R wp-content/* /path/to/your/wordpress/wp-content/
```

If either check fails, do not install the bundle. Always verify releases obtained from mirrors or third-party sources.

## Build

```sh
composer install          # PHPUnit and the autoloader for the packages
npx pnpm@9 install        # esbuild, TypeScript, Playwright, and the front-end libraries of the content builder
npx pnpm@9 build          # compiles assets/src into each package's assets/dist
scripts/release.sh        # one installable zip per plugin in dist/, and their SHA-256
```

`scripts/release.sh` builds `dist/<plugin>-<version>.zip` for all four plugins. Two runs give byte-identical zips. A
plugin is only built when `CHANGELOG.md` has a section for the version in its plugin header.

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
and Nunito fonts are under the SIL Open Font License 1.1 (`packages/admin-theme/assets/fonts/`). The content builder's
front-end script bundles ovee.js, Swiper and PhotoSwipe (all MIT).
