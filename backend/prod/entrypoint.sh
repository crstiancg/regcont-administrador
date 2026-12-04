#!/bin/sh
set -e

APP_DIR="/app"
cd "$APP_DIR"

# 1) Directorios que Laravel necesita (storage puede ser un volumen vacío)
mkdir -p \
  "$APP_DIR/storage/app/public" \
  "$APP_DIR/storage/framework/cache" \
  "$APP_DIR/storage/framework/sessions" \
  "$APP_DIR/storage/framework/views" \
  "$APP_DIR/storage/logs" \
  "$APP_DIR/bootstrap/cache"

# 2) Permisos (si Dokploy monta volúmenes con permisos raros, chown puede fallar)
chown -R www-data:www-data "$APP_DIR/storage" "$APP_DIR/bootstrap/cache" || true
chmod -R ug+rwX "$APP_DIR/storage" "$APP_DIR/bootstrap/cache" || true

# 3) Limpiar caches para que Laravel lea las ENV de Dokploy
php artisan config:clear || true
php artisan route:clear  || true
php artisan view:clear   || true

# 4) Llaves de Passport: si no vienen por ENV (PASSPORT_PRIVATE_KEY/PUBLIC_KEY)
#    se generan una sola vez en storage/. Monte storage/ como volumen para que
#    no cambien en cada deploy (si cambian, todos los personeros pierden sesión).
if [ -z "$PASSPORT_PRIVATE_KEY" ] && [ ! -f "$APP_DIR/storage/oauth-private.key" ]; then
  echo "🔐 Generando llaves de Passport en storage/"
  php artisan passport:keys --force
fi
chown www-data:www-data "$APP_DIR"/storage/oauth-*.key 2>/dev/null || true
chmod 600 "$APP_DIR"/storage/oauth-*.key 2>/dev/null || true

# 5) Migraciones automáticas con RUN_MIGRATIONS=1 (si fallan, el contenedor no arranca)
if [ "${RUN_MIGRATIONS:-0}" = "1" ]; then
  php artisan migrate --force
fi

# 6) Caches de producción (las ENV ya están disponibles en runtime)
php artisan config:cache
php artisan route:cache
php artisan view:cache

# 7) Arrancar el proceso principal del contenedor
exec "$@"
