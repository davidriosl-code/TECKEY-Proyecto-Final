# Estructura de TECKEY

La aplicación PHP utiliza MVC. El navegador llama al controlador frontal `public/index.php`, que delega en controladores y modelos. PDO consulta PostgreSQL; los controladores devuelven vistas HTML o JSON. Los archivos JavaScript presentan la información a administradores y docentes.

```mermaid
flowchart LR
    A[Navegador administrador o docente] -->|HTTPS| B[Nginx]
    E[ESP32] -->|HTTPS y firma HMAC| B
    B --> C[PHP FPM y controladores MVC]
    C --> D[Modelos y PDO]
    D --> P[(PostgreSQL)]
    C --> S[SMTP opcional]
```

- `app/controllers`: autenticación, paneles, aulas, docentes, solicitudes y API.
- `app/models`: reglas de horarios, acceso, dispositivos y usuarios.
- `app/views` y `public`: vistas, recursos y scripts de interfaz.
- `deploy`: esquema PostgreSQL, configuración y scripts de publicación.
- `tests`: pruebas locales y comprobaciones HTTP.

El dispositivo envía solicitudes firmadas a `/api/esp32/`. Las rutas, cuerpos JSON y cabeceras se documentan en el contrato de API. El firmware físico no estaba incluido en el ZIP de esta versión. No se incluyen claves, registros reales ni plantillas biométricas.
