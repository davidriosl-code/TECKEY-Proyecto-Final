# TECKEY — Contrato de la API entre el ESP32 y el servidor

Este documento es la **fuente de verdad** de la comunicación ESP32 ↔ servidor.
El firmware (`firmware/teckey_esp32`), el servidor de prueba (`servidor_prueba/`) y el script
`herramientas/probar_api.py` cumplen exactamente este contrato. La web real (PHP MVC) debe
implementarlo **igual**, sin cambiar nombres de campos, rutas ni códigos.

---

## 1. Idea general

- El **sensor guarda las plantillas** de las huellas (hasta ~300). El ESP32 solo obtiene un número
  (`fingerprint_id`, 1–300) cuando el sensor reconoce un dedo.
- El **servidor** guarda la relación `fingerprint_id + dispositivo → docente` y decide si abre:
  docente activo, horario vigente y aula correcta.
- **Nunca** viajan imágenes ni plantillas de huellas. El `fingerprint_id` no es una credencial.
- El ESP32 **solo abre** si el servidor responde `authorized: true`. Sin conexión, **no abre**
  (fail-secure). El botón SALIDA de adentro abre siempre, sin servidor.

Importante: el número de huella es **por sensor**. La huella 5 del aula A-101 no es la misma que
la huella 5 del aula B-203. Por eso la relación se guarda como `(device_id, fingerprint_id) → docente`.

---

## 2. Transporte y autenticación del dispositivo

- Método: `POST`, cuerpo `application/json` (UTF-8). En producción, **solo HTTPS**.
- Rutas (siempre empiezan con `/api/esp32/`):

| Ruta | Para qué |
|---|---|
| `/api/esp32/identify` | Consultar si una huella puede abrir |
| `/api/esp32/heartbeat` | Latido cada 30 s; el servidor puede devolver un comando pendiente |
| `/api/esp32/event` | Registrar eventos (botón SALIDA, alumno llama, antisabotaje, arranque…) |
| `/api/esp32/command-result` | Informar el resultado de un comando (enrolar, borrar, abrir) |

Si la web vive en una subcarpeta (por ejemplo `https://dominio.com/teckey/api/esp32/identify`),
el ESP32 se configura con `https://dominio.com/teckey` como base. La firma usa **solo** la parte
que empieza en `/api/esp32/`.

### Cabeceras obligatorias

| Cabecera | Valor |
|---|---|
| `Content-Type` | `application/json` |
| `X-Device-Id` | Identificador del dispositivo, por ejemplo `ESP32-A001` |
| `X-Timestamp` | Hora Unix en segundos (UTC), obtenida por NTP |
| `X-Signature` | `hex(HMAC_SHA256(secreto_del_dispositivo, mensaje))`, 64 caracteres en minúsculas |

### Mensaje que se firma

```
mensaje = X-Timestamp + "\n" + ruta + "\n" + cuerpo_crudo
```

- `ruta` = por ejemplo `/api/esp32/identify` (sin dominio, sin subcarpeta, sin `?`).
- `cuerpo_crudo` = los bytes exactos del cuerpo enviado (no se vuelve a serializar).

Ejemplo en PHP del lado del servidor:

```php
$raw  = file_get_contents('php://input');
$msg  = $_SERVER['HTTP_X_TIMESTAMP'] . "\n" . $ruta . "\n" . $raw;
$esperada = hash_hmac('sha256', $msg, $secretoDelDispositivo);
$valida = hash_equals($esperada, strtolower($_SERVER['HTTP_X_SIGNATURE'] ?? ''));
```

### Orden de validación en el servidor

1. `X-Device-Id` existe → si no: **401** `DEVICE_UNAUTHORIZED`.
2. Firma válida → si no: **401** `BAD_SIGNATURE`.
3. `|ahora − X-Timestamp| ≤ 120 s` → si no: **401** `EXPIRED_TIMESTAMP`.
4. Dispositivo activo → si no: **403** `DEVICE_INACTIVE`.
5. JSON válido y con `request_id` (1–64 caracteres `[A-Za-z0-9_-]`) → si no: **400** `INVALID_REQUEST`.
6. **Solicitud repetida**: si ese `request_id` ya se procesó para ese dispositivo en los últimos
   10 minutos, se devuelve **la misma respuesta guardada** (mismo código HTTP y mismo cuerpo)
   y la cabecera `X-Replay: 1`. No se vuelve a registrar el evento ni a ejecutar la lógica.
   Así un reintento por corte de red no duplica nada.
7. Se actualiza `ultima_comunicacion` del dispositivo en **todas** las rutas.

El secreto de cada dispositivo es una cadena aleatoria de 32 bytes o más (64 hex). El servidor lo
necesita en claro para calcular el HMAC: guárdalo cifrado con una clave del `.env`, nunca en el
código ni en el repositorio. Se muestra una sola vez al registrar el dispositivo.

