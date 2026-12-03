<?php
/** Horarios: validar, guardar, detectar choques y calcular fin de clase. */
class Schedule {
  static function ofRoom($n) {
    return Database::q("SELECT s.id,s.professor_id,s.course,s.section,s.career_id,s.cycle,s.academic_period,ca.code career_code,ca.name career_name,s.week_type,s.dow,s.start_time,s.end_time,CONCAT(p.first_name,' ',p.last_name) prof,p.fingerprint_id fp
      FROM schedules s JOIN classrooms c ON c.id=s.classroom_id JOIN professors p ON p.id=s.professor_id LEFT JOIN careers ca ON ca.id=s.career_id
      WHERE c.name=? ORDER BY s.dow,s.start_time", [$n])->fetchAll();
  }
  static function conflict($cid, $pid, $dow, $wk, $s, $e, $ex) {
    $r = Database::q("SELECT s.course,c.name,CONCAT(p.first_name,' ',p.last_name) prof,s.classroom_id FROM schedules s JOIN classrooms c ON c.id=s.classroom_id
      JOIN professors p ON p.id=s.professor_id WHERE s.id<>? AND s.dow=? AND s.start_time<? AND s.end_time>? AND (s.week_type='ambas' OR ?='ambas' OR s.week_type=?)
      AND (s.classroom_id=? OR s.professor_id=?) LIMIT 1", [$ex, $dow, $e, $s, $wk, $wk, $cid, $pid])->fetch();
    if (!$r) return null;
    return $r['classroom_id'] == $cid ? "El aula ya está ocupada en ese horario por {$r['course']} ({$r['prof']})." : "{$r['prof']} ya tiene clase en ese horario en el aula {$r['name']}.";
  }
  static function save($in) {
    $id = (int)($in['id'] ?? 0); $cid = (int)$in['classroom_id']; $pid = (int)$in['professor_id']; $dow = (int)$in['dow'];
    $wk = in_array($in['week_type'] ?? '', ['ambas', 'impar', 'par']) ? $in['week_type'] : 'ambas';
    $s = $in['start_time'] ?? ''; $e = $in['end_time'] ?? ''; $course = trim($in['course'] ?? ''); $sec = trim($in['section'] ?? '');
    if (!$course || !$pid || $dow < 1 || $dow > 7 || $s >= $e) return ['ok' => false, 'error' => 'Revisa los datos: curso, profesor, día y horas.'];
    if (!Periods::aligned($s, $e)) return ['ok' => false, 'error' => 'Las clases se arman con bloques de 50 minutos (periodos).'];
    if ($m = self::conflict($cid, $pid, $dow, $wk, $s, $e, $id)) return ['ok' => false, 'error' => $m];
    // Carrera, ciclo (1-6) y grupo (A-F). Si no vienen (p. ej. al arrastrar una clase), se conservan los actuales.
    $car = array_key_exists('career_id', $in) ? ((int)$in['career_id'] ?: null) : null;
    if ($car && !Database::q('SELECT 1 FROM careers WHERE id=?', [$car])->fetch()) return ['ok' => false, 'error' => 'Elige una carrera válida.'];
    $cyc = array_key_exists('cycle', $in) ? (int)$in['cycle'] : null;
    if ($cyc !== null && ($cyc < 1 || $cyc > 6)) return ['ok' => false, 'error' => 'El ciclo va del 1 al 6.'];
    $per = trim($in['academic_period'] ?? '') ?: null;
    if ($id) {
      Database::q("UPDATE schedules SET professor_id=?,course=?,section=?,week_type=?,dow=?,start_time=?,end_time=? WHERE id=?", [$pid, $course, $sec, $wk, $dow, $s, $e, $id]);
      if (array_key_exists('career_id', $in)) Database::q("UPDATE schedules SET career_id=?,cycle=?,academic_period=COALESCE(?,academic_period) WHERE id=?", [$car, $cyc ?: 1, $per, $id]);
    }
    else Database::q("INSERT INTO schedules (classroom_id,professor_id,course,section,career_id,cycle,academic_period,week_type,dow,start_time,end_time) VALUES (?,?,?,?,?,?,?,?,?,?,?)", [$cid, $pid, $course, $sec, $car, $cyc ?: 1, $per ?: '2026-II', $wk, $dow, $s, $e]);
    return ['ok' => true];
  }
  static function remove($id) { Database::q("DELETE FROM schedules WHERE id=?", [$id]); }
  static function busy($cid, $date, $s, $e) { // ¿el aula está ocupada ese día y hora? (para aprobar solicitudes)
    $sem = Cycle::week($date);
    $a = Database::q("SELECT course FROM schedules WHERE classroom_id=? AND dow=? AND (week_type='ambas' OR ? IS NULL OR week_type=?) AND start_time<? AND end_time>? LIMIT 1",
      [$cid, date('N', strtotime($date)), $sem, $sem, $e, $s])->fetch();
    if ($a) return "el aula tiene la clase {$a['course']} en ese horario.";
    $b = Database::q("SELECT 1 FROM requests WHERE classroom_id=? AND status='aprobada' AND date=? AND start_time<? AND end_time>? LIMIT 1", [$cid, $date, $e, $s])->fetch();
    return $b ? 'ya hay otra solicitud aprobada en ese horario.' : null;
  }
  static function endOfClass($pid, $cid) { // hora en que termina la clase en curso (une bloques seguidos) o una solicitud aprobada
    $sem = Cycle::week(); $now = date('H:i:s');
    $end = Database::q("SELECT MAX(end_time) FROM schedules WHERE professor_id=? AND classroom_id=? AND dow=? AND (week_type='ambas' OR ? IS NULL OR week_type=?)
      AND ? BETWEEN start_time AND end_time", [$pid, $cid, date('N'), $sem, $sem, $now])->fetchColumn();
    while ($end && ($n = Database::q("SELECT MAX(end_time) FROM schedules WHERE professor_id=? AND classroom_id=? AND dow=? AND (week_type='ambas' OR ? IS NULL OR week_type=?) AND start_time=?",
      [$pid, $cid, date('N'), $sem, $sem, $end])->fetchColumn())) $end = $n;
    $b = Database::q("SELECT MAX(end_time) FROM requests WHERE professor_id=? AND classroom_id=? AND status='aprobada' AND date=CURRENT_DATE AND ? BETWEEN start_time AND end_time", [$pid, $cid, $now])->fetchColumn();
    return max($end, $b) ?: null;
  }
}
