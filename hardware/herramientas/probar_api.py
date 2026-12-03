#!/usr/bin/env python3
"""
TECKEY — prueba la API del ESP32 en tu VPS (o en local) SIN el hardware.
Firma las solicitudes igual que el firmware (HMAC-SHA256), así que si esto pasa,
el ESP32 también debería poder hablar con el servidor.

Requisitos:  pip install requests

Uso:
  python3 probar_api.py pruebas        --base https://teckey.tudominio.com --device ESP32-A001 --secret <64hex>
  python3 probar_api.py identificar 5  --base ... --device ... --secret ...     (simula poner la huella #5)
  python3 probar_api.py virtual        --base ... --device ... --secret ...     (finge ser el ESP32: latidos + comandos)

También puedes poner los datos en variables de entorno:
  TECKEY_BASE, TECKEY_DEVICE, TECKEY_SECRET
"""
import argparse, hashlib, hmac, json, os, sys, time, uuid

try:
    import requests
except ImportError:
    sys.exit('Falta la librería requests:  pip install requests')

VERDE, ROJO, AMARILLO, FIN = '\033[32m', '\033[31m', '\033[33m', '\033[0m'


class Cliente:
    def __init__(self, base, device, secret, verificar_tls=True):
        self.base, self.device, self.secret, self.verify = base.rstrip('/'), device, secret, verificar_tls

    def rid(self):
        return f'{self.device}-py-{uuid.uuid4().hex[:12]}'

    def post(self, ruta, cuerpo, *, device=None, secret=None, ts=None, firma=None, raw=None):
        raw = raw if raw is not None else json.dumps(cuerpo, separators=(',', ':'), ensure_ascii=False)
        ts = str(ts if ts is not None else int(time.time()))
        clave = (secret or self.secret).encode()
        if firma is None:
            firma = hmac.new(clave, f'{ts}\n{ruta}\n{raw}'.encode(), hashlib.sha256).hexdigest()
        h = {'Content-Type': 'application/json', 'X-Device-Id': device or self.device,
             'X-Timestamp': ts, 'X-Signature': firma}
        r = requests.post(self.base + ruta, data=raw.encode(), headers=h, timeout=10, verify=self.verify)
        try:
            j = r.json()
        except ValueError:
            j = {'_texto': r.text[:300]}
        return r.status_code, j, r.headers


def pruebas(c: Cliente):
    ok_total, fallas = 0, 0

    def check(nombre, cond, detalle=''):
        nonlocal ok_total, fallas
        if cond:
            ok_total += 1
            print(f'  {VERDE}✔{FIN} {nombre}')
        else:
            fallas += 1
            print(f'  {ROJO}✘ {nombre}{FIN}  {detalle}')

    print(f'\nProbando {c.base} con el dispositivo {c.device}\n')

    try:
        code, j, _ = c.post('/api/esp32/heartbeat', {'request_id': c.rid(), 'fw': 'py-test', 'ip': '0.0.0.0',
                                                     'rssi': -50, 'uptime_s': 1, 'tamper': False, 'templates': 0})
    except requests.exceptions.SSLError as e:
        sys.exit(f'{ROJO}Error de HTTPS: {e}{FIN}\nRevisa el certificado del dominio (certbot).')
    except requests.exceptions.ConnectionError as e:
        sys.exit(f'{ROJO}No se pudo conectar: {e}{FIN}\nRevisa la URL, el DNS y que el puerto 443 esté abierto.')
    check('heartbeat responde 200 con success', code == 200 and j.get('success') is True, f'{code} {j}')
    check('heartbeat trae server_time, device y command', all(k in j for k in ('server_time', 'device', 'command')), str(j))
    if 'server_time' in j:
        check('reloj del servidor a menos de 60 s', abs(int(j['server_time']) - time.time()) < 60, f"server_time={j['server_time']}")
    if j.get('command'):
        print(f'  {AMARILLO}! Hay un comando pendiente ({j["command"]}). Se marcó como ENVIADO; volverá a PENDIENTE en 2 min.{FIN}')

    code, j, _ = c.post('/api/esp32/identify', {'request_id': c.rid(), 'fingerprint_id': None, 'confidence': 0})
    check('identify con huella no reconocida → UNKNOWN_FINGERPRINT', code == 200 and j.get('authorized') is False and j.get('code') == 'UNKNOWN_FINGERPRINT', f'{code} {j}')
    claves = ('success', 'authorized', 'code', 'message', 'teacher', 'classroom', 'open_ms', 'lcd')
    check('identify trae todos los campos del contrato', all(k in j for k in claves), f'faltan: {[k for k in claves if k not in j]}')
    lcd = j.get('lcd') or {}
    check('textos de la LCD de 16 caracteres o menos', len(str(lcd.get('l1', ''))) <= 16 and len(str(lcd.get('l2', ''))) <= 16, str(lcd))
    check('open_ms es 0 cuando no autoriza', j.get('open_ms') == 0, str(j.get('open_ms')))

    cuerpo = {'request_id': c.rid(), 'fingerprint_id': None, 'confidence': 0}
    raw = json.dumps(cuerpo, separators=(',', ':'))
    c1, j1, _ = c.post('/api/esp32/identify', None, raw=raw)
    c2, j2, h2 = c.post('/api/esp32/identify', None, raw=raw)
    check('solicitud repetida devuelve la misma respuesta', c1 == c2 and j1 == j2, f'{c1}/{c2}')
    check('solicitud repetida trae X-Replay: 1', h2.get('X-Replay') == '1', str(dict(h2)))

    code, j, _ = c.post('/api/esp32/identify', {'request_id': c.rid(), 'fingerprint_id': None}, firma='0' * 64)
    check('firma falsa → 401 BAD_SIGNATURE', code == 401 and j.get('code') == 'BAD_SIGNATURE', f'{code} {j}')

    code, j, _ = c.post('/api/esp32/identify', {'request_id': c.rid(), 'fingerprint_id': None}, ts=int(time.time()) - 3600)
    check('hora vieja (1 h) → 401 EXPIRED_TIMESTAMP', code == 401 and j.get('code') == 'EXPIRED_TIMESTAMP', f'{code} {j}')

    code, j, _ = c.post('/api/esp32/identify', {'request_id': c.rid(), 'fingerprint_id': None}, device='ESP32-NO-EXISTE')
    check('dispositivo no registrado → 401 DEVICE_UNAUTHORIZED', code == 401 and j.get('code') == 'DEVICE_UNAUTHORIZED', f'{code} {j}')

    code, j, _ = c.post('/api/esp32/identify', {'request_id': 'tiene espacios!', 'fingerprint_id': None})
    check('request_id inválido → 400 INVALID_REQUEST', code == 400 and j.get('code') == 'INVALID_REQUEST', f'{code} {j}')

    code, j, _ = c.post('/api/esp32/identify', {'request_id': c.rid(), 'fingerprint_id': 999})
    check('fingerprint_id fuera de rango → 400', code == 400, f'{code} {j}')

    code, j, _ = c.post('/api/esp32/event', {'request_id': c.rid(), 'type': 'STUDENT_CALL', 'detail': 'prueba desde python'})
    check('evento STUDENT_CALL → 200', code == 200 and j.get('success') is True, f'{code} {j}')
    code, j, _ = c.post('/api/esp32/event', {'request_id': c.rid(), 'type': 'INVENTADO', 'detail': ''})
    check('evento con type desconocido → 400', code == 400, f'{code} {j}')

    print(f'\nResultado: {VERDE}{ok_total} bien{FIN}, {(ROJO if fallas else VERDE)}{fallas} mal{FIN}')
    print('Los eventos de esta prueba aparecen en el panel como ESP32_REAL con detalle "prueba desde python" o confianza=0.')
    return 1 if fallas else 0


