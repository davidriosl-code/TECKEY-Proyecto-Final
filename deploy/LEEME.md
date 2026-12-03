# Despliegue de TECKEY en VPS

Versión PHP MVC con PostgreSQL y Nginx. Las instrucciones usan Linux con PHP 8.2 y PostgreSQL 16 disponibles en los repositorios del sistema. Si tu distribución usa otra versión de PHP, adapta el paquete, servicio y socket FPM. No ejecutes sobre producción sin respaldo y autorización.

## 1. Descargar y configurar

```bash
git clone https://github.com/davidriosl-code/TECKEY-Proyecto-Final.git
cd TECKEY-Proyecto-Final
umask 077
cp deploy/env.vps.example deploy/env.vps
chmod 600 deploy/env.vps
```

Edita `deploy/env.vps` con el dominio HTTPS, base `teckey`, usuario `teckey_app`, contraseña de base de datos y los secretos de la API. Genera valores aleatorios independientes, por ejemplo con `openssl rand -hex 32`. Para `DEVICE_SECRET_KEY` se requieren 32 bytes (64 caracteres hex). Configura SMTP solo si se dispone de un servidor autorizado. No publiques el archivo privado ni las credenciales del hardware.

```bash
sudo bash deploy/instalar.sh
```

## 2. Base de datos (instalación nueva)

El SQL publicado contiene únicamente el esquema, sin usuarios ni datos de producción. Si la base existe, realiza un respaldo y omite la creación/importación; revisa las migraciones con el administrador.

```bash
sudo -u postgres psql -v ON_ERROR_STOP=1 -f deploy/01_roles.sql
sudo -u postgres psql
```

Dentro de psql, configura la contraseña de `teckey_app` con `\password teckey_app` (debe coincidir con `DB_PASS`). En una instancia nueva, crea la base y la extensión, y sal con `\q`:

```sql
CREATE DATABASE teckey OWNER teckey_admin;
ALTER DATABASE teckey SET timezone TO 'America/Lima';
\c teckey
CREATE EXTENSION IF NOT EXISTS btree_gist;
\q
```

Importa el esquema en la base nueva con un administrador y concede únicamente los permisos necesarios. La pertenencia de `teckey_app` a `teckey_admin` se retira para que el usuario web no tenga privilegios de administración.

```bash
sudo -u postgres psql -v ON_ERROR_STOP=1 -d teckey < deploy/teckey_pg.sql
sudo -u postgres psql -v ON_ERROR_STOP=1 -d teckey <<'SQL'
REVOKE teckey_admin FROM teckey_app;
GRANT CONNECT ON DATABASE teckey TO teckey_app;
GRANT USAGE ON SCHEMA public TO teckey_app;
GRANT SELECT, INSERT, UPDATE, DELETE ON ALL TABLES IN SCHEMA public TO teckey_app;
GRANT USAGE, SELECT ON ALL SEQUENCES IN SCHEMA public TO teckey_app;
SQL
```

Crea el primer administrador con el responsable del sistema. Genera un hash de contraseña con `password_hash` de PHP (sin guardar la contraseña en el repositorio), e inserta en `users` un nombre, usuario, hash, rol `admin` e `is_active=1`. No uses cuentas de demostración en producción. Configura ciclos, aulas, horarios y docentes antes de probar el acceso físico.

## 3. Nginx y HTTPS

Apunta el DNS del dominio a la VPS. Configura un certificado TLS válido (por ejemplo con Certbot). El directorio público debe ser `/var/www/teckey/public`, no la raíz del proyecto. En el bloque HTTPS del sitio, configura:

```nginx
root /var/www/teckey/public;
index index.php;
client_max_body_size 10m;
location / {
    try_files $uri $uri/ /index.php?url=$uri&$args;
}
location ~ \.php$ {
    include snippets/fastcgi-php.conf;
    fastcgi_pass unix:/run/php/php8.2-fpm.sock;
}
location ~ /\.(?!well-known) { deny all; }
```

El archivo `nginx_teckey.py` es el auxiliar original para la configuración previa de teckey.site; modifica un archivo Nginx existente y crea un respaldo. Úsalo únicamente si la estructura de tu servidor coincide y tienes autorización. En una VPS nueva, configura un virtual host manualmente. Antes de recargar: `sudo nginx -t && sudo systemctl reload nginx`. Mantén PostgreSQL accesible solo desde las redes autorizadas.

## 4. Validar y actualizar

```bash
php tests/auth.php
php tests/horarios.php
php tests/dispositivos.php
bash tests/despliegue.sh https://tu-dominio.example
```

Los resultados deben verificarse en el entorno real. Las pruebas locales no sustituyen las pruebas con PostgreSQL, SMTP, navegador móvil y el ESP32 físico. El contrato de API está en `hardware/docs/CONTRATO_API_ESP32.md`.

Para actualizar, respalda datos y código, revisa cambios, ejecuta `git pull --ff-only origin main` y `sudo bash deploy/actualizar.sh`. Aplica migraciones por separado cuando corresponda. No borres la base para actualizar el código.
