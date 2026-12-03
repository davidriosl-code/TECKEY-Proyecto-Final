<?php
/** Registro de accesos y la decisión de abrir según el horario (check). */
class AccessLog {
  static function count($res) { return (int)Database::q("SELECT COUNT(*) FROM access_logs WHERE result=? AND created_at>NOW()-INTERVAL '1 day'", [$res])->fetchColumn(); }
  static function recent($n) { return Database::q("SELECT * FROM access_logs ORDER BY id DESC LIMIT " . (int)$n)->fetchAll(); }
  static function alerts($n) { return Database::q("SELECT * FROM access_logs WHERE result IN ('DENEGADO','FUERA DE HORARIO','CONTINGENCIA') AND created_at>NOW()-INTERVAL '1 day' ORDER BY id DESC LIMIT " . (int)$n)->fetchAll(); }
  static function filter($t, $a, $d) {
    $w = ['1=1']; $p = [];
    if ($t) { $w[] = 'result=?'; $p[] = $t; } if ($a) { $w[] = 'classroom ILIKE ?'; $p[] = "%$a%"; } if ($d) { $w[] = 'DATE(created_at)=?'; $p[] = $d; }
    return Database::q("SELECT * FROM access_logs WHERE " . implode(' AND ', $w) . " ORDER BY id DESC LIMIT 200", $p)->fetchAll();
  }
  static function write($pid, $name, $fp, $aula, $res, $medium, $reason = null) {
    Database::q("INSERT INTO access_logs (professor_id,professor_name,fingerprint_id,classroom,result,medium,reason) VALUES (?,?,?,?,?,?,?)", [$pid, $name, $fp ?: null, $aula, $res, $medium, $reason]);
  }
  // Lo usan el ESP32 (/api/acceso) y el simulador del panel. Entrada: {"huella":5,"aula":"F-101"}
  static function check($in) {
    $aula = trim($in['aula'] ?? ''); $fp = (int)($in['huella'] ?? 0);
    $p = $fp ? Database::q("SELECT * FROM professors WHERE fingerprint_id=?", [$fp])->fetch() : null;
    $cl = Classroom::find($aula); $res = 'DENEGADO'; $seg = 0;
    if ($p && array_key_exists('active', $p) && (int)$p['active'] === 0) {
      $res = 'DENEGADO'; $reason = 'Docente inactivo';
    } elseif ($p && $cl) {
      $res = 'FUERA DE HORARIO'; $fin = Schedule::endOfClass($p['id'], $cl['id']);
      if ($fin) { $res = 'CONCEDIDO'; $seg = max(5, min(43200, strtotime(date('Y-m-d') . ' ' . $fin) - time())); }
      $reason = $fin ? null : 'Fuera de horario';
    } else {
      $reason = $p ? 'Aula no reconocida' : 'Huella no reconocida';
    }
    $name = $p ? $p['first_name'] . ' ' . $p['last_name'] : null;
    self::write($p['id'] ?? null, $name, $fp, $aula, $res, 'huella', $reason);
    if ($res === 'CONCEDIDO') Door::open($aula, $seg, $name);
    return ['permitido' => $res === 'CONCEDIDO', 'resultado' => $res, 'profesor' => $name, 'segundos' => $seg, 'hora' => date('H:i:s')];
  }
}
