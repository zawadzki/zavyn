#!/usr/bin/env bash
# One-command demo: a local WordPress (Docker, @wordpress/env, http://localhost:8891) with the four release zips
# (scripts/release.sh, built from this tree) and the demo page (scripts/demo/import-demo.php). Needs Docker, Node,
# Composer and PHP on the host.
#
#   scripts/demo.sh start single|network   fresh site (every start resets the database)
#   scripts/demo.sh status                 URL and whether WordPress runs
#   scripts/demo.sh stop                   stops WordPress
#
# network = a multisite network with two client sites. Mail is never sent: it is written to scripts/demo/mail/.
set -euo pipefail
cd "$(dirname "$0")/demo"

URL=http://localhost:8891
PLUGINS="zavyn-core zavyn-security zavyn-admin-theme zavyn-content-builder"
export NPM_CONFIG_UPDATE_NOTIFIER=false
log=$(mktemp)
trap 'rm -f "$log"' EXIT

fail() { echo "FAIL $*" >&2; exit 1; }
# Quiet on success, full output on failure.
wpenv() { npx -y @wordpress/env@12.2.0 "$@" >"$log" 2>&1 || { cat "$log" >&2; fail "wp-env $*"; }; }
wp() { wpenv run cli wp "$@"; }
# What a wp eval prints between the markers (wp-env adds status lines around it).
wp_echo() { wp eval "echo '[[', $1, ']]';" "${@:2}"; grep -v "^ℹ" "$log" | sed -n 's/^[^[]*\[\[\([^]]*\)\]\].*/\1/p' | head -n1; }

start() {
  local mode=$1
  [[ $mode =~ ^(single|network)$ ]] || fail "unknown mode '$mode' (single or network)"

  echo "== build the release zips"
  ../release.sh >"$log" 2>&1 || { cat "$log" >&2; fail "scripts/release.sh"; }
  rm -rf zips && mkdir zips
  for slug in $PLUGINS; do
    zip=$(ls ../../dist/"$slug"-*.zip 2>/dev/null | head -n1)
    [[ -n $zip ]] || fail "dist/$slug-<version>.zip missing after scripts/release.sh"
    cp "$zip" zips/
  done

  echo "== start WordPress (fresh database)"
  mkdir -p mail
  wpenv start
  # A network demo leaves multisite constants in wp-config: drop them before the database reset.
  for c in WP_ALLOW_MULTISITE MULTISITE SUBDOMAIN_INSTALL DOMAIN_CURRENT_SITE PATH_CURRENT_SITE SITE_ID_CURRENT_SITE BLOG_ID_CURRENT_SITE; do
    npx -y @wordpress/env@12.2.0 run cli wp config delete "$c" --type=constant >/dev/null 2>&1 || true
  done
  wpenv clean development
  wpenv run cli cp wp-content/zavyn-demo/htaccess-single .htaccess # a network demo left its rules
  wpenv run cli rm -f wp-content/debug.log
  rm -f mail/*.txt

  echo "== install the zips"
  for zip in zips/*.zip; do wp plugin install "wp-content/zavyn-demo/$zip" --force --activate; done
  # Content Builder needs ACF (Secure Custom Fields, from .wp-env.json); activate it here rather than rely on wp-env.
  wp plugin activate secure-custom-fields
  for slug in $PLUGINS secure-custom-fields; do
    npx -y @wordpress/env@12.2.0 run cli wp plugin is-active "$slug" >/dev/null 2>&1 || fail "$slug is not active after install"
  done

  echo "== demo content"
  wp eval-file wp-content/zavyn-demo/import-demo.php

  if [[ $mode == network ]]; then
    echo "== multisite network"
    wp core multisite-convert --title="Zavyn demo network"
    wp plugin activate --network $PLUGINS secure-custom-fields
    wp site create --slug=client-a --title="Client A"
    wp site create --slug=client-b --title="Client B"
    # Subdirectory sites need the network rewrite rules, or /client-a/wp-admin/ loops on itself.
    wpenv run cli cp wp-content/zavyn-demo/htaccess-network .htaccess
    for site in client-a client-b; do
      code=$(curl -s -o /dev/null -w "%{http_code}" "$URL/$site/wp-login.php")
      [[ $code == 200 ]] || fail "$URL/$site/wp-login.php answered HTTP $code, expected 200"
    done
    for site in client-a client-b; do wp eval-file wp-content/zavyn-demo/import-demo.php --url="$URL/$site/"; done
    # One profile in the main site's library, so the network handover screen offers it (T-55). Not applied: that is the demo.
    wp eval "Zavyn\\Core\\Admin\\Settings\\Store\\HandoverLibrary::save('Client handover', ['zavyn_export' => 1, 'profile' => 'handover', 'hardening' => 'recommended', 'options' => ['zavyn_admin_theme' => ['default_admin_footer' => 'Site cared for by Demo Agency']]]);"
    lib=$(wp_echo 'implode(",", array_column(Zavyn\Core\Admin\Settings\Store\NetworkHandover::library(), "name"))' --url="$URL/client-a/")
    [[ $lib == "Client handover" ]] || fail "the network handover screen would list '$lib', expected the main site profile 'Client handover'"
    got=$(wp_echo 'count(array_filter(array_keys((array) get_site_option("active_sitewide_plugins", [])), fn($f) => str_starts_with($f, "zavyn-")))')
    [[ $got == 4 ]] || fail "$got Zavyn plugins are network-activated, expected 4"
  fi

  echo
  echo "Zavyn demo ($mode) is running."
  echo "  Site:   $URL/"
  echo "  Admin:  $URL/wp-admin/$([[ $mode == network ]] && echo 'network/')   user admin, password password"
  echo "  Mail:   scripts/demo/mail/ (nothing is sent)"
  echo "  Stop:   scripts/demo.sh stop"
}

status() {
  if curl -s -o /dev/null --max-time 3 "$URL/"; then
    echo "WordPress: running at $URL/"
  else
    echo "WordPress: not running"
  fi
}

# One run at a time: two starts (or a start and a stop) on the same env reset each other mid-way.
if [[ ${1:-} == start || ${1:-} == stop ]]; then
  mkdir .lock 2>/dev/null || fail "another scripts/demo.sh start or stop is running (if not, remove scripts/demo/.lock)"
  trap 'rm -f "$log"; rmdir .lock' EXIT
fi

case "${1:-}" in
  start) start "${2:-}" ;;
  status) status ;;
  stop) npx -y @wordpress/env@12.2.0 stop >/dev/null 2>&1 || true; echo "Zavyn demo stopped." ;;
  *) echo "Usage: scripts/demo.sh start single|network | status | stop" >&2; exit 2 ;;
esac
