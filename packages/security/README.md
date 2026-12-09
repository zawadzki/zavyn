# Zavyn Security

Hardening module for the Zavyn suite. It needs **Zavyn Core**.

## Requirements

- PHP 8.1 or newer, and Zavyn Core.
- **MySQL or MariaDB.** The audit log takes its sequence numbers with MySQL's `LAST_INSERT_ID(expr)`. SQLite-backed WordPress, for example Playground or the SQLite plugin, is not supported. Audit events may not be recorded there (not tested).

## Options (Zavyn → Security)

| Option | Default | What it does |
|---|---|---|
| XML-RPC hardening | on | Rate-limits XML-RPC logins and protects `system.multicall` |
| Block XML-RPC pingbacks | on | Disables pingback methods and the `X-Pingback` header |
| Limit XML-RPC methods | on | Allows only `wp.*`, `jetpack.*` and `system.*` methods (may affect legacy clients) |
| Disable email login | on | Users must log in with their username, not their email address |
| Login throttle | on | Per IP address: locks a known username after 8 failed logins in 10 minutes, unknown usernames and emails together after 8, and every login after 20 failures of any kind. Locks grow from 2 minutes up to 1 hour, and also stop a correct password |
| Security headers | on | Sends common security headers |
| CSP report endpoint | on | `POST /wp-json/zavyn/v1/csp-report` (logged only with `WP_DEBUG`, fields cleaned and shortened) |
| User enumeration protection | on | Blocks `?author=N` redirects, hides author archives from visitors, blocks `/wp/v2/users` for visitors, removes the users sitemap and the author name and URL from oEmbed responses |
| SVG uploads | on (nobody until users are listed) | Lets the listed users upload `.svg` files |
| Audit log | on | Keeps the latest login, XML-RPC and blocked-request events. Read them under **Zavyn → Audit log** (any site, `manage_options`) |
| Audit log size | 50 | How many events to keep, 10 to 200 |

The first-run notice's **Apply recommended hardening** button turns on every option whose default is on, including **Disable email login**. It does not change SVG uploads.

**Sites behind a proxy or CDN:** the login throttle, the XML-RPC rate limits, the CSP report throttle and the audit log use `REMOTE_ADDR`, and do not trust forwarded headers. If your proxy does not restore the visitor's IP in `REMOTE_ADDR`, every visitor shares the proxy's IP, and 20 failed logins from anyone lock every login, admins included. Return the real visitor IP from the `zavyn/security/client_ip` filter, reading only the header your proxy sets and only when the request comes from the proxy. Invalid IPs are ignored.

## SVG uploads

Every `.svg` upload is parsed and filtered against an allow-list of SVG elements and attributes:

- Scripts, event handlers, `foreignObject`, animation, links and external references are removed.
- Files with entity declarations, broken files and files that are not SVG are rejected.
- `.svgz` files are rejected, and SVG uploads over XML-RPC are refused.

Run `php scripts/svg-sanitizer-selftest.php` from the repository root to check the sanitizer.

## Audit log storage

Events are stored outside the settings option:

- `zavyn_security_audit_seq` holds the sequence counter.
- `zavyn_security_audit_ev_{slot}` options hold the events, as a ring buffer that reuses the oldest slot.
- None of these options load on every request, and they are never included in a settings export.
- The **Clear** button in the Debug panel deletes them (development sites only; the Audit log page is read-only).
