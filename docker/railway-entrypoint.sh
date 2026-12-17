
#!/usr/bin/env bash
set -euo pipefail

APP_ROOT_DIR="/var/www/html"
DATA_ROOT="${TARANOM_DATA_PATH:-/data}"
PORT_VALUE="${PORT:-8080}"

case "$PORT_VALUE" in
  ''|*[!0-9]*)
    echo "Invalid PORT value." >&2
    exit 1
    ;;
esac

echo "[Taranom] Initializing persistent storage..."

mkdir -p \
  "$DATA_ROOT/config" \
  "$DATA_ROOT/uploads/products" \
  "$DATA_ROOT/uploads/slides" \
  "$DATA_ROOT/storage/logs"

# Seed persistent product images.
if [ -d "$APP_ROOT_DIR/uploads/products" ]; then
  cp -an "$APP_ROOT_DIR/uploads/products/." "$DATA_ROOT/uploads/products/" || true
fi

# Seed persistent slide images.
if [ -d "$APP_ROOT_DIR/uploads/slides" ]; then
  cp -an "$APP_ROOT_DIR/uploads/slides/." "$DATA_ROOT/uploads/slides/" || true
fi

# Preserve Apache access protections.
[ ! -f "$APP_ROOT_DIR/uploads/.htaccess" ] || cp -n "$APP_ROOT_DIR/uploads/.htaccess" "$DATA_ROOT/uploads/.htaccess" || true
[ ! -f "$APP_ROOT_DIR/storage/.htaccess" ] || cp -n "$APP_ROOT_DIR/storage/.htaccess" "$DATA_ROOT/storage/.htaccess" || true
[ ! -f "$APP_ROOT_DIR/storage/logs/.htaccess" ] || cp -n "$APP_ROOT_DIR/storage/logs/.htaccess" "$DATA_ROOT/storage/logs/.htaccess" || true

# Use persistent storage for uploads and logs.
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

# Keep application configuration on the persistent volume.
if [ -n "${RAILWAY_PROJECT_ID:-}" ]; then
  export TARANOM_CONFIG_PATH="${TARANOM_CONFIG_PATH:-$DATA_ROOT/config/config.php}"
fi

chown -R www-data:www-data "$DATA_ROOT"

chmod 0750 \
  "$DATA_ROOT" \
  "$DATA_ROOT/config" \
  "$DATA_ROOT/storage" \
  "$DATA_ROOT/storage/logs"

echo "[Taranom] Configuring Apache MPM..."

# Remove all enabled MPM modules.
rm -f /etc/apache2/mods-enabled/mpm_*.load
rm -f /etc/apache2/mods-enabled/mpm_*.conf

# PHP mod_php requires prefork.
a2enmod mpm_prefork

# Validate the actual runtime Apache configuration.
if ! MPM_OUTPUT="$(apache2ctl -M 2>&1)"; then
  echo "[Taranom] Apache module validation failed:" >&2
  echo "$MPM_OUTPUT" >&2
  ls -la /etc/apache2/mods-enabled/mpm_* 2>&1 || true
  exit 1
fi

MPM_COUNT="$(printf '%s\n' "$MPM_OUTPUT" | grep -Ec 'mpm_[[:alnum:]_]+_module' || true)"

echo "[Taranom] Runtime Apache MPM count: ${MPM_COUNT}"

if [ "$MPM_COUNT" -ne 1 ]; then
  echo "[Taranom] ERROR: Exactly one Apache MPM must be enabled." >&2
  echo "$MPM_OUTPUT" >&2
  exit 1
fi

if ! printf '%s\n' "$MPM_OUTPUT" | grep -q 'mpm_prefork_module'; then
  echo "[Taranom] ERROR: mpm_prefork is not active." >&2
  echo "$MPM_OUTPUT" >&2
  exit 1
fi

echo "[Taranom] Apache MPM verified: mpm_prefork_module"

# Enable required Apache modules.
a2enmod rewrite headers

# Configure Apache to listen on Railway's assigned port.
sed -ri "s/^Listen 80$/Listen ${PORT_VALUE}/" /etc/apache2/ports.conf

sed -ri \
  "s/<VirtualHost \*:80>/<VirtualHost *:${PORT_VALUE}>/" \
  /etc/apache2/sites-available/000-default.conf

echo "[Taranom] Starting Apache on port ${PORT_VALUE}..."

exec apache2-foreground
