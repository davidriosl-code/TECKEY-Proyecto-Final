<?php
/** Controlador frontal: toda URL entra aquí. Lee /controlador/metodo y ejecuta ese método. */
// Controlador frontal: toda petición entra aquí. URL = /controlador/metodo/parametros
define('APP', dirname(__DIR__) . '/app');
define('BASE', rtrim(dirname(dirname($_SERVER['SCRIPT_NAME'])), '/\\'));
if (trim((string)($_GET['url'] ?? ''), '/') === 'scripts/dispositivo_cli.php') { http_response_code(403); exit('Forbidden'); }
require APP . '/config/config.php';
spl_autoload_register(function ($c) {
  foreach (['core', 'models', 'controllers'] as $d) { $f = APP . "/$d/$c.php"; if (is_file($f)) { require $f; return; } }
});
$u = array_values(array_filter(explode('/', trim($_GET['url'] ?? '', '/'))));
if (!$u) $u = ['login'];
$deviceApi = count($u) >= 3 && $u[0] === 'api' && $u[1] === 'esp32';
$deviceMethods = ['identify' => 'identify', 'heartbeat' => 'heartbeat', 'event' => 'event', 'command-result' => 'commandResult', 'schedule' => 'schedule'];
if ($deviceApi && isset($deviceMethods[$u[2]])) {
  $o = new DeviceApiController();
  $o->{$deviceMethods[$u[2]]}();
  exit;
}
$alias = [
  'login' => ['Auth', 'login'],
  'logout' => ['Auth', 'logout'],
  'recuperar' => ['Auth', 'recuperar'],
  'restablecer' => ['Auth', 'restablecer']
  ,'activar' => ['Auth','activar']
];
if (isset($alias[$u[0]])) { [$c, $m] = $alias[$u[0]]; $p = []; }
else { $c = ucfirst($u[0]); $m = $u[1] ?? 'index'; $p = array_slice($u, 2); }
$cls = $c . 'Controller';
$o = class_exists($cls) ? new $cls : null;
if (!$o || $m[0] == '_' || !is_callable([$o, $m])) { http_response_code(404); exit('404 - Página no encontrada'); }
$o->$m(...$p);
