#!/usr/bin/env bash
# Quality gate: php -l on PHP files changed since main (or every file with --all), TypeScript check,
# asset build, the assert-based self-tests in scripts/*-selftest.php and PHPUnit (tests/unit) when installed. Exits non-zero on the first failure.
# --smoke also runs the live WordPress smoke test (scripts/smoke.sh, needs Docker).
set -euo pipefail
cd "$(dirname "$0")/.."

if [[ " $* " == *" --all "* ]]; then
  files=$(git ls-files '*.php')
else
  base=$(git merge-base main HEAD 2>/dev/null || git rev-parse HEAD)
  files=$( { git diff --name-only --diff-filter=d "$base" -- '*.php'; git ls-files --others --exclude-standard -- '*.php'; } | sort -u)
fi

echo "== php -l"
for f in $files; do
  [[ -f "$f" ]] || continue
  php -l "$f" >/dev/null || { echo "FAIL php -l $f"; exit 1; }
done
echo "ok   $(echo "$files" | grep -c . || true) file(s)"

# One command per line: set -e ignores a failure on the left of &&.
echo "== tsc"
./node_modules/.bin/tsc -p .
echo "ok"

echo "== build"
npx -y pnpm@9 build >/dev/null
echo "ok"

for t in scripts/*-selftest.php; do
  echo "== $t"
  php "$t"
done

# PHPUnit unit tests (tests/unit), when the dev dependencies are installed (composer install).
if [[ -x vendor/bin/phpunit ]]; then
  echo "== phpunit"
  vendor/bin/phpunit --no-progress --colors=never
else
  echo "== phpunit: skipped (vendor/bin/phpunit missing; run composer install)"
fi

echo "== WordPress.org readme check (scripts/wporg-check.sh)"
scripts/wporg-check.sh | grep -E '^FAIL|^wporg check'

echo "== docs check (scripts/docs-check.php)"
php scripts/docs-check.php

echo "== release zips reproducible (two runs of scripts/release.sh)"
first=$(scripts/release.sh)
[[ "$(scripts/release.sh)" == "$first" ]] || { echo "FAIL release zips differ between two runs"; exit 1; }
echo "ok"

if [[ " $* " == *" --smoke "* ]]; then
  scripts/smoke.sh
fi

echo "All checks passed."
