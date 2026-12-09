#!/usr/bin/env bash
# Live WordPress smoke test: starts WordPress in Docker with @wordpress/env, loads all four Zavyn plugins,
# runs scripts/smoke/checks.php and the Playwright admin checks (scripts/smoke/admin.spec.mjs) against it and stops the env. Exits non-zero on any failure.
# Needs Docker, Node, Composer and PHP (with curl) on the host. --keep leaves the site running at http://localhost:8890.
# The plugins and wp-content/vendor come from a Composer install of scripts/smoke/composer.json (path repositories,
# copied, composer/installers), as on a customer site. WordPress is pinned in .wp-env.json ("core"); bump it there.
set -euo pipefail
cd "$(dirname "$0")/smoke"

log=$(mktemp)
stublog=$(mktemp)
# Quiet on success, full wp-env output on failure (Docker down, port taken, download failed).
wpenv() { npx -y @wordpress/env@12.2.0 "$@" >"$log" 2>&1 || { echo "FAIL wp-env $*"; cat "$log"; exit 1; }; }

keep=0
[[ "${1:-}" == "--keep" ]] && keep=1
# The stub runs with worker processes, which outlive their parent: stop the workers, then the parent.
stop_stub() { [[ -n ${stub:-} ]] || return 0; pkill -P "$stub" 2>/dev/null || true; { kill "$stub" && wait "$stub"; } 2>/dev/null || true; }
cleanup() {
  local status=$?
  # A failed run shows what the stub licence server saw (requests and PHP errors).
  [[ $status -eq 0 ]] || { echo "== stub licence server log (last 40 lines)"; tail -n 40 "$stublog" 2>/dev/null || true; }
  [[ $keep -eq 1 ]] || npx -y @wordpress/env@12.2.0 stop >/dev/null 2>&1 || true
  stop_stub
  rm -f "$log" "$stublog"
}
trap cleanup EXIT

# Stub licence server; WordPress reaches it as host.docker.internal:8899 (ZAVYN_LICENSE_SERVER in .wp-env.json).
# Workers: the built-in server answers one request at a time, and WordPress (cron, update checks, the browser test)
# can call it while another request waits. Up to 3 starts, each given 10 s to answer. Only our own process counts: a
# port held by something else (an older stub with older code) fails the run here, with the stub log.
stub_up() { kill -0 "$stub" 2>/dev/null && curl -s -o /dev/null --max-time 1 "http://127.0.0.1:8899/?edd_action=check_license&license=PING"; }
# Something already answering on the port (an older stub) would answer for ours before ours fails to bind.
if curl -s -o /dev/null --max-time 1 "http://127.0.0.1:8899/"; then echo "FAIL port 8899 already answers HTTP (an older stub? lsof -iTCP:8899)"; exit 1; fi
for try in 1 2 3; do
  PHP_CLI_SERVER_WORKERS=4 php -S 127.0.0.1:8899 ../stub-license-server.php >>"$stublog" 2>&1 &
  stub=$!
  deadline=$((SECONDS + 10))
  while (( SECONDS < deadline )); do stub_up && break 2; kill -0 "$stub" 2>/dev/null || break; sleep 0.2; done
  stop_stub
  echo "stub licence server not answering (start $try of 3)"; sleep 1
done
stub_up || { echo "FAIL stub licence server did not answer on 127.0.0.1:8899 (port in use? lsof -iTCP:8899)"; exit 1; }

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
wpenv run cli rm -f wp-content/debug.log # the log outlives the database; an earlier failed run would fail this one
wpenv run cli wp plugin activate zavyn-core zavyn-security zavyn-admin-theme zavyn-content-builder
# WordPress reaches the stub through Docker's host gateway, not loopback: wait (bounded) until it does.
reach="echo is_wp_error(wp_remote_get(ZAVYN_LICENSE_SERVER . '?edd_action=check_license&license=PING', ['timeout' => 3])) ? '' : 'stub' . '-reached';" # the marker is built at run time: wp-env echoes the command
reached=0
for _ in 1 2 3 4 5; do
  npx -y @wordpress/env@12.2.0 run cli wp eval "$reach" 2>/dev/null | grep -q stub-reached && { reached=1; break; }
  sleep 2
done
[[ $reached -eq 1 ]] || { echo "FAIL WordPress cannot reach the stub licence server at host.docker.internal:8899"; exit 1; }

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
(cd ../.. && node_modules/.bin/playwright test -c scripts/smoke/playwright.config.mjs scripts/smoke/admin.spec.mjs) || { echo "FAIL Playwright admin checks (traces in scripts/smoke/.playwright/)"; exit 1; }

# Release zips (scripts/release.sh): swap each plugin folder's contents for its zip (the folders are wp-env mounts, so
# they stay), check with wp-content/vendor still present, then put the Composer copies back.
echo "== smoke: release zips"
../release.sh >"$log" 2>&1 || { echo "FAIL release.sh"; cat "$log"; exit 1; }
rm -rf site/release site/composer-plugins && mkdir site/release && cp -R site/plugins site/composer-plugins
for zip in ../../dist/zavyn-*.zip; do unzip -q "$zip" -d site/release; done
swap() { for slug in zavyn-core zavyn-security zavyn-admin-theme zavyn-content-builder; do
  find "site/plugins/$slug" -mindepth 1 -delete && cp -R "$1/$slug/." "site/plugins/$slug/"; done; }
swap site/release
php checks-release.php
swap site/composer-plugins

# Last, because it converts the site into a multisite network (undone at the start of the next run).
echo "== smoke: multisite"
php checks-multisite.php
echo "== smoke: network admin screens (Playwright)"
(cd ../.. && node_modules/.bin/playwright test -c scripts/smoke/playwright.config.mjs scripts/smoke/network.spec.mjs) || { echo "FAIL Playwright network admin checks (traces in scripts/smoke/.playwright/)"; exit 1; }
