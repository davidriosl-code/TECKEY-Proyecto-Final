# TECKEY

Sistema de control de acceso a aulas para instituciones educativas. Menos llaves, más tiempo para enseñar.

## Funciones

- Administración de docentes, aulas, horarios y dispositivos.
- Portal docente y solicitudes de recuperación de clases.
- Inicio de sesión, activación de cuentas y recuperación de contraseña.
- API para integración con ESP32, autenticación por dispositivo y registro de accesos.
- Interfaz web adaptable para escritorio y móvil.

## Tecnologías

PHP MVC, PostgreSQL, PDO, HTML, CSS, JavaScript, Nginx y ESP32 mediante HTTPS y API firmada.

## Instalación y documentación

- [Guía de instalación y despliegue VPS](deploy/LEEME.md)
- [Arquitectura y estructura](docs/ESTRUCTURA.md)
- [Contrato de comunicación ESP32](hardware/docs/CONTRATO_API_ESP32.md)
- [Variables de entorno de ejemplo](deploy/env.vps.example)
- [Esquema PostgreSQL](deploy/teckey_pg.sql)

Para el entorno local, copia `.env.example` como `.env`, configura PostgreSQL e importa el esquema en una base nueva. Desde la raíz, ejecuta `php -S localhost:8080 -t public public/router.php`. Crea un administrador autorizado y configura datos de prueba antes de iniciar sesión. Para producción sigue la guía VPS.

## Pruebas

```bash
php tests/auth.php
php tests/horarios.php
php tests/dispositivos.php
```

El estado del despliegue real y de las pruebas físicas debe verificarse en el servidor y con el prototipo; estos comandos no son evidencia de una ejecución exitosa.

## Equipo

Proyecto académico de Diseño y Desarrollo de Software, TECSUP, 2026. Curso Construcción y Pruebas de Software.

- David Nikolas Ríos Luque
- Diego Alonso Luque Quicaña
- Juan Manuel Ramírez Condori
- Noe Kraler Alvarez Huallpa
- Jhordan Sullca Avalos

No se publican credenciales ni datos personales de producción. El firmware del ESP32 no está incluido en esta versión.
