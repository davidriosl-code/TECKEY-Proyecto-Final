<?php
/** Seguridad del ESP32: nonce de un solo uso + firma HMAC-SHA256 en la petición y en la respuesta. */
class Firma {
  const VIDA = 30; // segundos que dura un nonce

  static function firmar($texto) { return hash_hmac('sha256', $texto, API_SECRETO); }

  // Crea un nonce aleatorio y lo guarda. Se guarda en la base de datos para que funcione también con varios servidores (AWS).
  static function nuevoNonce() {
    Database::q("CREATE TABLE IF NOT EXISTS api_nonces (nonce CHAR(32) PRIMARY KEY, created_at DATETIME DEFAULT CURRENT_TIMESTAMP, INDEX(created_at))");
    Database::q("DELETE FROM api_nonces WHERE created_at < NOW() - INTERVAL '120 seconds'");
    $n = bin2hex(random_bytes(16));
    Database::q("INSERT INTO api_nonces (nonce) VALUES (?)", [$n]);
    return $n;
  }

  // Devuelve el nonce si la firma es correcta y el nonce estaba vigente (lo consume); si no, null.
  // Texto firmado: nonce|accion|cuerpo
  static function verificar($accion, $cuerpo) {
    $nonce = $_SERVER['HTTP_X_NONCE'] ?? ''; $firma = $_SERVER['HTTP_X_FIRMA'] ?? '';
    if (!preg_match('/^[a-f0-9]{32}$/', $nonce)) return null;
    if (!hash_equals(self::firmar("$nonce|$accion|$cuerpo"), $firma)) return null;
    // DELETE es atómico: si dos mensajes usan el mismo nonce, solo uno borra la fila y gana.
    $s = Database::q("DELETE FROM api_nonces WHERE nonce=? AND created_at >= NOW() - INTERVAL '" . (int)self::VIDA . " seconds'", [$nonce]);
    return $s->rowCount() === 1 ? $nonce : null;
  }
}