### Formato común de respuesta

Toda respuesta es JSON con, como mínimo:

```json
{ "success": true, "code": "OK", "message": "texto corto" }
```

Las decisiones de negocio (acceso denegado, huella desconocida…) responden **HTTP 200** con
`success: true` y `authorized: false`. Los errores de autenticación o formato usan 4xx con
`success: false`. Errores internos: **500** con `code: "SERVER_ERROR"`.

---

## 3. `POST /api/esp32/identify`

Solicitud:

```json
{
  "request_id": "ESP32-A001-000123ab-9f3c",
  "fingerprint_id": 15,
  "confidence": 87
}
```

- `fingerprint_id`: entero 1–300, o `null` cuando el sensor leyó un dedo pero **no lo reconoció**.
  En ese caso el servidor solo registra el intento con `UNKNOWN_FINGERPRINT`.
- `confidence`: entero 0–500 que da el sensor (informativo).

Respuesta (siempre estos campos):

```json
{
  "success": true,
  "authorized": true,
  "code": "ACCESS_GRANTED",
  "message": "Acceso autorizado",
  "teacher": { "id": 1, "name": "Nombre del docente" },
  "classroom": { "id": 12, "code": "A-101" },
  "open_ms": 5000,
  "lcd": { "l1": "Bienvenido", "l2": "Prof. Nombre" }
}
```

| Campo | Regla |
|---|---|
| `teacher` | Objeto o `null` si no se identificó a nadie |
| `classroom` | Aula del dispositivo (o `null` si el dispositivo no tiene aula) |
| `open_ms` | Milisegundos que el relé queda activo. Solo si `authorized`; el ESP32 lo limita a 1000–10000. Con `authorized: false` debe ser `0` |
| `lcd.l1`, `lcd.l2` | Texto para la pantalla, **máximo 16 caracteres cada una**, sin tildes ni ñ (la LCD 1602 no las muestra bien) |

Códigos posibles (`code`):

| Código | authorized | Cuándo |
|---|---|---|
| `ACCESS_GRANTED` | true | Docente activo, con clase en esa aula ahora (con tolerancia, ver abajo) |
| `UNKNOWN_FINGERPRINT` | false | `fingerprint_id` null o sin docente asociado en ese dispositivo |
| `TEACHER_INACTIVE` | false | El docente existe pero está desactivado |
| `OUTSIDE_SCHEDULE` | false | El docente no tiene clase en este momento |
| `WRONG_CLASSROOM` | false | Tiene clase ahora, pero en otra aula |
| `NO_CLASSROOM` | false | El dispositivo no está asociado a ningún aula |

**Tolerancia de horario:** se permite entrar desde **15 minutos antes** del inicio hasta el
**fin** de la clase (configurable). Zona horaria del servidor: `America/Lima`.

Registro obligatorio de **cada** llamada a `identify` en la tabla de eventos de acceso con:
dispositivo, aula, pabellón, docente (si hay), `fingerprint_id`, fecha y hora del servidor,
`authorized`, `code`, origen `ESP32_REAL` (o `SIMULACION` cuando viene del simulador web).

El simulador web **debe llamar a la misma función de decisión** que usa esta ruta; solo cambia
el origen del evento.

---

## 4. `POST /api/esp32/heartbeat`

Solicitud (cada 30 s y al arrancar):

```json
{
  "request_id": "ESP32-A001-00012c3d-1a2b",
  "fw": "1.0.0",
  "ip": "192.168.1.50",
  "rssi": -61,
  "uptime_s": 3600,
  "tamper": false,
  "templates": 4
}
```

- `tamper`: `true` si la tapa de la caja del pasillo está abierta.
- `templates`: cuántas huellas tiene guardadas el sensor.

Respuesta:

```json
{
  "success": true,
  "code": "OK",
  "message": "ok",
  "server_time": 1763700000,
  "device": { "classroom_code": "A-101", "name": "Puerta A-101" },
  "command": null
}
```

`command` es `null` o **un** comando pendiente (el más antiguo):

```json
{ "id": 7, "type": "ENROLL", "fingerprint_id": 15 }
```

| `type` | Qué hace el ESP32 |
|---|---|
| `ENROLL` | Pide el dedo 2 veces en la LCD y guarda la huella en la posición `fingerprint_id` del sensor |
| `DELETE` | Borra la huella `fingerprint_id` del sensor |
| `OPEN` | Abre la puerta `open_ms` milisegundos (por defecto 5000). Solo un administrador puede crearlo |

Un comando entregado pasa a estado `ENVIADO`. Si en 2 minutos no llega su resultado, vuelve a
`PENDIENTE` (como máximo 3 intentos). La web lo crea desde el panel de dispositivos
(por ejemplo, «Registrar huella del docente X en este dispositivo»).

