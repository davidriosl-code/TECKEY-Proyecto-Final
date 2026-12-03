#!/bin/bash
# Instala el código de TECKEY. La base y HTTPS se preparan según LEEME.md.
set -euo pipefail
cd "$(dirname "$0")/.."
[ "$(id -u)" = 0 ] || { echo 'Ejecutar con sudo'; exit 1; }
[ -f deploy/env.vps ] || { echo 'Falta el archivo privado deploy/env.vps'; exit 1; }
if [ -e /var/www/teckey/.env ]; then
  echo 'Ya existe una instalación: usa deploy/actualizar.sh'; exit 1
fi
apt-get update
apt-get install -y php8.2-fpm php8.2-pgsql php8.2-mbstring php8.2-curl nginx postgresql curl python3
install -d -m 755 /var/www/teckey
cp -r app public scripts database /var/www/teckey/
chown -R root:www-data /var/www/teckey
chmod -R go-w /var/www/teckey
install -o root -g www-data -m 640 deploy/env.vps /var/www/teckey/.env
systemctl enable --now php8.2-fpm
# La configuración Nginx y la inicialización de PostgreSQL son pasos separados.
echo 'Código instalado. Sigue deploy/LEEME.md para PostgreSQL, HTTPS y pruebas.'
