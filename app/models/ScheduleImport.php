<?php
/** Carga masiva de horarios desde archivos (CSV / Excel ya leídos en el navegador). */
class ScheduleImport {
  const DIAS = ['lunes'=>1,'lu'=>1,'lun'=>1,'martes'=>2,'ma'=>2,'mar'=>2,'miercoles'=>3,'mi'=>3,'mie'=>3,'jueves'=>4,'ju'=>4,'jue'=>4,
    'viernes'=>5,'vi'=>5,'vie'=>5,'sabado'=>6,'sa'=>6,'sab'=>6,'domingo'=>7,'do'=>7,'dom'=>7];
  const CICLOS = ['i'=>1,'ii'=>2,'iii'=>3,'iv'=>4,'v'=>5,'vi'=>6,'primero'=>1,'segundo'=>2,'tercero'=>3,'cuarto'=>4,'quinto'=>5,'sexto'=>6];

  static function norm(string $s): string {
    $s = mb_strtolower(trim($s), 'UTF-8');
    $s = strtr($s, ['á'=>'a','é'=>'e','í'=>'i','ó'=>'o','ú'=>'u','ü'=>'u','ñ'=>'n']);
    return preg_replace('/\s+/', ' ', $s);
  }
  private static function hora($v): ?string {
    $v = trim((string)$v);
    if (is_numeric($v) && $v > 0 && $v < 1) { $t = (int)round($v * 1440); return sprintf('%02d:%02d', intdiv($t, 60), $t % 60); } // hora de Excel
    if (preg_match('/^(\d{1,2})[:.h](\d{2})/', $v, $m)) {
      $h = (int)$m[1]; $pm = preg_match('/p\.?\s*m/i', $v); $am = preg_match('/a\.?\s*m/i', $v);
      if ($pm && $h < 12) $h += 12; if ($am && $h === 12) $h = 0;
      return sprintf('%02d:%02d', $h, $m[2]);
    }
    return null;
  }
  /** Datos de referencia que se usan para reconocer aulas, docentes y carreras. */
  private static function ref(): array {
    static $r = null; if ($r) return $r;
    $r = ['rooms'=>[], 'profs'=>[], 'careers'=>[]];
    foreach (Database::q('SELECT id,name FROM classrooms')->fetchAll() as $c) $r['rooms'][strtoupper(str_replace(['-',' '], '', $c['name']))] = $c;
    foreach (Database::q('SELECT id,code,first_name,last_name,dni,email FROM professors WHERE active=1')->fetchAll() as $p) {
      $full = trim($p['first_name'].' '.$p['last_name']);
      foreach ([$p['dni'], $p['code'], $p['email'], $full] as $k) if ($k) $r['profs'][self::norm($k)] = ['id'=>(int)$p['id'], 'n'=>$full];
    }
    foreach (Database::q('SELECT id,code,name FROM careers WHERE active=1')->fetchAll() as $c) {
      $r['careers'][self::norm($c['code'])] = $c; $r['careers'][self::norm($c['name'])] = $c;
    }
    return $r;
  }
  static function roomByName(string $n): ?array { return self::ref()['rooms'][strtoupper(str_replace(['-',' '], '', trim($n)))] ?? null; }
  /** Busca un aula dentro de un nombre de archivo, p. ej. "horario_F202.xlsx" → F202. */
  static function roomFromFilename(string $name): ?string {
    $base = strtoupper(preg_replace('/\.[a-z0-9]+$/i', '', $name));
    $found = null;
    foreach (self::ref()['rooms'] as $code => $c)
      if (preg_match('/(^|[^A-Z0-9])' . preg_quote($code, '/') . '($|[^A-Z0-9])/', str_replace('-', '', $base)) && (!$found || strlen($code) > strlen($found['name']))) $found = $c;
    return $found['name'] ?? null;
  }

