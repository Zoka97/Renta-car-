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

echo "› Licencni server"
# Packages for licensed installations embed the issuer (server URL + Ed25519 public key).
# Without them the package is the owner's own build (it can start the Licensing Manager).
LIC_SERVER="${EXYU_LICENSE_SERVER:-}"
LIC_KEY="${EXYU_LICENSE_PUBLIC_KEY:-}"
if [ -n "$LIC_SERVER$LIC_KEY" ]; then
  php -r '
    [$f, $server, $key] = [$argv[1], rtrim($argv[2], "/"), $argv[3]];
    $raw = base64_decode($key, true);
    if (! preg_match("#^https://[a-z0-9.-]+(:\\d+)?(/[\\w./-]*)?$#i", $server)) { fwrite(STDERR, "EXYU_LICENSE_SERVER mora biti https://adresa\n"); exit(1); }
    if ($raw === false || strlen($raw) !== 32) { fwrite(STDERR, "EXYU_LICENSE_PUBLIC_KEY nije ispravan javni ključ (Upravljanje licencama)\n"); exit(1); }
    $c = file_get_contents($f);
    $c = preg_replace("/\x27server\x27 => \x27[^\x27]*\x27/", "\x27server\x27 => \x27".$server."\x27", $c, 1);
    $c = preg_replace("/\x27public_key\x27 => \x27[^\x27]*\x27/", "\x27public_key\x27 => \x27".$key."\x27", $c, 1);
    file_put_contents($f, $c);
  ' "$STAGE/config/licensing.php" "$LIC_SERVER" "$LIC_KEY"
  echo "  ugrađen: $LIC_SERVER"
else
  echo "! Paket BEZ licencnog servera (vlasnička verzija). Za kupce: EXYU_LICENSE_SERVER=… EXYU_LICENSE_PUBLIC_KEY=… build/release.sh" >&2
fi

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
