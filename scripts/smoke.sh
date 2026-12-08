#!/usr/bin/env bash
# Live WordPress smoke test: starts WordPress in Docker with @wordpress/env, loads all four Zavyn plugins,
# runs scripts/smoke/checks.php against it and stops the env. Exits non-zero on any failure.
# Needs Docker, Node and PHP (with curl) on the host. --keep leaves the site running at http://localhost:8890.
set -euo pipefail
cd "$(dirname "$0")/smoke"

wpenv() { npx -y @wordpress/env@12.2.0 "$@"; }

keep=0
[[ "${1:-}" == "--keep" ]] && keep=1
[[ $keep -eq 1 ]] || trap 'wpenv stop >/dev/null 2>&1 || true' EXIT

echo "== smoke: start WordPress"
wpenv start >/dev/null 2>&1
wpenv clean development >/dev/null 2>&1 # fresh database every run
wpenv run cli wp plugin activate zavyn-content-builder >/dev/null 2>&1

echo "== smoke: checks"
php checks.php
