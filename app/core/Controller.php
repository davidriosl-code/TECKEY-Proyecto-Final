<?php
/** Clase base de los controladores: control de rol, vistas, JSON y redirecciones. */
class Controller {
  protected $role = 'admin'; // null = público (login y API del ESP32)
  function __construct() {
    if ($this->role && ($_SESSION['rol'] ?? '') !== $this->role) $this->redirect('login');
    if ($this->role && ($_SERVER['REQUEST_METHOD']??'GET')==='POST') {
      $token=$_SERVER['HTTP_X_CSRF_TOKEN']??'';
      if(!$token||!hash_equals($_SESSION['csrf']??'',$token)){http_response_code(403);header('Content-Type: application/json; charset=utf-8');echo json_encode(['ok'=>false,'error'=>'Token CSRF inválido. Recarga la página.']);exit;}
    }
  }
  protected function view($v, $d = [], $layout = 'admin') {
    extract($d); ob_start(); require APP . "/views/$v.php"; $content = ob_get_clean();
    if ($layout) require APP . "/views/layouts/$layout.php"; else echo $content;
  }
  protected function page($titulo, $js, $nav, $layout = 'admin') { $this->view('modulo/index', compact('titulo', 'js', 'nav'), $layout); }
  protected function json($d) { header('Content-Type: application/json; charset=utf-8'); echo json_encode($d, JSON_UNESCAPED_UNICODE); exit; }
  protected function requireCsrf() { $token=$_POST['csrf']??'';if(!$token||!hash_equals($_SESSION['csrf']??'',$token)){http_response_code(403);exit('Token CSRF inválido. Recarga la página.');} }
  protected function input() { return json_decode(file_get_contents('php://input'), true) ?: $_POST; }
  protected function redirect($p) { header('Location: ' . BASE . '/' . ltrim($p, '/')); exit; }
}
