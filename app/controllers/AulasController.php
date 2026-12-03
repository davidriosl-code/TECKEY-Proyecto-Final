<?php
/** Aulas: estados, horario de un aula, guardar/eliminar clases y carga masiva desde archivos. */
class AulasController extends Controller {
  function index() { $this->page('Aulas y pabellones', 'aulas', 'aulas'); }
  function list() { $this->json(Classroom::states()); }
  function schedule() { $n = $_GET['n'] ?? ''; $this->json(['aula' => Classroom::find($n), 'profs' => Professor::names(), 'slots' => Schedule::ofRoom($n), 'door' => Door::state($n), 'careers' => self::careers()]); }
  function slot_save() { $this->json(Schedule::save($this->input())); }
  function slot_delete() { Schedule::remove((int)$this->input()['id']); $this->json(['ok' => true]); }
  /** Datos para la carga de archivos: aulas y carreras. */
  function import_info() { $this->json(['rooms' => Database::q('SELECT name,pavilion FROM classrooms ORDER BY name')->fetchAll(), 'careers' => self::careers()]); }
  /** Detecta el aula de cada archivo por su nombre. */
  function import_detect() {
    $out = [];
    foreach ((array)($this->input()['names'] ?? []) as $n) $out[] = ScheduleImport::roomFromFilename((string)$n);
    $this->json(['rooms' => $out]);
  }
  /** Revisa las filas (vista previa) o las guarda (apply=1). */
  function import_rows() {
    $i = $this->input(); $rows = $i['rows'] ?? [];
    if (!is_array($rows) || !$rows) $this->json(['ok' => false, 'error' => 'El archivo no tiene filas con datos.']);
    if (count($rows) > 3000) $this->json(['ok' => false, 'error' => 'Demasiadas filas (máximo 3000 por carga).']);
    try { $this->json(ScheduleImport::process($rows, !empty($i['apply']), !empty($i['replace']))); }
    catch (Throwable $e) { $this->json(['ok' => false, 'error' => 'No se pudo guardar: ' . $e->getMessage()]); }
  }
  private static function careers() { return Database::q('SELECT id,code,name FROM careers WHERE active=1 ORDER BY name')->fetchAll(); }
}
