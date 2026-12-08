# Zavyn documentation

Zavyn is a set of four WordPress plugins for sites that an agency builds and hands over to a client. Zavyn Core is
required; Zavyn Security, Zavyn Admin Theme and Zavyn Content Builder are modules that run on top of it.

These pages are for people who have installed the plugins. Items marked **Pro** need an active Zavyn Pro licence on
the site; in the code each of them is gated by `License::allows()`.

- [Getting started](getting-started.md): install, activate, the first-run notice and the licence.
- Modules:
  - [Zavyn Core](modules/core.md): the settings hub, export and import, the licence, updates, diagnostics.
  - [Zavyn Security](modules/security.md): XML-RPC, login, headers, user enumeration, SVG uploads, audit log.
  - [Zavyn Admin Theme](modules/admin-theme.md): colours, logo, avatar, footer, white-label.
  - [Zavyn Content Builder](modules/content-builder.md): flexible-content layouts on ACF or Secure Custom Fields.
- [Agency handover](agency-handover.md): white-label, licences per site, handover profiles, multisite.
- [FAQ](faq.md)

Developers: `scripts/check.sh` checks these pages. Every backticked filter, constant and option name must exist in
the plugin code, and every relative link must point to a file.
