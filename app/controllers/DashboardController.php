<?php
/** Panel del administrador: datos de bloques, gráfico y accesos recientes. */
class DashboardController extends Controller {
  function index() { $this->page('Panel general', 'dashboard', 'dashboard'); }
  function data() {
    $a = Classroom::states(); $p = [];
    foreach ($a as $x) $p[$x['pavilion']][$x['status']] = ($p[$x['pavilion']][$x['status']] ?? 0) + 1;
    $this->json(['stats' => ['pendientes' => RoomRequest::count(), 'activas' => count(array_filter($a, fn($x) => $x['status'] == 'ocupado')),
      'denegados' => AccessLog::count('DENEGADO'), 'fuera' => AccessLog::count('FUERA DE HORARIO')], 'pabellones' => $p, 'recientes' => AccessLog::recent(8)]);
  }
}
