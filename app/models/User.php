<?php
/** Modelo de usuarios: búsqueda, autenticación y actualización de contraseñas. */
class User {
  static function find($u) {
    return Database::q("SELECT * FROM users WHERE username=?", [$u])->fetch();
  }

  static function findById($id) {
    return Database::q("SELECT * FROM users WHERE id=?", [$id])->fetch();
  }

  /**
   * Busca un usuario por correo electrónico (en users o professors) o por nombre de usuario.
   */
  static function findByEmailOrUsername($identifier) {
    $id = trim(strtolower($identifier));
    if ($id === '') return null;
    return Database::q(
      "SELECT u.*, COALESCE(u.email, p.email) AS resolved_email, COALESCE(u.name, CONCAT(p.first_name, ' ', p.last_name)) AS display_name
       FROM users u
       LEFT JOIN professors p ON p.id = u.professor_id
       WHERE LOWER(u.email) = ? OR LOWER(p.email) = ? OR LOWER(u.username) = ?
       LIMIT 1",
      [$id, $id, $id]
    )->fetch() ?: null;
  }

  /**
   * Actualiza la contraseña del usuario utilizando el algoritmo estándar de hash de PHP (bcrypt).
   */
  static function updatePassword($userId, $newPassword) {
    $hash = password_hash($newPassword, PASSWORD_DEFAULT);
    Database::q("UPDATE users SET password = ? WHERE id = ?", [$hash, $userId]);
    return true;
  }
}
