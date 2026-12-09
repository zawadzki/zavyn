#!/usr/bin/env bash
set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
DIST="$ROOT/dist"
OUT="$ROOT/release"
VERSION="${1:-0.1.0}"

rm -rf "$DIST" "$OUT"
mkdir -p "$DIST/wp-content/mu-plugins" "$DIST/wp-content/plugins" "$OUT"

# Build assets
( cd "$ROOT" && pnpm -r build )

# Build prod vendor once at repo root (self-contained)
( cd "$ROOT" && composer install --no-dev --prefer-dist --optimize-autoloader --classmap-authoritative )

# MU loader (points to Zavyn bridge autoload)
cat > "$DIST/wp-content/mu-plugins/000-zavyn-loader.php" <<'PHP'
<?php
/**
 * Plugin Name: Zavyn Loader (MU)
 * Description: Boots Zavyn Core + MU modules and provides bundled autoload.
 */
declare(strict_types=1);

if (!defined('ABSPATH')) { exit; }

if (!defined('ZAVYN_VENDOR_AUTOLOAD')) {
    define('ZAVYN_VENDOR_AUTOLOAD', WP_CONTENT_DIR . '/mu-plugins/zavyn-vendor/autoload.php');
}

require_once WP_CONTENT_DIR . '/mu-plugins/zavyn-core/zavyn-core.php';
require_once WP_CONTENT_DIR . '/mu-plugins/zavyn-admin-theme/zavyn-admin-theme.php';
require_once WP_CONTENT_DIR . '/mu-plugins/zavyn-security/zavyn-security.php';
PHP

# Bundle vendor under mu-plugins/zavyn-vendor
mkdir -p "$DIST/wp-content/mu-plugins/zavyn-vendor"
rsync -a --delete "$ROOT/vendor/" "$DIST/wp-content/mu-plugins/zavyn-vendor/vendor/"

# Remove Composer path-repo installed Zavyn packages from bundled vendor
rm -rf "$DIST/wp-content/mu-plugins/zavyn-vendor/vendor/zavyn" || true

# Create Zavyn autoload bridge (auto-discovery via zavyn.manifest.php)
cat > "$DIST/wp-content/mu-plugins/zavyn-vendor/autoload.php" <<'PHP'
<?php
declare(strict_types=1);

if (!defined('ABSPATH')) { exit; }

// Zavyn autoloader (must run BEFORE any Composer loader)
$zavynLoader = static function (string $class): void {
    if (!str_starts_with($class, 'Zavyn\\')) {
        return;
    }

    $map = [
        'Zavyn\\Core\\'           => WP_CONTENT_DIR . '/mu-plugins/zavyn-core/src/',
        'Zavyn\\AdminTheme\\'     => WP_CONTENT_DIR . '/mu-plugins/zavyn-admin-theme/src/',
        'Zavyn\\Security\\'       => WP_CONTENT_DIR . '/mu-plugins/zavyn-security/src/',
        'Zavyn\\ContentBuilder\\' => WP_CONTENT_DIR . '/plugins/zavyn-content-builder/src/',
    ];

    foreach ($map as $prefix => $baseDir) {
        if (!str_starts_with($class, $prefix)) {
            continue;
        }

        $rel  = substr($class, strlen($prefix));
        $file = $baseDir . str_replace('\\', '/', $rel) . '.php';

        if (is_readable($file)) {
            require_once $file;
        }

        return;
    }
};

// Register Zavyn first (prepend)
spl_autoload_register($zavynLoader, true, true);

// Load bundled Composer vendor autoload (third-party deps)
$vendorAutoload = __DIR__ . '/vendor/autoload.php';
$composerLoader = null;

if (is_readable($vendorAutoload)) {
    // vendor/autoload.php returns Composer\Autoload\ClassLoader
    $composerLoader = require $vendorAutoload;
}

// --- Enforce autoload order: Zavyn first, Composer after ---
// Some Composer setups may register with prepend; we re-order explicitly.

if (is_object($composerLoader) && method_exists($composerLoader, 'loadClass')) {
    // Move Composer loader to the end (after Zavyn)
    @spl_autoload_unregister([$composerLoader, 'loadClass']);
    spl_autoload_register([$composerLoader, 'loadClass'], true, false);
}

// Re-prepend Zavyn loader to guarantee it stays first
@spl_autoload_unregister($zavynLoader);
spl_autoload_register($zavynLoader, true, true);
PHP

php -l "$DIST/wp-content/mu-plugins/zavyn-vendor/autoload.php"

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
copy_pkg "$ROOT/packages/core"         "$DIST/wp-content/mu-plugins/zavyn-core"
copy_pkg "$ROOT/packages/admin-theme"  "$DIST/wp-content/mu-plugins/zavyn-admin-theme"
copy_pkg "$ROOT/packages/security"     "$DIST/wp-content/mu-plugins/zavyn-security"

# 6) Normal plugins
copy_pkg "$ROOT/packages/content-builder" "$DIST/wp-content/plugins/zavyn-content-builder"

# 7) Zip bundle
( cd "$DIST" && zip -r "$OUT/zavyn-bundle-$VERSION.zip" . )

ZIP="$OUT/zavyn-bundle-$VERSION.zip"
SUM="$OUT/zavyn-bundle-$VERSION.SHA256SUMS"

# 8) Checksums
( cd "$OUT" && shasum -a 256 "$(basename "$ZIP")" > "$(basename "$SUM")" ) 2>/dev/null \
  || ( cd "$OUT" && sha256sum "$(basename "$ZIP")" > "$(basename "$SUM")" )

# 9) Sign checksum
if command -v minisign >/dev/null 2>&1; then
  if [[ -n "${MINISIGN_KEY:-}" && -f "${MINISIGN_KEY:-}" ]]; then
    minisign -S -s "$MINISIGN_KEY" -m "$SUM" -x "$SUM.minisig"
    echo "Signed: $SUM.minisig"
  else
    echo "minisign installed but MINISIGN_KEY not set; skipping signature"
  fi
else
  echo "minisign not installed; skipping signature"
fi

echo "Built: $ZIP"
echo "SHA256: $SUM"
