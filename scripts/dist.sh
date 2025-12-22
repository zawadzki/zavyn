#!/usr/bin/env bash
set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
DIST="$ROOT/dist"
OUT="$ROOT/release"
VERSION="${1:-0.1.0}"

rm -rf "$DIST" "$OUT"
mkdir -p "$DIST/wp-content/mu-plugins" "$DIST/wp-content/plugins" "$OUT"

# 1) Build assets (adjust to your actual commands)
( cd "$ROOT" && pnpm -r build )

# 2) Build prod vendor once at repo root (self-contained)
( cd "$ROOT" && composer install --no-dev --prefer-dist --optimize-autoloader --classmap-authoritative )

# 3) MU loader
cat > "$DIST/wp-content/mu-plugins/000-zavyn-loader.php" <<'PHP'
<?php
/**
 * Plugin Name: Zavyn Loader (MU)
 * Description: Boots Zavyn Core + MU modules and provides bundled Composer autoload.
 */
declare(strict_types=1);
if (!defined('ABSPATH')) { exit; }

if (!defined('ZAVYN_VENDOR_AUTOLOAD')) {
    define('ZAVYN_VENDOR_AUTOLOAD', WP_CONTENT_DIR . '/mu-plugins/zavyn-vendor/vendor/autoload.php');
}

require_once WP_CONTENT_DIR . '/mu-plugins/zavyn-core/zavyn-core.php';
require_once WP_CONTENT_DIR . '/mu-plugins/zavyn-admin-theme/zavyn-admin-theme.php';
require_once WP_CONTENT_DIR . '/mu-plugins/zavyn-security/zavyn-security.php';
PHP

# 4) Bundle vendor under mu-plugins/zavyn-vendor
mkdir -p "$DIST/wp-content/mu-plugins/zavyn-vendor"
rsync -a --delete "$ROOT/vendor/" "$DIST/wp-content/mu-plugins/zavyn-vendor/vendor/"

# Helper: copy package with sane excludes
copy_pkg () {
  local src="$1"
  local dst="$2"
  mkdir -p "$dst"
  rsync -a --delete \
    --exclude "/node_modules" \
    --exclude "/assets/src" \
    --exclude "/build" \
    --exclude "/vendor" \
    --exclude "/.git" \
    --exclude "/.github" \
    --exclude "/.DS_Store" \
    --exclude "*.map" \
    "$src/" "$dst/"
}

# 5) MU packages
copy_pkg "$ROOT/packages/core"       "$DIST/wp-content/mu-plugins/zavyn-core"
copy_pkg "$ROOT/packages/admin-theme" "$DIST/wp-content/mu-plugins/zavyn-admin-theme"
copy_pkg "$ROOT/packages/security"   "$DIST/wp-content/mu-plugins/zavyn-security"

# 6) Normal plugins
copy_pkg "$ROOT/packages/content-builder" "$DIST/wp-content/plugins/zavyn-content-builder"

# 7) Zip bundle
( cd "$DIST" && zip -r "$OUT/zavyn-bundle-$VERSION.zip" . )

echo "Built: $OUT/zavyn-bundle-$VERSION.zip"
