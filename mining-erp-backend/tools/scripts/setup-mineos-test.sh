#!/usr/bin/env bash

set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
CADDYFILE="$ROOT_DIR/tools/caddy/Caddyfile.mineos"
HOSTS_LINE="127.0.0.1 mineos.test"
ENV_FILE="$ROOT_DIR/.env"

if ! grep -qE '(^|[[:space:]])mineos\.test($|[[:space:]])' /etc/hosts; then
  echo "mineos.test no existe en /etc/hosts."
  echo "Agrega esta linea manualmente con sudo:"
  echo "  $HOSTS_LINE"
  echo
fi

if [[ -f "$ENV_FILE" ]]; then
  if grep -q '^APP_URL=' "$ENV_FILE"; then
    perl -0pi -e 's#^APP_URL=.*$#APP_URL=http://mineos.test#m' "$ENV_FILE"
  else
    printf '\nAPP_URL=http://mineos.test\n' >> "$ENV_FILE"
  fi
fi

echo "Levantando proxy local con Caddy..."
caddy validate --config "$CADDYFILE" >/dev/null

if systemctl is-active --quiet caddy 2>/dev/null; then
  echo "Caddy del sistema detectado."
  echo "Si ya agregaste el bloque de mineos a /etc/caddy/Caddyfile, aplica:"
  echo "  sudo systemctl restart caddy"
elif ss -ltn '( sport = :80 )' | grep -q ':80'; then
  echo "El puerto 80 ya esta en uso por otro proceso."
  echo "Integra $CADDYFILE en el proxy principal antes de probar mineos.test."
else
  caddy start --config "$CADDYFILE" >/dev/null
fi

echo "Limpiando config Laravel..."
cd "$ROOT_DIR"
php artisan config:clear >/dev/null

echo
echo "Listo."
echo "Web:  http://mineos.test"
echo "API:  http://mineos.test/api/v1/health"
echo "Host backend real: http://127.0.0.1:8000"
