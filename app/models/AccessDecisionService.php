<?php
/** Decisión única compartida por API ESP32 y simulador web. */
class AccessDecisionService {
  const TOLERANCIA_MIN = 15;
  private static function mins(string $t): int { [$h,$m] = array_map('intval', explode(':', substr($t,0,5))); return $h*60+$m; }
  /** Clases del docente en una fecha: horario semanal (respeta semana impar/par) + recuperaciones aprobadas. */
  static function teacherSlots(int $teacherId, string $date): array {
    $dow = (int)date('N', strtotime($date)); $week = Cycle::week($date); $out = [];
    foreach (Database::q('SELECT classroom_id,start_time,end_time,week_type FROM schedules WHERE professor_id=? AND dow=?', [$teacherId,$dow])->fetchAll() as $r)
      if ($r['week_type'] === 'ambas' || !$week || $r['week_type'] === $week) $out[] = ['room'=>(int)$r['classroom_id'],'s'=>self::mins($r['start_time']),'e'=>self::mins($r['end_time'])];
    foreach (Database::q("SELECT classroom_id,start_time,end_time FROM requests WHERE professor_id=? AND date=? AND status='aprobada'", [$teacherId,$date])->fetchAll() as $r)
      $out[] = ['room'=>(int)$r['classroom_id'],'s'=>self::mins($r['start_time']),'e'=>self::mins($r['end_time'])];
    return $out;
  }
  /** Horario del aula para los próximos $days días (lo guarda el ESP32 para funcionar sin internet). */
  static function roomWindows(int $roomId, int $days = 8): array {
    $out = []; $tz = new DateTimeZone('America/Lima'); $d0 = new DateTimeImmutable('today', $tz);
    $sched = Database::q('SELECT professor_id,dow,start_time,end_time,week_type FROM schedules WHERE classroom_id=?', [$roomId])->fetchAll();
    for ($i = 0; $i < $days; $i++) {
      $date = $d0->modify("+$i day")->format('Y-m-d'); $dow = (int)date('N', strtotime($date)); $week = Cycle::week($date);
      foreach ($sched as $r) if ((int)$r['dow'] === $dow && ($r['week_type'] === 'ambas' || !$week || $r['week_type'] === $week))
        $out[] = ['d'=>$date,'t'=>(int)$r['professor_id'],'s'=>self::mins($r['start_time']),'e'=>self::mins($r['end_time'])];
    }
    $last = $d0->modify('+'.($days-1).' day')->format('Y-m-d');
    foreach (Database::q("SELECT professor_id,date,start_time,end_time FROM requests WHERE classroom_id=? AND status='aprobada' AND date BETWEEN ? AND ?", [$roomId,$d0->format('Y-m-d'),$last])->fetchAll() as $r)
      $out[] = ['d'=>substr($r['date'],0,10),'t'=>(int)$r['professor_id'],'s'=>self::mins($r['start_time']),'e'=>self::mins($r['end_time'])];
    return $out;
  }
  private static function lcd(string $s): string {
    $s = strtr($s, ['á'=>'a','é'=>'e','í'=>'i','ó'=>'o','ú'=>'u','Á'=>'A','É'=>'E','Í'=>'I','Ó'=>'O','Ú'=>'U','ñ'=>'n','Ñ'=>'N','ü'=>'u','Ü'=>'U']);
    return mb_substr($s, 0, 16, 'UTF-8');
  }
  private static function reply(string $code, string $message, ?array $teacher, ?array $room, string $l1, string $l2): array {
    return ['success'=>true,'authorized'=>false,'code'=>$code,'message'=>$message,'teacher'=>$teacher,'classroom'=>$room,
      'open_ms'=>0,'lcd'=>['l1'=>self::lcd($l1),'l2'=>self::lcd($l2)]];
  }
  static function decide(string $deviceId, ?int $fingerprintId, ?DateTimeImmutable $now = null): array {
    $device = Database::q('SELECT d.*,c.id classroom_pk,c.name classroom_code,c.pavilion FROM devices d LEFT JOIN classrooms c ON c.id=d.classroom_id WHERE d.device_id=? LIMIT 1', [$deviceId])->fetch();
    if (!$device || !$device['classroom_pk']) return self::reply('NO_CLASSROOM','Dispositivo sin aula',null,null,'Dispositivo','sin aula');
    $room = ['id'=>(int)$device['classroom_pk'],'code'=>$device['classroom_code']];
    $row = null;
    if ($fingerprintId !== null) $row = Database::q('SELECT p.id,p.first_name,p.last_name,p.active FROM huellas_docente f JOIN professors p ON p.id=f.docente_id WHERE f.dispositivo_id=? AND f.fingerprint_id=? AND f.active=1 LIMIT 1', [(int)$device['id'],$fingerprintId])->fetch();
    if (!$row) return self::reply('UNKNOWN_FINGERPRINT','Huella no registrada',null,$room,'Huella no','registrada');
    $teacher = ['id'=>(int)$row['id'],'name'=>trim($row['first_name'].' '.$row['last_name'])];
    if (!(int)$row['active']) return self::reply('TEACHER_INACTIVE','Docente inactivo',$teacher,$room,'Docente','inactivo');

    $now ??= new DateTimeImmutable('now', new DateTimeZone('America/Lima'));
    $minute = (int)$now->format('G') * 60 + (int)$now->format('i');
    $hasCurrentClass = false; $inDeviceRoom = false; $tolerance = self::TOLERANCIA_MIN;
    foreach (self::teacherSlots($teacher['id'], $now->format('Y-m-d')) as $slot) {
      if ($minute >= $slot['s'] - $tolerance && $minute <= $slot['e']) {
        $hasCurrentClass = true;
        if ((int)$slot['room'] === (int)$device['classroom_id']) $inDeviceRoom = true;
      }
    }
    if (!$hasCurrentClass) return self::reply('OUTSIDE_SCHEDULE','Fuera del horario autorizado',$teacher,$room,'Fuera de','horario');
    if (!$inDeviceRoom) return self::reply('WRONG_CLASSROOM','Su clase es en otra aula',$teacher,$room,'Su clase es en','otra aula');
    return ['success'=>true,'authorized'=>true,'code'=>'ACCESS_GRANTED','message'=>'Acceso autorizado','teacher'=>$teacher,'classroom'=>$room,
      'open_ms'=>5000,'lcd'=>['l1'=>'Bienvenido','l2'=>self::lcd('Prof. '.$teacher['name'])]];
  }
}
