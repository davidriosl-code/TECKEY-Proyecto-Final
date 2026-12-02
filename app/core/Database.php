<?php
/** Conexión PDO única y función q() para ejecutar consultas con parámetros. */
class Database {
  private static $p;
  static function pdo() {
    return self::$p ??= new PDO('pgsql:host=' . DB_HOST_NAME . ';port=' . DB_PORT . ';dbname=' . DB_NAME, DB_USER, DB_PASS,
      [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES => true]);
  }
  static function q($sql, $p = []) { $s = self::pdo()->prepare($sql); $s->execute($p); return $s; }
}
