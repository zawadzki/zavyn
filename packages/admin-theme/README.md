# Zavyn Admin Theme

Restyles WP Admin for the Zavyn suite. It is tuned for ACF and the Classic Editor, and it needs **Zavyn Core**.

## Requirements

PHP 8.1 or newer, and Zavyn Core.

## Options (Zavyn → Admin theme)

- **Accent colours** for light and dark backgrounds, exposed as CSS variables.
- **Login screen logo.**
- **Default avatar**, optionally forced for every user.
- **Custom admin footer text.**
- **White-label (Zavyn Pro):** hides Zavyn branding in wp-admin. The menu and the header show your own name (default "Site settings"). The Zavyn logo link, the footer credit and version, and the first-run notice are removed. Off by default. It only works while a Pro licence is active, and the branding comes back if the licence lapses. The setting is part of the handover profile.

## Export and import

These options are included in the Zavyn settings export. The logo and avatar are attachments that only exist on the source site, so import keeps the target site's current logo and avatar.
