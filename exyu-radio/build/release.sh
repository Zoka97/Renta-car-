#!/usr/bin/env bash
# Builds the two release archives from the committed source (git HEAD):
#   dist/exyu-radio-<version>-install.zip   – full package for a new installation (upload + /install wizard)
#   dist/exyu-radio-update-<version>.zip    – update package for Admin → Sistem i ažuriranja
# Usage: build/release.sh [min_version_for_update]
# Requirements: git, php 8.2+, composer, node 20+/npm, zip.
set -euo pipefail

ROOT="$(cd "$(dirname "$0")/.." && pwd)"
cd "$ROOT"
VERSION="$(grep -m1 "'version'" config/exyu.php | sed -E "s/.*'version' => '([^']+)'.*/\1/")"
MIN_VERSION="${1:-}"
DIST="$ROOT/dist"
STAGE="$(mktemp -d)"
trap 'rm -rf "$STAGE"' EXIT

echo "› EXYU RADIO $VERSION"
if [ -n "$(git status --porcelain -- . ':!dist')" ]; then
  echo "! Upozorenje: postoje necommit-ovane izmene – paket se pravi iz poslednjeg commit-a (HEAD)." >&2
fi

echo "› Frontend build (Vite)"
npm ci --no-audit --no-fund >/dev/null
npx vite build >/dev/null

echo "› Izvoz izvornog koda"
git archive --format=tar HEAD -- . | tar -x -C "$STAGE"
rm -rf "$STAGE/public/build" && cp -R public/build "$STAGE/public/build"   # freshly built assets

echo "› Composer (bez dev paketa)"
(cd "$STAGE" && composer install --no-dev --prefer-dist --no-interaction --no-progress --optimize-autoloader --no-scripts >/dev/null)
(cd "$STAGE" && find vendor -type d -name .git -prune -exec rm -rf {} +)

echo "› Čišćenje"
rm -rf "$STAGE"/{tests,node_modules,build,dist,.github,phpunit.xml,.editorconfig,.styleci.yml,.gitattributes,.phpunit.result.cache}
rm -f "$STAGE/.env" "$STAGE/storage/app/installed.json"
find "$STAGE/storage" -type f ! -name '.gitignore' -delete
mkdir -p "$STAGE"/storage/{app/public,framework/{cache/data,sessions,views},logs} "$STAGE/bootstrap/cache" "$STAGE/public/uploads"
chmod -R u+rwX,go+rX "$STAGE"

mkdir -p "$DIST"
INSTALL_ZIP="$DIST/exyu-radio-$VERSION-install.zip"
UPDATE_ZIP="$DIST/exyu-radio-update-$VERSION.zip"
rm -f "$INSTALL_ZIP" "$UPDATE_ZIP"

echo "› Instalacioni paket"
(cd "$STAGE" && zip -qr -X "$INSTALL_ZIP" . -x 'design/*')

echo "› Paket za ažuriranje"
UPD="$(mktemp -d)"
mkdir -p "$UPD/files"
# Never shipped in an update: configuration, user data and uploads (Updater::PROTECTED also enforces this).
(cd "$STAGE" && tar -cf - --exclude='./.env' --exclude='./storage' --exclude='./public/uploads' --exclude='./bootstrap/cache' --exclude='./design' .) | tar -x -C "$UPD/files"
php -r '
  $m = ["app" => "exyu-radio", "version" => $argv[1], "built_at" => date("c")];
  if ($argv[2] !== "") { $m["min_version"] = $argv[2]; }
  file_put_contents($argv[3], json_encode($m, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
' "$VERSION" "$MIN_VERSION" "$UPD/exyu-update.json"
(cd "$UPD" && zip -qr -X "$UPDATE_ZIP" exyu-update.json files)
rm -rf "$UPD"

(cd "$DIST" && sha256sum "$(basename "$INSTALL_ZIP")" "$(basename "$UPDATE_ZIP")" > "SHA256SUMS-$VERSION.txt")
echo "✓ Gotovo:"
ls -lh "$INSTALL_ZIP" "$UPDATE_ZIP"
