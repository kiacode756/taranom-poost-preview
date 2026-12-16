#!/usr/bin/env bash
set -euo pipefail

APP_ROOT_DIR="/var/www/html"
DATA_ROOT="${TARANOM_DATA_PATH:-/data}"
PORT_VALUE="${PORT:-8080}"

case "$PORT_VALUE" in
  ''|*[!0-9]*) echo "Invalid PORT value." >&2; exit 1 ;;
esac

# Keep installer-created secrets and mutable uploads/logs on the Railway Volume.
mkdir -p   "$DATA_ROOT/config"   "$DATA_ROOT/uploads/products"   "$DATA_ROOT/uploads/slides"   "$DATA_ROOT/storage/logs"

# Seed the persistent volume with the storefront images packaged in this release.
# cp -n keeps files already uploaded or changed through the admin panel.
if [ -d "$APP_ROOT_DIR/uploads/products" ]; then
  cp -an "$APP_ROOT_DIR/uploads/products/." "$DATA_ROOT/uploads/products/" || true
fi
if [ -d "$APP_ROOT_DIR/uploads/slides" ]; then
  cp -an "$APP_ROOT_DIR/uploads/slides/." "$DATA_ROOT/uploads/slides/" || true
fi

# Keep Apache protections on the persistent directories.
[ ! -f "$APP_ROOT_DIR/uploads/.htaccess" ] || cp -n "$APP_ROOT_DIR/uploads/.htaccess" "$DATA_ROOT/uploads/.htaccess" || true
[ ! -f "$APP_ROOT_DIR/storage/.htaccess" ] || cp -n "$APP_ROOT_DIR/storage/.htaccess" "$DATA_ROOT/storage/.htaccess" || true
[ ! -f "$APP_ROOT_DIR/storage/logs/.htaccess" ] || cp -n "$APP_ROOT_DIR/storage/logs/.htaccess" "$DATA_ROOT/storage/logs/.htaccess" || true

# Move the app's mutable folders to the mounted volume, preserving any image seed files.
for folder in uploads storage; do
  target="$APP_ROOT_DIR/$folder"
  persistent="$DATA_ROOT/$folder"
  if [ -e "$target" ] && [ ! -L "$target" ]; then
    rm -rf "$target"
  fi
  if [ ! -L "$target" ]; then
    ln -s "$persistent" "$target"
  fi
done

# Store config outside the web root on the persistent volume.
if [ -n "${RAILWAY_PROJECT_ID:-}" ]; then
  export TARANOM_CONFIG_PATH="${TARANOM_CONFIG_PATH:-$DATA_ROOT/config/config.php}"
fi

chown -R www-data:www-data "$DATA_ROOT"
chmod 0750 "$DATA_ROOT" "$DATA_ROOT/config" "$DATA_ROOT/storage" "$DATA_ROOT/storage/logs"

# Railway injects PORT at runtime; Apache must listen on that exact port.
sed -ri "s/^Listen 80$/Listen ${PORT_VALUE}/" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:80>/<VirtualHost *:${PORT_VALUE}>/" /etc/apache2/sites-available/000-default.conf

exec apache2-foreground
