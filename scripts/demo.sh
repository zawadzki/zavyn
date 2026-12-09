#!/usr/bin/env bash
# One-command demo: a local WordPress (Docker, @wordpress/env, http://localhost:8891) with the four release zips
# (scripts/release.sh, built from this tree), the demo page (scripts/demo/import-demo.php) and the stub licence
# server (scripts/stub-license-server.php on 127.0.0.1:8898). Needs Docker, Node, Composer and PHP on the host.
#
#   scripts/demo.sh start free|pro|agency|network   fresh site at that tier (every start resets the database)
#   scripts/demo.sh status                          URL, stub and tier
#   scripts/demo.sh stop                            stops WordPress and the stub
#
# Tiers change only demo state: the licence key the stub accepts (Pro DEMO-PRO1-..., Agency DEMO-AGCY-..., sold by the
# stub at price_id 2, which scripts/demo/demo-mu.php names as the Agency price). network = Agency on a multisite
# network with two client sites. Mail is never sent: it is written to scripts/demo/mail/.
set -euo pipefail
cd "$(dirname "$0")/demo"

URL=http://localhost:8891
STUB_PORT=8898
PRO_KEY=DEMO-PRO1-0000-0000
AGENCY_KEY=DEMO-AGCY-0000-0000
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

stub_up() { curl -s -o /dev/null --max-time 1 "http://127.0.0.1:$STUB_PORT/?edd_action=check_license&license=PING"; }
stop_stub() {
  [[ -f .stub.pid ]] || return 0
  local pid; pid=$(cat .stub.pid)
  pkill -P "$pid" 2>/dev/null || true # the server's worker processes outlive their parent
  kill "$pid" 2>/dev/null || true
  rm -f .stub.pid
}
start_stub() {
  stop_stub
  stub_up && fail "port $STUB_PORT already answers HTTP (another process: lsof -iTCP:$STUB_PORT)"
  PHP_CLI_SERVER_WORKERS=4 nohup php -S "127.0.0.1:$STUB_PORT" ../stub-license-server.php >.stub.log 2>&1 &
  echo $! > .stub.pid
  for _ in $(seq 50); do stub_up && return 0; sleep 0.2; done
  cat .stub.log >&2; fail "stub licence server did not answer on 127.0.0.1:$STUB_PORT"
}

tier_now() { wp_echo 'Zavyn\Core\Services\License::isAgency() ? "agency" : (Zavyn\Core\Services\License::isPro() ? "pro" : "free")' "$@"; }

start() {
  local tier=$1 want=$1
  [[ $tier =~ ^(free|pro|agency|network)$ ]] || fail "unknown tier '$tier' (free, pro, agency or network)"
  [[ $tier == network ]] && want=agency

  echo "== build the release zips"
  ../release.sh >"$log" 2>&1 || { cat "$log" >&2; fail "scripts/release.sh"; }
  rm -rf zips && mkdir zips
  for slug in $PLUGINS; do
    zip=$(ls ../../dist/"$slug"-*.zip 2>/dev/null | head -n1)
    [[ -n $zip ]] || fail "dist/$slug-<version>.zip missing after scripts/release.sh"
    cp "$zip" zips/
  done

  echo "== stub licence server on 127.0.0.1:$STUB_PORT"
  start_stub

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
  [[ $(wp_echo 'is_wp_error(wp_remote_get(ZAVYN_LICENSE_SERVER . "?edd_action=check_license&license=PING", ["timeout" => 3])) ? "no" : "yes"') == yes ]] \
    || fail "WordPress cannot reach the stub licence server at host.docker.internal:$STUB_PORT"

  echo "== licence: $tier"
  case $tier in
    pro) key=$PRO_KEY ;;
    agency|network) key=$AGENCY_KEY ;;
    *) key= ;;
  esac
  if [[ -n $key ]]; then
    status=$(wp_echo "Zavyn\\Core\\Services\\License::activate('$key')['status']")
    [[ $status == active ]] || fail "licence activation answered '$status', expected active"
  fi
  got=$(tier_now)
  [[ $got == "$want" ]] || fail "the site reports tier '$got', expected '$want'"

  echo "== demo content"
  wp eval-file wp-content/zavyn-demo/import-demo.php

  if [[ $tier == network ]]; then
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
    got=$(tier_now)
    [[ $got == agency ]] || fail "the main site reports tier '$got' after the network conversion, expected agency"
    # Licences are per site: Client A is Pro (it can receive a handover), Client B stays free (the network screen skips it).
    status=$(wp_echo "Zavyn\\Core\\Services\\License::activate('$PRO_KEY')['status']" --url="$URL/client-a/")
    [[ $status == active ]] || fail "Client A licence activation answered '$status', expected active"
    for site in client-a client-b; do wp eval-file wp-content/zavyn-demo/import-demo.php --url="$URL/$site/"; done
    # One profile in the main site's library, so the network handover screen offers it (T-55). Not applied: that is the demo.
    wp eval "Zavyn\\Core\\Admin\\Settings\\Store\\HandoverLibrary::save('Client handover', ['zavyn_export' => 1, 'profile' => 'handover', 'hardening' => 'recommended', 'options' => ['zavyn_admin_theme' => ['default_admin_footer' => 'Site cared for by Demo Agency']]]);"
    lib=$(wp_echo 'implode(",", array_column(Zavyn\Core\Admin\Settings\Store\NetworkHandover::library(), "name"))' --url="$URL/client-a/")
    [[ $lib == "Client handover" ]] || fail "the network handover screen would list '$lib', expected the main site profile 'Client handover'"
    got=$(tier_now --url="$URL/client-a/")
    [[ $got == pro ]] || fail "Client A reports tier '$got', expected pro"
    got=$(tier_now --url="$URL/client-b/")
    [[ $got == free ]] || fail "Client B reports tier '$got', expected free"
  fi

  echo
  echo "Zavyn demo ($tier) is running."
  echo "  Site:   $URL/"
  echo "  Admin:  $URL/wp-admin/$([[ $tier == network ]] && echo 'network/')   user admin, password password"
  [[ -n $key ]] && echo "  Licence key: $key"
  echo "  Mail:   scripts/demo/mail/ (nothing is sent)"
  echo "  Stop:   scripts/demo.sh stop"
}

status() {
  if curl -s -o /dev/null --max-time 3 "$URL/"; then
    echo "WordPress: running at $URL/ (tier: $(tier_now))"
  else
    echo "WordPress: not running"
  fi
  if [[ -f .stub.pid ]] && kill -0 "$(cat .stub.pid)" 2>/dev/null && stub_up; then
    echo "Stub licence server: running on 127.0.0.1:$STUB_PORT"
  else
    echo "Stub licence server: not running"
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
  stop) npx -y @wordpress/env@12.2.0 stop >/dev/null 2>&1 || true; stop_stub; echo "Zavyn demo stopped." ;;
  *) echo "Usage: scripts/demo.sh start free|pro|agency|network | status | stop" >&2; exit 2 ;;
esac
