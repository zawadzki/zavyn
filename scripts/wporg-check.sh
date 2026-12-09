#!/usr/bin/env bash
# WordPress.org readiness check for the four plugins. Fails (exit 1) on any readme.txt rule:
# - Stable tag equals the plugin header Version (and ZAVYN_CORE_VERSION for core); the readme name equals Plugin Name
# - Contributors, Requires at least, Tested up to, Requires PHP and License: GPL-2.0-or-later are set (License also in the
#   plugin header, Requires PHP equal to it); License URI is the GPL-2.0 page in both, the main file has the GPL notice
#   comment, and the plugin folder has a git-tracked LICENSE with the GPL-2.0 text (release.sh ships it)
# - the short description (first paragraph after the header block) is under 150 characters
# - sections Description, Installation, Frequently Asked Questions, Changelog, Upgrade Notice and External services
#   exist, and External services names the licence store and what is sent (licence key and site URL)
# - the Changelog has an entry for the current Version and no repository links (plain text for customers)
# Then lists every License::allows() call and requires_pro flag per plugin (Pro-gated surfaces; report only).
set -euo pipefail
cd "$(dirname "$0")/.."

fail=0
bad() { echo "FAIL $1"; fail=1; }

for pkg in core security admin-theme content-builder; do
  dir="packages/$pkg"
  readme="$dir/readme.txt"
  main="$dir/zavyn-$pkg.php"
  header() { sed -n "s/^ \\* $1:[[:space:]]*//p" "$main" | tr -d '\r'; }
  field() { sed -n "s/^$1:[[:space:]]*//p" "$readme" | tr -d '\r'; }
  echo "== $readme"

  version=$(header Version)
  [[ $(field 'Stable tag') == "$version" ]] || bad "$readme: Stable tag '$(field 'Stable tag')' is not the plugin Version '$version'"
  if [[ $pkg == core ]]; then
    const=$(sed -n "s/^const ZAVYN_CORE_VERSION = '\\(.*\\)';/\\1/p" "$main")
    [[ $const == "$version" ]] || bad "$main: ZAVYN_CORE_VERSION '$const' is not the plugin Version '$version'"
  fi
  name=$(sed -n '1s/^=== \(.*\) ===$/\1/p' "$readme")
  [[ $name == "$(header 'Plugin Name')" ]] || bad "$readme: name '$name' is not the Plugin Name '$(header 'Plugin Name')'"

  for f in Contributors 'Requires at least' 'Tested up to' 'Requires PHP'; do
    [[ -n $(field "$f") ]] || bad "$readme: '$f' missing"
  done
  [[ $(field License) == GPL-2.0-or-later ]] || bad "$readme: License is '$(field License)', expected GPL-2.0-or-later"
  [[ $(header License) == GPL-2.0-or-later ]] || bad "$main: plugin header License is '$(header License)', expected GPL-2.0-or-later"
  gpl=https://www.gnu.org/licenses/gpl-2.0.html
  [[ $(field 'License URI') == "$gpl" ]] || bad "$readme: License URI is '$(field 'License URI')', expected $gpl"
  [[ $(header 'License URI') == "$gpl" ]] || bad "$main: plugin header License URI is '$(header 'License URI')', expected $gpl"
  grep -q 'either version 2 of the License, or (at your option) any later' "$main" || bad "$main: GPL notice comment missing"
  { grep -q 'GNU GENERAL PUBLIC LICENSE' "$dir/LICENSE" && grep -q 'Version 2, June 1991' "$dir/LICENSE"; } 2>/dev/null || bad "$dir/LICENSE: missing or not the GPL-2.0 text"
  git ls-files --error-unmatch "$dir/LICENSE" >/dev/null 2>&1 || bad "$dir/LICENSE: not tracked by git, so release.sh leaves it out of the zip"
  [[ $(field 'Requires PHP') == "$(header 'Requires PHP')" ]] || bad "$readme: Requires PHP '$(field 'Requires PHP')' differs from the plugin header '$(header 'Requires PHP')'"

  # Short description: the first non-empty line after the blank line that ends the header block.
  short=$(awk 'NR > 1 && !body && /^$/ { body = 1; next } body && NF { print; exit }' "$readme")
  (( ${#short} > 0 && ${#short} < 150 )) || bad "$readme: short description is ${#short} characters (must be 1 to 149)"

  for s in Description Installation 'Frequently Asked Questions' Changelog 'Upgrade Notice' 'External services'; do
    grep -qx "== $s ==" "$readme" || bad "$readme: section '== $s ==' missing"
  done
  ext=$(awk '/^== External services ==$/ { on = 1; next } on && /^== / { exit } on' "$readme")
  for word in 'licence store' 'licence key' 'site URL'; do
    grep -qi "$word" <<<"$ext" || bad "$readme: External services does not mention '$word'"
  done
  # Customers read the changelog in the plugin screen: plain text, an entry for the current version, no links to a
  # repository they cannot open.
  log=$(awk '/^== Changelog ==$/ { on = 1; next } on && /^== / { exit } on' "$readme")
  grep -qx "= $version =" <<<"$log" || bad "$readme: Changelog has no '= $version =' entry"
  ! grep -qiE 'CHANGELOG\.md|repositor|https?://' <<<"$log" || bad "$readme: Changelog points to a repository or a link; write the changes as plain text"
done

echo "== Pro-gated surfaces (License::allows() calls and requires_pro flags; report only)"
for pkg in core security admin-theme content-builder; do
  echo "-- zavyn-$pkg"
  grep -rnE "License::allows\(|'requires_pro' *=> *true" "packages/$pkg/src" | grep -vE '^[^:]+:[0-9]+:[[:space:]]*(//|\*|/\*)' | sed 's/^/   /' || echo "   none"
done

[[ $fail -eq 0 ]] && echo "wporg check: all readme rules pass." || echo "wporg check: readme rules failed."
exit $fail
