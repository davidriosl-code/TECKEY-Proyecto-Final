<?php
/** Modelo para tokens criptográficos seguros de recuperación de contraseñas. */
class PasswordReset {

  /**
   * Genera un token criptográficamente seguro, guarda su hash SHA-256 e invalida tokens previos.
   *
   * @param int $userId
   * @param int $ttlSeconds Tiempo de vida en segundos (por defecto 3600 = 1 hora).
   * @return string Token en texto plano (para el enlace de correo).
   */
  static function create($userId, $ttlSeconds = 3600) {
    // 1. Token criptográficamente seguro de 64 caracteres hex (256 bits de entropía)
    $token = bin2hex(random_bytes(32));
    $tokenHash = hash('sha256', $token);
    $expiresAt = date('Y-m-d H:i:s', time() + $ttlSeconds);

    // 2. Invalidar cualquier token pendiente anterior para este usuario (uso único estricto)
    Database::q("UPDATE password_resets SET used_at = NOW() WHERE user_id = ? AND used_at IS NULL", [$userId]);

    // 3. Almacenar únicamente el HASH del token, nunca el token en claro
    Database::q("INSERT INTO password_resets (user_id, token_hash, expires_at) VALUES (?, ?, ?)", [
      $userId,
      $tokenHash,
      $expiresAt
    ]);

    return $token;
  }

  /**
   * Verifica el estado de un token: si es válido, si expiró o si ya fue utilizado.
   *
   * @param string $token
   * @return array ['valid' => bool, 'reason' => string|null, 'data' => array|null]
   */
  static function verify($token) {
    if (empty($token) || !is_string($token)) {
      return ['valid' => false, 'reason' => 'invalid', 'data' => null];
    }

    $tokenHash = hash('sha256', $token);
    $row = Database::q("SELECT * FROM password_resets WHERE token_hash = ? LIMIT 1", [$tokenHash])->fetch();

    if (!$row) {
      return ['valid' => false, 'reason' => 'invalid', 'data' => null];
    }

    if (!empty($row['used_at'])) {
      return ['valid' => false, 'reason' => 'used', 'data' => $row];
    }

    if (strtotime($row['expires_at']) < time()) {
      return ['valid' => false, 'reason' => 'expired', 'data' => $row];
    }

    return ['valid' => true, 'reason' => null, 'data' => $row];
  }

  /**
   * Marca el token como utilizado (un solo uso).
   *
   * @param string $token
   * @return bool
   */
  static function consume($token) {
    $tokenHash = hash('sha256', $token);
    $stmt = Database::q("UPDATE password_resets SET used_at = NOW() WHERE token_hash = ? AND used_at IS NULL", [$tokenHash]);
    return $stmt->rowCount() > 0;
  }
}
