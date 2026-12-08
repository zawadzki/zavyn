#!/usr/bin/env bash
# Builds one installable zip per plugin into dist/ (dist/<slug>-<version>.zip, one top folder <slug>/), the way a
# customer without Composer installs Zavyn. Each zip carries its own vendor/ (composer install --no-dev
# --optimize-autoloader in a temporary copy; zavyn/* requires are dropped there, core is its own zip). Files come from
# an explicit include list, limited to files git tracks. Reproducible: sorted entries, fixed times and modes, no extra
# zip attributes, so two runs give the same SHA-256. Prints the SHA-256 of each zip.
set -euo pipefail
cd "$(dirname "$0")/.."
export TZ=UTC LC_ALL=C

# Shipped paths per package; everything else (tests, build tools, READMEs for developers, source maps) stays out.
common="zavyn.manifest.php readme.txt src languages assets/dist"

tmp=$(mktemp -d)
trap 'rm -rf "$tmp"' EXIT
rm -rf dist && mkdir dist # only this run's zips

for pkg in core security admin-theme content-builder; do
  slug="zavyn-$pkg"
  src="packages/$pkg"
  version=$(sed -n 's/^ \* Version:[[:space:]]*//p' "$src/$slug.php" | tr -d '\r')
  [[ -n $version ]] || { echo "FAIL no Version header in $src/$slug.php"; exit 1; }
  extra=""; [[ $pkg == content-builder ]] && extra="views acf-json"
  out="dist/$slug-$version.zip"
  stage="$tmp/$slug"
  mkdir -p "$stage"

  # shellcheck disable=SC2086
  (cd "$src" && git ls-files -- "$slug.php" composer.json $common $extra | grep -v '\.map$' | tar -cf - -T -) | tar -xf - -C "$stage"

  for dep in $(cd "$stage" && composer show --self --format=json 2>/dev/null | php -r '$j = json_decode(stream_get_contents(STDIN), true); echo implode(" ", array_filter(array_keys($j["requires"] ?? []), fn($n) => str_starts_with($n, "zavyn/")));'); do
    composer remove --working-dir="$stage" --no-update --no-interaction --quiet "$dep"
  done
  composer install --working-dir="$stage" --no-dev --optimize-autoloader --no-interaction --no-progress --quiet
  rm -f "$stage/composer.json" "$stage/composer.lock"

  find "$stage" -type d -exec chmod 755 {} +
  find "$stage" -type f -exec chmod 644 {} +
  find "$stage" -exec touch -h -t 202001010000 {} +
  (cd "$tmp" && find "$slug" -type f | sort | zip -X -D -q -9 "$OLDPWD/$out" -@)
  rm -rf "$stage"
  echo "$(shasum -a 256 "$out" | cut -d' ' -f1)  $out"
done
