#!/usr/bin/env bash
# Respaldo de la base de datos (tablas + procedimientos) en ~/seguridad/respaldos.
# Guarda los últimos 14. Lo ejecuta cron a diario y deploy.sh antes de cada despliegue.
set -euo pipefail
umask 077
APP_DIR="$(cd "$(dirname "$0")/.." && pwd)"
DEST="${HOME}/seguridad/respaldos"
mkdir -p "$DEST"

getv() { grep -E "^$1=" "$APP_DIR/.env" | head -1 | cut -d= -f2- | tr -d "\"\r"; }
CNF="$(mktemp)"; trap 'rm -f "$CNF"' EXIT
printf "[client]\nuser=%s\npassword=%s\nhost=%s\n" "$(getv DB_USERNAME)" "$(getv DB_PASSWORD)" "$(getv DB_HOST)" > "$CNF"

ARCHIVO="$DEST/bd-$(date +%F_%H%M).sql.gz"
mysqldump --defaults-extra-file="$CNF" --single-transaction --routines --triggers "$(getv DB_DATABASE)" | gzip > "$ARCHIVO"
echo "Respaldo creado: $ARCHIVO ($(du -h "$ARCHIVO" | cut -f1))"

# Conservar solo los 14 más recientes
ls -1t "$DEST"/bd-*.sql.gz 2>/dev/null | tail -n +15 | xargs -r rm -f