  /** Revisa (y si $apply, guarda) las filas. Cada fila trae 'aula' ya decidida. */
  static function process(array $rows, bool $apply, bool $replace): array {
    $ref = self::ref(); $out = []; $ok = 0;
    $pdo = Database::pdo(); if ($apply) $pdo->beginTransaction();
    try {
      $vaciar = [];   // aulas cuyo horario actual se reemplaza
      if ($replace) foreach ($rows as $r) if ($room = self::roomByName((string)($r['aula'] ?? ''))) $vaciar[(int)$room['id']] = true;
      if ($apply) foreach (array_keys($vaciar) as $id) Database::q('DELETE FROM schedules WHERE classroom_id=?', [$id]);
      $nuevos = []; // clases de este mismo archivo, para detectar choques entre ellas
      foreach ($rows as $i => $r) {
        $res = ['fila'=>$r['_fila'] ?? $i + 2, 'archivo'=>$r['_archivo'] ?? '', 'aula'=>$r['aula'] ?? '', 'curso'=>trim((string)($r['curso'] ?? '')), 'ok'=>false, 'error'=>null];
        $err = function ($m) use (&$res, &$out) { $res['error'] = $m; $out[] = $res; };
        $room = self::roomByName((string)($r['aula'] ?? ''));
        if (!$room) { $err($res['aula'] === '' ? 'No se sabe a qué aula pertenece.' : "No existe el aula {$res['aula']}."); continue; }
        $res['aula'] = $room['name'];
        $dia = self::norm((string)($r['dia'] ?? ''));
        $dow = ctype_digit($dia) ? (int)$dia : (self::DIAS[$dia] ?? 0);
        if ($dow < 1 || $dow > 7) { $err('Día no válido.'); continue; }
        $s = self::hora($r['inicio'] ?? ''); $e = self::hora($r['fin'] ?? '');
        if (!$s || !$e || $s >= $e) { $err('Horas no válidas (usa 8:00 y 9:40).'); continue; }
        if (!Periods::aligned($s, $e)) { $err("Las horas {$s}–{$e} no calzan con los bloques de 50 min (6:20, 7:10, 8:00…)."); continue; }
        if ($res['curso'] === '') { $err('Falta el curso.'); continue; }
        $doc = $ref['profs'][self::norm((string)($r['docente'] ?? ''))] ?? null;
        if (!$doc) { $err('Docente no encontrado: "' . ($r['docente'] ?? '') . '" (usa DNI, código DOC-0001, correo o nombre completo).'); continue; }
        $car = null; $carTxt = trim((string)($r['carrera'] ?? ''));
        if ($carTxt !== '') { $car = $ref['careers'][self::norm($carTxt)] ?? null; if (!$car) { $err("Carrera no encontrada: \"$carTxt\"."); continue; } }
        $cicloTxt = self::norm((string)($r['ciclo'] ?? ''));
        $ciclo = $cicloTxt === '' ? null : (ctype_digit($cicloTxt) ? (int)$cicloTxt : (self::CICLOS[$cicloTxt] ?? 0));
        if ($ciclo !== null && ($ciclo < 1 || $ciclo > 6)) { $err('Ciclo no válido (1 a 6).'); continue; }
        $grupo = strtoupper(trim((string)($r['grupo'] ?? '')));
        if (preg_match('/([A-F])\)?$/', $grupo, $m)) $grupo = $m[1];
        $sem = self::norm((string)($r['semana'] ?? ''));
        $wk = in_array($sem, ['impar','par'], true) ? $sem : 'ambas';
        $periodo = trim((string)($r['periodo'] ?? '')) ?: '2026-II';
        $res += ['dow'=>$dow, 'inicio'=>$s, 'fin'=>$e, 'docente'=>$doc['n'], 'carrera'=>$car['code'] ?? '', 'ciclo'=>$ciclo, 'grupo'=>$grupo, 'semana'=>$wk];
        // choques con el horario guardado (si no se reemplaza) y con las otras filas del archivo
        if ($m = self::conflict($room['id'], $doc['id'], $dow, $wk, $s, $e, $apply ? [] : array_keys($vaciar))) { $err($m); continue; }
        foreach ($nuevos as $o) if ($o['dow'] === $dow && $o['s'] < $e && $o['e'] > $s && ($o['wk'] === 'ambas' || $wk === 'ambas' || $o['wk'] === $wk) && ($o['room'] === $room['id'] || $o['doc'] === $doc['id'])) {
          $err($o['room'] === $room['id'] ? "Choca con otra clase del archivo en {$room['name']} (fila {$o['fila']})." : "{$doc['n']} tendría dos clases a la vez (fila {$o['fila']})."); continue 2;
        }
        $nuevos[] = ['dow'=>$dow, 's'=>$s, 'e'=>$e, 'wk'=>$wk, 'room'=>$room['id'], 'doc'=>$doc['id'], 'fila'=>$res['fila']];
        if ($apply) Database::q('INSERT INTO schedules (classroom_id,professor_id,course,section,career_id,cycle,academic_period,week_type,dow,start_time,end_time) VALUES (?,?,?,?,?,?,?,?,?,?,?)',
          [$room['id'], $doc['id'], $res['curso'], $grupo, $car['id'] ?? null, $ciclo ?? 1, $periodo, $wk, $dow, $s, $e]);
        $res['ok'] = true; $ok++; $out[] = $res;
      }
      if ($apply) $pdo->commit();
    } catch (Throwable $ex) { if ($apply && $pdo->inTransaction()) $pdo->rollBack(); throw $ex; }
    return ['ok'=>true, 'validas'=>$ok, 'total'=>count($rows), 'filas'=>$out];
  }
  /** Igual que Schedule::conflict, pero sin contar las aulas que se van a vaciar. */
  private static function conflict(int $cid, int $pid, int $dow, string $wk, string $s, string $e, array $skip): ?string {
    $extra = $skip ? ' AND s.classroom_id NOT IN (' . implode(',', array_map('intval', $skip)) . ')' : '';
    $r = Database::q("SELECT s.course,c.name,CONCAT(p.first_name,' ',p.last_name) prof,s.classroom_id FROM schedules s JOIN classrooms c ON c.id=s.classroom_id
      JOIN professors p ON p.id=s.professor_id WHERE s.dow=? AND s.start_time<? AND s.end_time>? AND (s.week_type='ambas' OR ?='ambas' OR s.week_type=?)
      AND (s.classroom_id=? OR s.professor_id=?)$extra LIMIT 1", [$dow, $e, $s, $wk, $wk, $cid, $pid])->fetch();
    if (!$r) return null;
    return (int)$r['classroom_id'] === $cid ? "El aula ya tiene {$r['course']} ({$r['prof']}) a esa hora." : "{$r['prof']} ya dicta en {$r['name']} a esa hora.";
  }
}
