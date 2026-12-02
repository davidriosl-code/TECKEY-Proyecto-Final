<?php
// Ejecutar con php tests/auth.php (sin base de datos ni servidor SMTP).
require __DIR__ . '/../app/core/Controller.php';
require __DIR__ . '/../app/controllers/AuthController.php';
require __DIR__ . '/../app/core/Mailer.php';

class User {
  static function find($username) {
    return $username === 'docente_prueba' ? [
      'id' => 1, 'role' => 'docente', 'name' => 'Docente de prueba',
      'professor_id' => 1, 'is_active' => 1,
      'password' => password_hash('clave-de-prueba', PASSWORD_DEFAULT)
    ] : null;
  }
}
class RateLimiter {
  static $hits = 0;
  static function allowed($scope, $subject) { return self::$hits < 5; }
  static function hit($scope, $subject) { self::$hits++; }
  static function clear($scope, $subject) { self::$hits = 0; }
}
class AuthTest extends AuthController {
  public $lastView;
  public $lastData;
  protected function view($v, $d = [], $layout = 'admin') {
    $this->lastView = $v;
    $this->lastData = $d;
  }
  protected function redirect($p) { throw new RuntimeException($p); }
}
function comprobar($condition, $message) {
  if (!$condition) throw new RuntimeException($message);
}

session_start();
$_SESSION = ['csrf' => bin2hex(random_bytes(32))];
$token = $_SESSION['csrf'];
$_SERVER['REQUEST_METHOD'] = 'POST';
$_POST = ['csrf' => $token, 'usuario' => 'docente_prueba', 'clave' => 'incorrecta'];
$auth = new AuthTest();
$auth->login();
comprobar($auth->lastView === 'auth/login' && !empty($auth->lastData['error']), 'El login debe rechazar una clave incorrecta');
comprobar(RateLimiter::$hits === 1, 'Debe registrar el intento fallido');

$_POST['clave'] = 'clave-de-prueba';
try {
  $auth->login();
  throw new LogicException('Falta redirigir al docente');
} catch (RuntimeException $e) {
  comprobar($e->getMessage() === 'docente', 'Destino incorrecto');
}
comprobar($_SESSION['rol'] === 'docente', 'No se guardó el rol');
comprobar(isset($_SESSION['csrf']) && strlen($_SESSION['csrf']) === 64 && $_SESSION['csrf'] !== $token, 'Debe renovarse el token CSRF al iniciar sesión');
comprobar(RateLimiter::$hits === 0, 'Debe limpiar los intentos al ingresar');
session_destroy();

echo "Pruebas de inicio de sesión correctas\n";
