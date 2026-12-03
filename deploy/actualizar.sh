#!/bin/bash
# Actualiza código sin cambiar la base ni las variables de entorno.
set -euo pipefail
cd "$(dirname "$0")/.."
[ "$(id -u)" = 0 ] || { echo 'Ejecutar con sudo'; exit 1; }
[ -f /var/www/teckey/.env ] || { echo 'Primero instala TECKEY'; exit 1; }
cp -r app public scripts /var/www/teckey/
chown -R root:www-data /var/www/teckey/app /var/www/teckey/public /var/www/teckey/scripts
chmod -R go-w /var/www/teckey/app /var/www/teckey/public /var/www/teckey/scripts
systemctl reload php8.2-fpm
echo 'Código actualizado. Ejecuta las pruebas de despliegue.'
