#!/usr/bin/env bash
# Live WordPress smoke test: starts WordPress in Docker with @wordpress/env, loads all four Zavyn plugins,
# runs scripts/smoke/checks.php against it and stops the env. Exits non-zero on any failure.
# Needs Docker, Node and PHP (with curl) on the host. --keep leaves the site running at http://localhost:8890.
# WordPress core is not pinned: wp-env installs the latest release, so the run also catches core changes.
set -euo pipefail
cd "$(dirname "$0")/smoke"

log=$(mktemp)
# Quiet on success, full wp-env output on failure (Docker down, port taken, download failed).
wpenv() { npx -y @wordpress/env@12.2.0 "$@" >"$log" 2>&1 || { echo "FAIL wp-env $*"; cat "$log"; exit 1; }; }

keep=0
[[ "${1:-}" == "--keep" ]] && keep=1
cleanup() { [[ $keep -eq 1 ]] || npx -y @wordpress/env@12.2.0 stop >/dev/null 2>&1 || true; rm -f "$log"; }
trap cleanup EXIT

echo "== smoke: start WordPress"
wpenv start
wpenv clean development # fresh database every run
wpenv run cli wp plugin activate zavyn-content-builder

echo "== smoke: checks"
php checks.php
