<?php
/** Lógica del docente: clases de hoy, pendientes, aulas libres y solicitudes. */
class Teacher { // lógica de la vista del docente
  const REASONS = ['Feriado o día no laborable', 'Paro o huelga', 'Problemas de salud', 'Emergencia familiar', 'Cruce con otra actividad académica', 'Falla técnica en el aula', 'Capacitación o comisión de servicio', 'Otros'];
  private static function marked($pid, $aula, $date, $s, $e) { // ¿marcó asistencia con su huella en esa clase?
    return (bool)Database::q("SELECT 1 FROM access_logs WHERE professor_id=? AND classroom=? AND result='CONCEDIDO' AND DATE(created_at)=? AND CAST(created_at AS time) BETWEEN (CAST(? AS time) - INTERVAL '30 minutes') AND CAST(? AS time) LIMIT 1", [$pid, $aula, $date, $s, $e])->fetch();
  }
  private static function blocks($s, $e) { return max(1, (int)round((strtotime("1970-01-01 $e") - strtotime("1970-01-01 $s")) / 3000)); }
  static function today($pid) {
    $sem = Cycle::week(); $now = date('H:i:s'); $today = date('Y-m-d');
    $a = Database::q("SELECT s.course,s.section,s.start_time,s.end_time,c.name aula,'clase' tipo FROM schedules s JOIN classrooms c ON c.id=s.classroom_id
      WHERE s.professor_id=? AND s.dow=? AND (s.week_type='ambas' OR ? IS NULL OR s.week_type=?)", [$pid, date('N'), $sem, $sem])->fetchAll();
    $b = Database::q("SELECT r.course,'' section,r.start_time,r.end_time,c.name aula,'recuperacion' tipo FROM requests r JOIN classrooms c ON c.id=r.classroom_id
      WHERE r.professor_id=? AND r.status='aprobada' AND r.date=CURRENT_DATE", [$pid])->fetchAll();
    $l = array_merge($a, $b); usort($l, fn($x, $y) => strcmp($x['start_time'], $y['start_time']));
    foreach ($l as &$x) { $x['estado'] = $now > $x['end_time'] ? 'finalizada' : ($now >= $x['start_time'] ? 'en curso' : 'próxima'); $x['marcada'] = self::marked($pid, $x['aula'], $today, $x['start_time'], $x['end_time']); $x['puerta'] = Door::state($x['aula']); }
    return $l;
  }
  static function studentCalls($pid) {
    $rows=Database::q("SELECT DISTINCT e.id,e.created_at,e.detail,c.name aula,s.week_type FROM access_events e JOIN classrooms c ON c.id=e.aula_id JOIN schedules s ON s.classroom_id=e.aula_id AND s.professor_id=? AND s.dow=EXTRACT(ISODOW FROM e.created_at) AND CAST(e.created_at AS time) BETWEEN s.start_time AND s.end_time WHERE e.event_type='STUDENT_CALL' AND e.created_at>=NOW()-INTERVAL '8 hours' ORDER BY e.created_at DESC LIMIT 30",[$pid])->fetchAll();
    return array_values(array_filter($rows,fn($r)=>$r['week_type']==='ambas'||$r['week_type']===Cycle::week(substr($r['created_at'],0,10))));
  }
  static function missed($pid) { // clases que no dictó o en las que no marcó asistencia (últimos 21 días)
    $c = Database::q("SELECT first_monday FROM cycles WHERE active=1 LIMIT 1")->fetchColumn();
    $from = max(strtotime($c ?: '-21 days'), strtotime('-21 days')); $now = date('H:i:s'); $out = [];
    $sl = Database::q("SELECT s.*,c.name aula FROM schedules s JOIN classrooms c ON c.id=s.classroom_id WHERE s.professor_id=?", [$pid])->fetchAll();
    for ($d = strtotime('today'); $d >= $from; $d -= 86400) {
      $date = date('Y-m-d', $d); $sem = Cycle::week($date);
      foreach ($sl as $s) {
        if ($s['dow'] != date('N', $d) || ($s['week_type'] != 'ambas' && $sem && $s['week_type'] != $sem)) continue;
        if ($date == date('Y-m-d') && $s['end_time'] >= $now) continue;
        if (self::marked($pid, $s['aula'], $date, $s['start_time'], $s['end_time'])) continue;
        if (Database::q("SELECT 1 FROM requests WHERE professor_id=? AND schedule_id=? AND original_date=? AND status<>'rechazada' LIMIT 1", [$pid, $s['id'], $date])->fetch()) continue;
        $out[] = ['schedule_id' => (int)$s['id'], 'date' => $date, 'course' => $s['course'], 'section' => $s['section'], 'aula' => $s['aula'],
          'start_time' => $s['start_time'], 'end_time' => $s['end_time'], 'n' => self::blocks($s['start_time'], $s['end_time']), 'p0' => Periods::index($s['start_time']) + 1];
      }
    }
    return array_slice($out, 0, 12);
  }
  // Periodos (0-19) ocupados de cada aula en una fecha: clases programadas + solicitudes pendientes o aprobadas
  private static function busy($date) {
    $sem = Cycle::week($date); $map = [];
    $rows = Database::q("SELECT classroom_id,start_time,end_time FROM schedules WHERE dow=? AND (week_type='ambas' OR ? IS NULL OR week_type=?)
      UNION ALL SELECT classroom_id,start_time,end_time FROM requests WHERE date=? AND status IN ('pendiente','aprobada')", [date('N', strtotime($date)), $sem, $sem, $date])->fetchAll();
    foreach ($rows as $r) for ($i = Periods::index($r['start_time']); $i < Periods::index($r['end_time']); $i++) $map[$r['classroom_id']][$i] = 1;
    return $map;
  }
  private static function own($pid, $date) { // periodos en los que el docente ya tiene clase o solicitud ese día
    $sem = Cycle::week($date); $set = [];
    $rows = Database::q("SELECT start_time,end_time FROM schedules WHERE professor_id=? AND dow=? AND (week_type='ambas' OR ? IS NULL OR week_type=?)
      UNION ALL SELECT start_time,end_time FROM requests WHERE professor_id=? AND date=? AND status IN ('pendiente','aprobada')", [$pid, date('N', strtotime($date)), $sem, $sem, $pid, $date])->fetchAll();
    foreach ($rows as $r) for ($i = Periods::index($r['start_time']); $i < Periods::index($r['end_time']); $i++) $set[$i] = 1;
    return $set;
  }
  static function rooms($date, $n, $pid) { // cada aula con la cantidad de horarios libres donde cabe la clase (n bloques)
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || $n < 1 || $n > 20) return [];
    $busy = self::busy($date); $own = self::own($pid, $date); $out = [];
    foreach (Database::q("SELECT id,name,pavilion,floor FROM classrooms ORDER BY name")->fetchAll() as $c) {
      $free = 0;
      for ($s = 0; $s + $n <= 20; $s++) { $ok = true; for ($i = $s; $i < $s + $n; $i++) if (isset($busy[$c['id']][$i]) || isset($own[$i])) { $ok = false; break; } $free += $ok ? 1 : 0; }
      $out[] = $c + ['free' => $free];
    }
    return $out;
  }
  static function roomDay($aula, $date, $pid) { // horario del aula para que el docente elija en qué horas recuperar
    $c = Classroom::find($aula);
    if (!$c || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) return ['error' => 'Aula o fecha inválida'];
    $sem = Cycle::week($date); $slots = [];
    foreach (Database::q("SELECT dow,week_type,start_time,end_time FROM schedules WHERE classroom_id=?", [$c['id']])->fetchAll() as $r) $slots[] = $r + ['course' => 'Clase programada', 'section' => '', 'prof' => ''];
    foreach (Database::q("SELECT professor_id,start_time,end_time FROM requests WHERE classroom_id=? AND date=? AND status IN ('pendiente','aprobada')", [$c['id'], $date])->fetchAll() as $r)
      $slots[] = ['dow' => (int)date('N', strtotime($date)), 'week_type' => $sem ?: 'ambas', 'start_time' => $r['start_time'], 'end_time' => $r['end_time'],
        'course' => $r['professor_id'] == $pid ? 'Tu solicitud' : 'Solicitada por otro docente', 'section' => '', 'prof' => ''];
    foreach (Database::q("SELECT dow,week_type,start_time,end_time FROM schedules WHERE professor_id=?", [$pid])->fetchAll() as $r) $slots[] = $r + ['course' => 'Tu clase (otra aula)', 'section' => '', 'prof' => ''];
    foreach (Database::q("SELECT start_time,end_time FROM requests WHERE professor_id=? AND date=? AND classroom_id<>? AND status IN ('pendiente','aprobada')", [$pid, $date, $c['id']])->fetchAll() as $r)
      $slots[] = ['dow' => (int)date('N', strtotime($date)), 'week_type' => $sem ?: 'ambas', 'start_time' => $r['start_time'], 'end_time' => $r['end_time'], 'course' => 'Tu solicitud (otra aula)', 'section' => '', 'prof' => ''];
    return ['aula' => $c, 'week' => $sem, 'slots' => $slots];
  }
  static function createRequest($pid, $in) {
    $k = explode('|', $in['class'] ?? ''); $m = null;
    foreach (self::missed($pid) as $x) if ($x['schedule_id'] == ($k[0] ?? 0) && $x['date'] == ($k[1] ?? '')) $m = $x;
    if (!$m) return ['ok' => false, 'error' => 'Elige una clase pendiente de recuperar.'];
    $date = $in['date'] ?? '';
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || $date < date('Y-m-d', strtotime('+1 day'))) return ['ok' => false, 'error' => 'La fecha de recuperación debe ser desde mañana.'];
    $p0 = (int)($in['p0'] ?? 0); $n = $m['n'];
    if ($p0 < 1 || $p0 - 1 + $n > 20) return ['ok' => false, 'error' => 'Elige las horas en el horario del aula.'];
    $room = Classroom::find($in['room'] ?? ''); if (!$room) return ['ok' => false, 'error' => 'Elige un aula.'];
    $busy = self::busy($date);
    for ($i = $p0 - 1; $i < $p0 - 1 + $n; $i++) if (isset($busy[$room['id']][$i])) return ['ok' => false, 'error' => 'Ese horario ya no está disponible. Elige otro.'];
    [$s, $e] = Periods::range($p0, $n);
    $own = self::own($pid, $date);
    for ($i = $p0 - 1; $i < $p0 - 1 + $n; $i++) if (isset($own[$i])) return ['ok' => false, 'error' => 'Tienes otra clase o solicitud en ese horario. Elige otras horas.'];
    $rt = $in['reason_type'] ?? ''; $tx = trim($in['reason'] ?? '');
    if (!in_array($rt, self::REASONS)) return ['ok' => false, 'error' => 'Elige el motivo.'];
    if ($rt == 'Otros' && strlen($tx) < 5) return ['ok' => false, 'error' => 'Escribe el motivo de la recuperación.'];
    Database::q("INSERT INTO requests (professor_id,classroom_id,type,course,date,start_time,end_time,reason_type,reason,schedule_id,original_date) VALUES (?,?,'recuperacion',?,?,?,?,?,?,?,?)",
      [$pid, $room['id'], $m['course'], $date, $s, $e, $rt, $tx, $m['schedule_id'], $m['date']]);
    return ['ok' => true];
  }
  static function mine($pid) {
    return Database::q("SELECT r.*,c.name aula FROM requests r JOIN classrooms c ON c.id=r.classroom_id WHERE r.professor_id=? ORDER BY r.id DESC LIMIT 50", [$pid])->fetchAll();
  }
  static function openDoor($pid, $aula) { // apertura por contingencia (falla del sensor): solo dentro de tolerancia (10m antes a fin)
    $cl = Classroom::find($aula);
    if (!$cl) {
      AccessLog::write($pid, null, null, $aula, 'DENEGADO', 'contingencia', 'Aula inexistente');
      return ['ok' => false, 'error' => 'Aula no encontrada.', 'status' => 404];
    }
    $sem = Cycle::week(); $now = date('H:i:s'); $todayN = (int)date('N');
    $p = Database::q("SELECT * FROM professors WHERE id=?", [$pid])->fetch();
    $pName = $p ? $p['first_name'] . ' ' . $p['last_name'] : 'Docente';

    // Buscar si el docente tiene clase o recuperación hoy en esa aula
    $slots = Database::q("SELECT start_time, end_time FROM schedules WHERE professor_id=? AND classroom_id=? AND dow=? AND (week_type='ambas' OR ? IS NULL OR week_type=?)
      UNION ALL SELECT start_time, end_time FROM requests WHERE professor_id=? AND classroom_id=? AND status='aprobada' AND date=CURRENT_DATE",
      [$pid, $cl['id'], $todayN, $sem, $sem, $pid, $cl['id']])->fetchAll();

    if (!$slots) {
      AccessLog::write($pid, $pName, null, $aula, 'DENEGADO', 'contingencia', 'Aula no asignada al docente hoy');
      return ['ok' => false, 'error' => 'Fuera de horario o aula no asignada.', 'status' => 403];
    }

    // Verificar si la hora actual está entre (start_time - 10 min) y end_time
    $valid = false; $activeEnd = null;
    foreach ($slots as $s) {
      $winStart = date('H:i:s', strtotime($s['start_time']) - 600); // 10 minutos antes
      $winEnd = $s['end_time'];
      if ($now >= $winStart && $now <= $winEnd) {
        $valid = true;
        if (!$activeEnd || $winEnd > $activeEnd) $activeEnd = $winEnd;
      }
    }

    if (!$valid) {
      AccessLog::write($pid, $pName, null, $aula, 'DENEGADO', 'contingencia', 'Intento de apertura fuera de horario');
      return ['ok' => false, 'error' => 'Fuera de horario o aula no asignada.', 'status' => 403];
    }

    $seg = $activeEnd ? max(60, strtotime(date('Y-m-d') . ' ' . $activeEnd) - time()) : 600;
    DeviceCmd::push('abrir', $aula, $pid, null, $seg, 'Apertura por contingencia');
    Door::open($aula, $seg, $pName);
    AccessLog::write($pid, $pName, null, $aula, 'CONTINGENCIA', 'contingencia', 'Apertura por falla del sensor de huella');
    return ['ok' => true];
  }
}
