# Zavyn Security

Hardening for client sites. Settings are on the **Zavyn → Security** tab and are stored in the `zavyn_security` option.
Requires Zavyn Core.

## Settings

| Setting | Default | What it does |
|---|---|---|
| Allow SVG uploads | off | Lets the users listed under **Users allowed to upload SVG files** upload `.svg` files, cleaned on upload (see below) |
| XML-RPC hardening | on | Rate-limits XML-RPC logins and protects `system.multicall` |
| Block XML-RPC pingbacks | on | Disables the pingback methods and removes the `X-Pingback` header |
| Limit XML-RPC methods | off | Allows only `wp.*`, `jetpack.*` and `system.*` methods; may break older XML-RPC clients |
| Disable email login | on | Users log in with their username only |
| Login throttle | on | Locks logins after repeated failures (details below) |
| Security headers | on | Sends `X-Content-Type-Options`, `Referrer-Policy` and other hardening headers |
| CSP report endpoint | on | Accepts Content-Security-Policy reports at `POST /wp-json/zavyn/v1/csp-report`; reports are logged only with `WP_DEBUG`, cleaned and shortened |
| User enumeration hardening | on | Blocks `?author=N` scans, hides author archives from visitors, blocks the public `/wp/v2/users` route (also via `?rest_route=`), removes the users sitemap, and removes author names and URLs from oEmbed responses |
| Audit log | on | Records logins (`login_ok`), failed logins (`login_failed`), XML-RPC hits (`xmlrpc_hit`), blocked requests (`blocked`), applied handover profiles (`handover_applied`) and diagnostics downloads (`diagnostics_exported`) |
| Audit log size | 50 | How many events are kept: up to 50, or up to 200 with **Pro** |

**Apply recommended hardening** (first-run notice or handover profile) turns on every setting whose default is on. It
never changes **Allow SVG uploads** or **Limit XML-RPC methods**.

## Login throttle

Per IP address: a known username is locked after 8 failed logins in 10 minutes, unknown usernames and email addresses
together after 8, and every login from that address after 20 failures of any kind. Locks grow from 2 minutes up to
1 hour, and a locked login is refused even with the right password.

**Sites behind a proxy or CDN.** The throttle, the XML-RPC rate limits, the CSP report throttle and the audit log use
`REMOTE_ADDR` and do not trust forwarded headers. If your proxy does not put the visitor's address in `REMOTE_ADDR`,
all visitors share the proxy's address, and 20 failed logins from anyone lock every login, administrators included.
Return the real visitor address from the `zavyn/security/client_ip` filter, reading only the header your proxy sets and
only for requests that come from the proxy. Invalid addresses are ignored.

## SVG uploads

Every `.svg` upload is parsed and filtered against an allow-list of SVG elements and attributes. Scripts, event
handlers, `foreignObject`, animation, links and external references are removed. Files with entity declarations,
broken files and files that are not SVG are rejected, as are `.svgz` files and SVG uploads over XML-RPC.

## Audit log

**Zavyn → Audit log** (`manage_options`) lists the latest events, newest first. The page is read-only.

- **Size:** free sites keep up to 50 events. **Pro** (`License::allows('audit_history_extended')`) keeps up to 200. The
  limit is checked again when the log is read, so a lapsed licence shows 50 again.
- **Storage:** outside the settings option, in `zavyn_security_audit_seq` (a counter) and `zavyn_security_audit_ev_*`
  options used as a ring buffer. They are not autoloaded and never part of a settings export.
- **Database:** sequence numbers use MySQL's `LAST_INSERT_ID(expr)`, so the audit log needs MySQL or MariaDB.
  SQLite-backed WordPress (Playground, the SQLite plugin) is not supported and not tested.
- **Clearing:** the **Clear audit log** button on the Debug panel (development sites only).

## Pro items

| Item | Gate |
|---|---|
| Audit log size above 50 (up to 200) | `License::allows('audit_history_extended')` |

Everything else in Zavyn Security is free.
