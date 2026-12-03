<?php
/** Registro de accesos: lecturas de huella (con y sin internet) y eventos del lector, con filtros. */
class LogsController extends Controller {
  function index() { $this->page('Registro de accesos', 'logs', 'logs'); }
  function list() {
    $type = $_GET['type'] ?? ''; $ev = $_GET['event'] ?? ''; $aula = $_GET['aula'] ?? ''; $date = $_GET['date'] ?? '';
    $huella = ['IDENTIFY', 'OFFLINE_IDENTIFY'];
    $out = [];
    // Lecturas de huella: una fila por intento (tabla access_logs)
    if ($ev === '' || in_array($ev, $huella, true)) {
      foreach (AccessLog::filter($type, $aula, $date) as $r) {
        if (($r['origin'] ?? '') === 'SIMULACION') continue;
        $r['event_type'] = ($r['medium'] ?? '') === 'sin internet' ? 'OFFLINE_IDENTIFY' : 'IDENTIFY';
        if ($ev !== '' && $r['event_type'] !== $ev) continue;
        $out[] = $r;
      }
    }
    // Otros eventos del lector (botón de salida, aviso de alumnos, caja abierta, encendido...)
    if ($type === '' && !in_array($ev, $huella, true)) {
      foreach (AccessEvent::filter($ev, $aula, $date, 'ESP32_REAL') as $r) {
        if (in_array($r['event_type'], $huella, true)) continue;
        $r['result'] = ''; $out[] = $r;
      }
    }
    usort($out, fn($a, $b) => strcmp($b['created_at'] ?? '', $a['created_at'] ?? ''));
    $this->json(array_slice($out, 0, 300));
  }
}