def identificar(c: Cliente, fid):
    code, j, _ = c.post('/api/esp32/identify', {'request_id': c.rid(), 'fingerprint_id': fid, 'confidence': 100})
    color = VERDE if j.get('authorized') else ROJO
    print(f'HTTP {code}  {color}{j.get("code")}{FIN}  {j.get("message")}')
    print(json.dumps(j, indent=2, ensure_ascii=False))


def virtual(c: Cliente):
    print('ESP32 virtual: latido cada 5 s. Crea comandos en el panel y mira cómo se responden. Ctrl+C para salir.')
    inicio = time.time()
    while True:
        code, j, _ = c.post('/api/esp32/heartbeat', {'request_id': c.rid(), 'fw': 'virtual', 'ip': '0.0.0.0', 'rssi': -55,
                                                     'uptime_s': int(time.time() - inicio), 'tamper': False, 'templates': 0})
        cmd = j.get('command') if code == 200 else None
        print(f'[{time.strftime("%H:%M:%S")}] latido {code}' + (f'  → comando {cmd}' if cmd else ''))
        if cmd:
            time.sleep(2)
            ok = cmd.get('type') in ('ENROLL', 'DELETE', 'OPEN')
            msg = {'ENROLL': 'Huella guardada (virtual)', 'DELETE': 'Huella borrada (virtual)', 'OPEN': 'Puerta abierta (virtual)'}.get(cmd.get('type'), 'Comando desconocido')
            code, j, _ = c.post('/api/esp32/command-result', {'request_id': c.rid(), 'command_id': cmd['id'], 'ok': ok,
                                                              'fingerprint_id': cmd.get('fingerprint_id') or 0, 'message': msg})
            print(f'           resultado enviado: {code} {j.get("code")}')
        time.sleep(5)


if __name__ == '__main__':
    ap = argparse.ArgumentParser(description='Pruebas de la API TECKEY ↔ ESP32')
    ap.add_argument('modo', choices=['pruebas', 'identificar', 'virtual'])
    ap.add_argument('huella', nargs='?', type=int, help='posición de la huella (modo identificar)')
    ap.add_argument('--base', default=os.getenv('TECKEY_BASE'))
    ap.add_argument('--device', default=os.getenv('TECKEY_DEVICE'))
    ap.add_argument('--secret', default=os.getenv('TECKEY_SECRET'))
    ap.add_argument('--sin-verificar-tls', action='store_true', help='solo para pruebas con certificado autofirmado')
    a = ap.parse_args()
    if not (a.base and a.device and a.secret):
        ap.error('faltan --base, --device y --secret (o las variables TECKEY_BASE, TECKEY_DEVICE, TECKEY_SECRET)')
    cli = Cliente(a.base, a.device, a.secret, verificar_tls=not a.sin_verificar_tls)
    if a.modo == 'pruebas':
        sys.exit(pruebas(cli))
    if a.modo == 'identificar':
        identificar(cli, a.huella)
    else:
        try:
            virtual(cli)
        except KeyboardInterrupt:
            pass
