#!/bin/bash
# Comprueba el login y el rechazo de una solicitud IoT no autenticada.
set -euo pipefail
base="${1:?Uso: bash tests/despliegue.sh https://dominio}"
base="${base%/}"
case "$base" in https://*) ;; *) echo 'Se requiere HTTPS'; exit 1;; esac
check() {
  local actual
  actual=$(curl --silent --show-error --max-time 15 --output /dev/null --write-out '%{http_code}' "$@")
  printf '%s: HTTP %s (esperado %s)\n' "$nombre" "$actual" "$esperado"
  [ "$actual" = "$esperado" ]
}
nombre=Login esperado=200 check "$base/login"
nombre='API sin firma' esperado=401 check -X POST -H 'Content-Type: application/json' --data '{}' "$base/api/esp32/heartbeat"
# El secreto debe quedar fuera del directorio público.
status=$(curl --silent --show-error --max-time 15 -o /dev/null -w '%{http_code}' "$base/.env")
case "$status" in 403|404) echo "Archivo .env protegido: HTTP $status";; *) echo "Revisar .env: HTTP $status"; exit 1;; esac
echo 'Comprobaciones HTTP completadas.'
