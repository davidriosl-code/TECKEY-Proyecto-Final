<?php
/** Datos de la base de datos, zona horaria, sesión y secreto compartido con el ESP32 (API_SECRETO). */

// Carga opcional de variables de entorno desde .env si existe
$envFile = dirname(dirname(__DIR__)) . '/.env';
if (file_exists($envFile)) {
    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) continue;
        [$k, $v] = explode('=', $line, 2);
        $k = trim($k);
        $v = trim($v, " \t\n\r\0\x0B\"'");
        if (getenv($k) === false) putenv("$k=$v");
    }
}

// El .env es la fuente de configuración. Los valores por defecto preservan
// la instalación local existente, pero permiten apuntar a la BD realmente usada.
define('DB_HOST', getenv('DB_HOST') ?: '127.0.0.1:3307');
define('DB_PORT', (int)(getenv('DB_PORT') ?: (str_contains(DB_HOST, ':') ? substr(DB_HOST, strrpos(DB_HOST, ':') + 1) : 3306)));
if (str_contains(DB_HOST, ':')) define('DB_HOST_NAME', substr(DB_HOST, 0, strrpos(DB_HOST, ':')));
else define('DB_HOST_NAME', DB_HOST);
define('DB_NAME', getenv('DB_NAME') ?: 'teckey_mvc');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') ?: '');
define('APP_URL', rtrim(getenv('APP_URL') ?: '', '/'));
date_default_timezone_set('America/Lima');
// API ESP32 firmada: no inicia ni depende de sesión.
$requestPath = trim((string)($_GET['url'] ?? ''), '/');
$isDeviceApi = str_starts_with($requestPath, 'api/esp32/');
if (!$isDeviceApi && session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['httponly'=>true,'samesite'=>'Strict','secure'=>!empty($_SERVER['HTTPS'])&&$_SERVER['HTTPS']!=='off']);
    @session_start();
    if (empty($_SESSION['csrf'])) $_SESSION['csrf']=bin2hex(random_bytes(32));
}

// Compatibilidad temporal con la API anterior; producción debe configurar el secreto.
define('API_SECRETO', getenv('TECKEY_SECRETO') ?: '');
define('DEVICE_SECRET_KEY', getenv('DEVICE_SECRET_KEY') ?: '');

// Configuración SMTP para recuperación de contraseñas
define('SMTP_HOST', getenv('SMTP_HOST') ?: '');
define('SMTP_PORT', (int)(getenv('SMTP_PORT') ?: 587));
define('SMTP_USER', getenv('SMTP_USER') ?: '');
define('SMTP_PASS', getenv('SMTP_PASS') ?: '');
define('SMTP_SECURE', strtolower(getenv('SMTP_SECURE') ?: 'tls'));
define('SMTP_FROM', getenv('SMTP_FROM') ?: (SMTP_USER ?: 'notificaciones@tecsup.edu.pe'));
define('SMTP_FROM_NAME', getenv('SMTP_FROM_NAME') ?: 'TECKEY Tecsup');
