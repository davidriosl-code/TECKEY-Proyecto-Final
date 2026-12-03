<?php
/** Cifrado autenticado de secretos HMAC usando una clave local del entorno. */
class DeviceSecrets {
  private static function key(): string {
    $value = DEVICE_SECRET_KEY;
    if (preg_match('/^[a-f0-9]{64}$/i', $value)) $key = hex2bin($value);
    else $key = base64_decode($value, true);
    if ($key === false || strlen($key) !== SODIUM_CRYPTO_SECRETBOX_KEYBYTES) {
      throw new RuntimeException('DEVICE_SECRET_KEY falta o no contiene 32 bytes (base64 o 64 caracteres hex).');
    }
    return $key;
  }
  static function configured(): bool {
    try { self::key(); return true; } catch (Throwable $e) { return false; }
  }
  static function generate(): string { return bin2hex(random_bytes(32)); }
  static function encrypt(string $secret): string {
    $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
    return base64_encode($nonce . sodium_crypto_secretbox($secret, $nonce, self::key()));
  }
  static function decrypt(string $ciphertext): string {
    $n = SODIUM_CRYPTO_SECRETBOX_NONCEBYTES;
    $raw = base64_decode($ciphertext, true); if ($raw !== false) $ciphertext = $raw;
    if (strlen($ciphertext) <= $n) throw new RuntimeException('Secreto cifrado inválido.');
    $plain = sodium_crypto_secretbox_open(substr($ciphertext, $n), substr($ciphertext, 0, $n), self::key());
    if ($plain === false) throw new RuntimeException('No se pudo descifrar el secreto del dispositivo.');
    return $plain;
  }
}
