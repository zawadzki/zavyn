# Zavyn documentation

Zavyn is a free, open-source set of four WordPress plugins for sites that you build and hand over to a client. Zavyn
Core is required; Zavyn Security, Zavyn Admin Theme and Zavyn Content Builder are modules that run on top of it. Every
feature is included; there is no paid version or licence.

These pages are for people who have installed the plugins. Developers start with the [README](../README.md) in the
repository root.

- [Getting started](getting-started.md): install, activate, the first-run notice and the demo content.
- Modules:
  - [Zavyn Core](modules/core.md): the settings hub, export and import, diagnostics, the Debug panel, updates.
  - [Zavyn Security](modules/security.md): XML-RPC, login, headers, user enumeration, SVG uploads, audit log.
  - [Zavyn Admin Theme](modules/admin-theme.md): colours, logo, avatar, footer, white-label.
  - [Zavyn Content Builder](modules/content-builder.md): flexible-content layouts on ACF or Secure Custom Fields.
- [Client handover](handover.md): white-label, handover profiles, the saved library, multisite, site care and
  report emails.
- [FAQ](faq.md)

Developers: `scripts/check.sh` checks these pages. Every backticked filter, constant and option name must exist in
the plugin code, every relative link must point to a file, and no page may describe a paid tier or a licence.
