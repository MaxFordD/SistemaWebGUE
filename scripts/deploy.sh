#!/usr/bin/env bash
# Despliegue en el servidor (CyberPanel). Uso:  bash ~/SistemaWebGUE/scripts/deploy.sh
#   1) Verifica que nadie haya modificado el código en el servidor (ataque sep-2026).
#      Si hay cambios, se detiene: hay que revisarlos antes (o usar --forzar).
#   2) Respalda la base de datos.  3) git pull + composer + migraciones.
#   4) Copia el .htaccess a public_html.  5) Limpia cachés y verifica de nuevo.
set -euo pipefail
APP_DIR="$(cd "$(dirname "$0")/.." && pwd)"
WEBROOT="${WEBROOT:-$HOME/public_html}"
PHP="${PHP:-/usr/local/lsws/lsphp82/bin/php}"
cd "$APP_DIR"

echo "== 1. Verificando integridad antes de desplegar"
if ! "$PHP" artisan seguridad:verificar --webroot="$WEBROOT" --sin-correo; then
  if [[ "${1:-}" != "--forzar" ]]; then
    echo "ABORTADO: hay cambios que no vienen de git. Revísalos (git diff) antes de desplegar."
    exit 1
  fi
  echo "Continuando por --forzar."
fi

echo "== 2. Respaldo de la base de datos"
bash "$APP_DIR/scripts/respaldo-bd.sh"

echo "== 3. Actualizando código"
LOCK_ANTES="$(md5sum composer.lock | cut -d' ' -f1)"
git pull --ff-only
if [[ "$(md5sum composer.lock | cut -d' ' -f1)" != "$LOCK_ANTES" ]]; then
  "$PHP" "$(command -v composer)" install --no-dev --optimize-autoloader --no-interaction
fi
"$PHP" artisan migrate --force

echo "== 4. Configuración web"
cp public/.htaccess "$WEBROOT/.htaccess"
# Guardia PHP: solo index.php puede ejecutarse (OpenLiteSpeed no relee .htaccess sin reiniciar)
echo "auto_prepend_file = $APP_DIR/scripts/guardia-php.php" > "$WEBROOT/.user.ini"

echo "== 5. Limpiando cachés y verificando"
"$PHP" artisan optimize:clear
"$PHP" artisan seguridad:verificar --webroot="$WEBROOT" --sin-correo
echo "Despliegue terminado."