---

## 5. `POST /api/esp32/command-result`

```json
{
  "request_id": "ESP32-A001-00012c99-77aa",
  "command_id": 7,
  "ok": true,
  "fingerprint_id": 15,
  "message": "Huella guardada"
}
```

Si `type` era `ENROLL` y `ok` es `true`, el servidor guarda la asociación
`(dispositivo, fingerprint_id) → docente` que el administrador eligió al crear el comando.
Si `ok` es `false`, el comando queda `FALLIDO` con el `message` (por ejemplo
`"Las huellas no coinciden"`), para que el administrador lo vuelva a intentar.

Respuesta: `{ "success": true, "code": "OK", "message": "registrado" }`.

---

## 6. `POST /api/esp32/event`

```json
{
  "request_id": "ESP32-A001-00012d00-5e6f",
  "type": "EXIT_BUTTON",
  "detail": ""
}
```

| `type` | Significado |
|---|---|
| `BOOT` | El ESP32 arrancó (en `detail`: motivo del reinicio) |
| `EXIT_BUTTON` | Alguien abrió desde adentro con el botón SALIDA |
| `STUDENT_CALL` | Un alumno presionó el botón de afuera (vuelve del baño); el panel y el portal del docente lo muestran |
| `TAMPER_OPEN` | Se abrió la tapa de la caja del pasillo |
| `TAMPER_CLOSED` | Se volvió a cerrar |
| `SENSOR_ERROR` | El sensor de huella no responde (en `detail`: el error) |

Respuesta: `{ "success": true, "code": "OK", "message": "registrado" }`.
Un `type` que no está en la lista se rechaza con **400** `INVALID_REQUEST`.

---

## 7. Datos mínimos que necesita la web

| Tabla (nombre sugerido) | Campos clave |
|---|---|
| `dispositivos` | `id`, `device_id` (único), `nombre`, `aula_id`, `secreto_cifrado`, `activo`, `ultima_comunicacion`, `ultima_ip`, `firmware`, `rssi`, `tamper`, `huellas_en_sensor` |
| `huellas_docente` | `id`, `dispositivo_id`, `fingerprint_id`, `docente_id`, `activo`, `creado_en` — único (`dispositivo_id`, `fingerprint_id`) |
| `eventos_acceso` | `id`, `dispositivo_id`, `aula_id`, `docente_id` (null), `fingerprint_id` (null), `tipo` (IDENTIFY o el `type` del evento), `autorizado`, `codigo`, `origen` (`ESP32_REAL`/`SIMULACION`), `detalle`, `creado_en` |
| `solicitudes_dispositivo` | `dispositivo_id`, `request_id`, `http_code`, `respuesta_json`, `creado_en` — único (`dispositivo_id`, `request_id`); se purgan las de más de 10 min |
| `comandos_dispositivo` | `id`, `dispositivo_id`, `tipo`, `fingerprint_id`, `docente_id` (para ENROLL), `open_ms`, `estado` (PENDIENTE/ENVIADO/HECHO/FALLIDO), `intentos`, `resultado`, `creado_por`, `creado_en`, `actualizado_en` |

Los nombres pueden adaptarse al proyecto existente, pero **no** los campos JSON ni las rutas.

## Modo sin internet (firmware 1.1.0)

### POST /api/esp32/schedule
Mismo firmado que las demás rutas. Cuerpo: `{"request_id": "..."}`. Respuesta:

```json
{"success":true,"code":"OK","generated_at":1795370000,"classroom_code":"F202","tolerance_min":15,"open_ms":5000,
 "fingerprints":[{"f":1,"t":7,"n":"Profesor Demo","a":1}],
 "windows":[{"d":"2026-11-23","t":7,"s":530,"e":730}]}
```
- `fingerprints`: posición en el sensor (`f`), id del docente (`t`), nombre (`n`), activo (`a`).
- `windows`: clases del aula en los próximos 8 días (`d` fecha, `s`/`e` minuto del día de inicio/fin),
  ya con semana impar/par y recuperaciones aprobadas. El ESP32 lo guarda en `/horario.json` y lo
  actualiza cada 15 minutos.

### Evento OFFLINE_IDENTIFY (POST /api/esp32/event)
Lo que pasó en la puerta mientras no había internet. Se sube cuando vuelve la conexión:
`{"request_id":"...","type":"OFFLINE_IDENTIFY","detail":"posicion 1","fingerprint_id":1|null,"code":"ACCESS_GRANTED","at":<unix>}`.
`code` ∈ ACCESS_GRANTED, UNKNOWN_FINGERPRINT, TEACHER_INACTIVE, OUTSIDE_SCHEDULE. Se registra con la hora real (`at`).
