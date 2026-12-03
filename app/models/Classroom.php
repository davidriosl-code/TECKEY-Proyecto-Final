<?php
/** Aulas y su estado actual (libre, programada, ocupada) con la puerta. */
class Classroom {
  static function find($n) { return Database::q("SELECT * FROM classrooms WHERE name=?", [$n])->fetch(); }
  static function states() { // libre / programado / ocupado según horarios y solicitudes aprobadas de hoy
    $sem = Cycle::week(); $now = date('H:i:s'); $res = [];
    $rows = Database::q("SELECT c.name,c.pavilion,c.floor,s.course,s.start_time st,s.end_time en,CONCAT(p.first_name,' ',p.last_name) prof
      FROM classrooms c LEFT JOIN schedules s ON s.classroom_id=c.id AND s.dow=? AND (s.week_type='ambas' OR ? IS NULL OR s.week_type=?)
      LEFT JOIN professors p ON p.id=s.professor_id ORDER BY c.name,s.start_time", [date('N'), $sem, $sem])->fetchAll();
    $rq = Database::q("SELECT c.name,r.course,r.start_time st,r.end_time en,CONCAT(p.first_name,' ',p.last_name) prof FROM requests r
      JOIN classrooms c ON c.id=r.classroom_id JOIN professors p ON p.id=r.professor_id WHERE r.status='aprobada' AND r.date=CURRENT_DATE")->fetchAll();
    foreach ($rows as $r) { $k = $r['name']; $res[$k] ??= ['name' => $k, 'pavilion' => $r['pavilion'], 'floor' => (int)$r['floor'], 'status' => 'libre', 'slot' => null]; self::mark($res[$k], $r, $now); }
    foreach ($rq as $r) if (isset($res[$r['name']])) self::mark($res[$r['name']], $r, $now);
    $d = Door::all(); foreach ($res as $k => $r) $res[$k]['door'] = $d[$k] ?? ['abierta' => false];
    return array_values($res);
  }
  private static function mark(&$a, $r, $now) {
    if (!$r['course']) return;
    if ($now >= $r['st'] && $now <= $r['en']) { $a['status'] = 'ocupado'; $a['slot'] = $r; }
    elseif ($now < $r['st'] && $a['status'] == 'libre') { $a['status'] = 'programado'; $a['slot'] = $r; }
  }
}
