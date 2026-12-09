#!/usr/bin/env bash
# Customer walkthrough on the demo (scripts/demo.sh): starts the demo at each tier, runs the matching phase of
# scripts/walkthrough/walkthrough.spec.mjs (screenshots and logs into dev/walkthrough/) and stops the demo at the end.
# Steps that fail are logged, not fatal: read dev/walkthrough/*.log for FAIL lines. Only one demo run at a time.
#   scripts/walkthrough.sh              every phase
#   scripts/walkthrough.sh pro network  only these phases (free pro agency network; agency includes report and uninstall)
set -euo pipefail
cd "$(dirname "$0")/.."

phases=${*:-free pro agency network}
out=dev/walkthrough
mkdir -p "$out"
cli() { (cd scripts/demo && NPM_CONFIG_UPDATE_NOTIFIER=false npx -y @wordpress/env@12.2.0 run cli wp "$@" 2>/dev/null) | grep -v '^ℹ' || true; }
run() { PHASE=$1 node_modules/.bin/playwright test -c scripts/walkthrough/playwright.config.mjs || true; echo "   $1: $(grep -c "^FAIL" "$out/$1.log" || true) failed step(s)"; }
trap 'scripts/demo.sh stop >/dev/null' EXIT

for phase in $phases; do
  echo "== $phase"
  scripts/demo.sh start "$phase" | tail -n 1
  run "$phase"
  if [[ $phase == agency ]]; then
    # The report email: run its cron event now (WP-Cron would wait a week) and keep the captured mail.
    cli cron event run zavyn_report_send > "$out/agency-report-cron.txt"
    cat scripts/demo/mail/*.txt > "$out/agency-report-mail.txt" 2>/dev/null || echo "(no mail captured)" > "$out/agency-report-mail.txt"
    run report
    run uninstall
    # What a deleted Zavyn leaves in the database.
    cli eval 'global $wpdb; echo implode("\n", $wpdb->get_col("SELECT option_name FROM $wpdb->options WHERE option_name LIKE \"%zavyn%\"")), "\n--- tables\n", implode("\n", $wpdb->get_col("SHOW TABLES LIKE \"%zavyn%\"")), "\n--- cron\n", implode("\n", array_filter(array_merge(...array_map("array_keys", array_values(array_filter(_get_cron_array(), "is_array")))), fn($h) => str_contains($h, "zavyn")));' > "$out/uninstall-leftovers.txt"
  fi
done
echo "Screenshots and logs: $out/"
