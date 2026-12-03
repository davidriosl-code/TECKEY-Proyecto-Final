<?php
// Prueba local: php tests/dispositivos.php. No usa dispositivos ni datos reales.
define('DEVICE_SECRET_KEY', bin2hex(random_bytes(32)));
define('API_SECRETO', bin2hex(random_bytes(32)));
require __DIR__ . '/../app/core/DeviceSecrets.php';
require __DIR__ . '/../app/models/Firma.php';
function comprobar($ok, $mensaje) {
    if (!$ok) throw new RuntimeException($mensaje);
}
comprobar(DeviceSecrets::configured(), 'Clave de prueba invalida');
$secret = DeviceSecrets::generate();
comprobar(strlen($secret) === 64 && ctype_xdigit($secret), 'Formato del secreto');
$encrypted = DeviceSecrets::encrypt($secret);
comprobar(DeviceSecrets::decrypt($encrypted) === $secret, 'No se recupero el secreto');
comprobar(DeviceSecrets::encrypt($secret) !== $encrypted, 'El nonce debe cambiar');
$raw = base64_decode($encrypted, true);
$raw[strlen($raw)-1] = chr(ord($raw[strlen($raw)-1]) ^ 1);
$rejected = false;
try { DeviceSecrets::decrypt(base64_encode($raw)); } catch (RuntimeException $e) { $rejected = true; }
comprobar($rejected, 'Se acepto un secreto alterado');
$msg = 'nonce|comando|aula=PRUEBA';
comprobar(Firma::firmar($msg) === hash_hmac('sha256', $msg, API_SECRETO), 'Firma incorrecta');
comprobar(Firma::firmar($msg) !== Firma::firmar($msg . 'x'), 'La firma debe cambiar');
echo "7 comprobaciones correctas de cifrado y firma\n";
