#!/usr/bin/env python3
"""Cambia SOLO el bloque HTTPS de teckey.site en /etc/nginx/sites-available/dominios
para que sirva la web PHP de TECKEY. Conserva listen, server_name y el certificado de certbot.
Uso: sudo python3 nginx_teckey.py [archivo]"""
import sys, shutil, time

ARCHIVO = sys.argv[1] if len(sys.argv) > 1 else "/etc/nginx/sites-available/dominios"
NUEVO = """
    # ===== TECKEY (web PHP + API ESP32) =====
    root /var/www/teckey/public;
    index index.php;
    client_max_body_size 10m;

    location / {
        try_files $uri $uri/ /index.php?url=$uri&$args;
    }
    location ~ \\.php$ {
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:/run/php/php8.2-fpm.sock;
    }
    location ~ /\\.(?!well-known) { deny all; }
"""
CONSERVAR = ("listen", "server_name", "ssl_certificate", "ssl_certificate_key",
             "include /etc/letsencrypt", "ssl_dhparam")

def bloques(texto):
    """Devuelve (inicio, fin) de cada bloque 'server { ... }' de primer nivel."""
    res, i, n = [], 0, len(texto)
    while i < n:
        j = texto.find("server", i)
        if j < 0:
            break
        k = j + 6
        while k < n and texto[k] in " \t\r\n":
            k += 1
        linea_ini = texto.rfind("\n", 0, j) + 1
        comentado = "#" in texto[linea_ini:j]
        if k < n and texto[k] == "{" and not comentado and (j == 0 or texto[j-1] in " \t\n;}"):
            nivel, m = 0, k
            while m < n:
                c = texto[m]
                if c == "#":
                    m = texto.find("\n", m)
                    if m < 0: m = n
                    continue
                if c == "{": nivel += 1
                elif c == "}":
                    nivel -= 1
                    if nivel == 0:
                        res.append((j, m + 1)); break
                m += 1
            i = m + 1
        else:
            i = j + 6
    return res

texto = open(ARCHIVO).read()
objetivo = None
for a, b in bloques(texto):
    blk = texto[a:b]
    nombres = [l.strip() for l in blk.splitlines() if l.strip().startswith("server_name")]
    es_principal = any(("teckey.site" in l) and not any(s in l for s in ("noe.", "juan.", "diego.", "jhordan.", "tommy.", "marcia.")) for l in nombres)
    if es_principal and "443" in blk:
        objetivo = (a, b); break

if not objetivo:
    sys.exit("No encontre el bloque HTTPS (443) de teckey.site. No se cambio nada.")

a, b = objetivo
blk = texto[a:b]
cuerpo = blk[blk.index("{") + 1: blk.rindex("}")]
# Solo líneas de primer nivel que se conservan (listen, server_name, certificados)
nivel, guardar = 0, []
for linea in cuerpo.splitlines():
    s = linea.strip()
    if nivel == 0 and s.startswith(CONSERVAR):
        guardar.append("    " + s)
    nivel += linea.count("{") - linea.count("}")

nuevo_blk = "server {\n" + "\n".join(guardar) + "\n" + NUEVO + "}"
respaldo = ARCHIVO + ".antes_teckey_" + time.strftime("%Y%m%d%H%M%S")
shutil.copy(ARCHIVO, respaldo)
open(ARCHIVO, "w").write(texto[:a] + nuevo_blk + texto[b:])
print("Respaldo:", respaldo)
print("Bloque nuevo de teckey.site:\n" + nuevo_blk)
