#!/usr/bin/env bash
# Live WordPress smoke test: starts WordPress in Docker with @wordpress/env, loads all four Zavyn plugins,
# runs scripts/smoke/checks.php and the Playwright admin checks (scripts/smoke/admin.spec.mjs) against it and stops the env. Exits non-zero on any failure.
# Needs Docker, Node, Composer and PHP (with curl) on the host. --keep leaves the site running at http://localhost:8890.
# The plugins and wp-content/vendor come from a Composer install of scripts/smoke/composer.json (path repositories,
# copied, composer/installers), as on a customer site. WordPress is pinned in .wp-env.json ("core"); bump it there.
set -euo pipefail
cd "$(dirname "$0")/smoke"

log=$(mktemp)
# Quiet on success, full wp-env output on failure (Docker down, port taken, download failed).
wpenv() { npx -y @wordpress/env@12.2.0 "$@" >"$log" 2>&1 || { echo "FAIL wp-env $*"; cat "$log"; exit 1; }; }

keep=0
[[ "${1:-}" == "--keep" ]] && keep=1
cleanup() { [[ $keep -eq 1 ]] || npx -y @wordpress/env@12.2.0 stop >/dev/null 2>&1 || true; { kill "${stub:-}" && wait "${stub:-}"; } 2>/dev/null || true; rm -f "$log"; }
trap cleanup EXIT

# Stub licence server; WordPress reaches it as host.docker.internal:8899 (ZAVYN_LICENSE_SERVER in .wp-env.json).
php -S 127.0.0.1:8899 ../stub-license-server.php >/dev/null 2>&1 &
stub=$!

echo "== smoke: composer install"
# Fresh copies every run (path packages are copied, not linked). Stop first: a running env would keep mounts of
# the folders deleted here.
npx -y @wordpress/env@12.2.0 stop >/dev/null 2>&1 || true
rm -rf site && mkdir site
(cd site && COMPOSER=../composer.json composer install --no-interaction --no-progress --quiet) || { echo "FAIL composer install"; exit 1; }

echo "== smoke: start WordPress"
wpenv start
# checks-multisite.php turns the site into a network: drop its wp-config constants before the database reset.
for c in WP_ALLOW_MULTISITE MULTISITE SUBDOMAIN_INSTALL DOMAIN_CURRENT_SITE PATH_CURRENT_SITE SITE_ID_CURRENT_SITE BLOG_ID_CURRENT_SITE; do
  npx -y @wordpress/env@12.2.0 run cli wp config delete "$c" --type=constant >/dev/null 2>&1 || true
done
wpenv clean development # fresh database every run
wpenv run cli wp plugin activate zavyn-core zavyn-security zavyn-admin-theme zavyn-content-builder

echo "== smoke: checks"
php checks.php

# Admin screens in Chromium (Playwright, scripts/smoke/admin.spec.mjs). Needs the root dev dependencies
# (npx pnpm@9 install); the first run downloads Chromium (~100 MB) into the Playwright cache.
echo "== smoke: admin screens (Playwright)"
pw=../../node_modules/.bin/playwright
[[ -x $pw ]] || { echo "FAIL Playwright missing: run npx pnpm@9 install"; exit 1; }
$pw install chromium >"$log" 2>&1 || { echo "FAIL playwright install chromium"; cat "$log"; exit 1; }
# Start state the browser test expects: first-run notice not dismissed, no licence.
wpenv run cli wp eval "delete_option('zavyn_setup_done'); delete_option('zavyn_license_state'); delete_option('zavyn_license_key');"
(cd ../.. && node_modules/.bin/playwright test -c scripts/smoke/playwright.config.mjs) || { echo "FAIL Playwright admin checks (traces in scripts/smoke/.playwright/)"; exit 1; }

# Release zips (scripts/release.sh): swap each plugin folder's contents for its zip (the folders are wp-env mounts, so
# they stay), hide wp-content/vendor from core (smoke-mu.php), check, then put the Composer copies back.
echo "== smoke: release zips"
../release.sh >"$log" 2>&1 || { echo "FAIL release.sh"; cat "$log"; exit 1; }
rm -rf site/release site/composer-plugins && mkdir site/release && cp -R site/plugins site/composer-plugins
for zip in ../../dist/zavyn-*.zip; do unzip -q "$zip" -d site/release; done
swap() { for slug in zavyn-core zavyn-security zavyn-admin-theme zavyn-content-builder; do
  find "site/plugins/$slug" -mindepth 1 -delete && cp -R "$1/$slug/." "site/plugins/$slug/"; done; }
swap site/release
wpenv run cli wp option update zavyn_smoke_release 1
php checks-release.php
wpenv run cli wp option delete zavyn_smoke_release
swap site/composer-plugins

# Last, because it converts the site into a multisite network (undone at the start of the next run).
echo "== smoke: multisite"
php checks-multisite.php
