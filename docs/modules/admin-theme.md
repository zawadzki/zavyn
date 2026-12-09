# Zavyn Admin Theme

A restyled wp-admin and login screen for client sites, tuned for ACF and the Classic Editor. Settings are on the
**Zavyn → Admin theme** tab and are stored in the `zavyn_admin_theme` option. Requires Zavyn Core.

## Settings

| Setting | Key | What it does |
|---|---|---|
| Accent colours: For dark background, For light background | `accent`, `latte_accent` | Accent colour for the dark theme (`accent`) and the light theme (`latte_accent`), exposed as CSS variables |
| Admin screen logo | `login_logo_id` | Logo on the admin and login screens |
| Default avatar | `default_avatar_id`, `default_avatar_force` | Used when a user has no avatar; with **Enabled**, used for every user |
| Admin footer text | `default_admin_footer` | Text in the admin footer (HTML is cleaned); empty keeps the WordPress footer |
| White-label (Pro) | `white_label` | Hides Zavyn branding in wp-admin (see below) |
| White-label menu name | `white_label_name` | The name shown instead of Zavyn while white-label is on (default "Site settings") |
| Simplified menu roles (Agency) | `simplified_menu_roles` | Comma-separated roles that do not see the Zavyn settings and Debug menus ([details](../agency-handover.md#simplified-menu-for-client-roles-agency)) |

**Contrast.** Buttons and switches in the accent colour keep readable text with any accent in browsers that support
CSS relative colours. Older browsers use a darkened accent that is readable with the default accent.

## White-label (Pro)

White-label is on when `License::allows('white_label')` is true and the `zavyn/white_label` filter is true; this
setting turns that filter on. The name comes from `zavyn/white_label/name`. While it is on:

- The Zavyn menu, page header, Debug menu and admin-bar entry use your name. The settings panels, integrity notices,
  Debug page and audit log help text use your name or neutral wording, and the licence box is titled "Licence".
- The Zavyn logo link, the footer credit and version, and the first-run notice are hidden.
- If the licence ends, the Zavyn branding comes back.

**Known limits:** WordPress takes plugin names from each plugin's own header, so the **Plugins** screen, the update
screens and Content Builder's "requires ACF" notice still say Zavyn. PHP class names in the Debug panel tables stay.

## Export, import and handover

The settings are part of the settings export and of the handover profile. The logo and avatar are media items that only
exist on the source site, so import and handover keep the target site's own logo and avatar.

## Fonts

The admin stylesheet uses the Crimson Text and Nunito fonts. They are bundled with the plugin (SIL Open Font License
1.1, licence texts in `assets/fonts/`) and served from your own site, so wp-admin, the login screen and the admin bar
make no request to Google Fonts or any other font host.

## Pro items

| Item | Gate |
|---|---|
| White-label | `License::allows('white_label')` |
| Simplified menu roles | `License::allows('agency')` |
