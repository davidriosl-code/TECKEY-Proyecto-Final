<?php
/** Cola de órdenes para el ESP32: registrar, abrir y borrar huella. */
class DeviceCmd { // órdenes para el ESP32: registrar huella, abrir puerta, borrar huella
  static function push($accion, $aula, $pid, $slot = null, $seg = 0, $msg = 'Esperando al sensor...') {
    Database::q("INSERT INTO device_cmds (aula,accion,professor_id,slot,seconds,message) VALUES (?,?,?,?,?,?)", [$aula, $accion, $pid, $slot, $seg, $msg]);
  }
  static function expire() {
    Database::q("UPDATE device_cmds SET status='error',message='El sensor no respondió a tiempo' WHERE status IN ('pendiente','enviado') AND accion<>'abrir' AND created_at<NOW()-INTERVAL '150 seconds'");
    Database::q("UPDATE device_cmds SET status='error',message='Expiró' WHERE status='pendiente' AND accion='abrir' AND created_at<NOW()-INTERVAL '60 seconds'");
  }
  static function next($aula) {
    self::expire();
    $c = Database::q("SELECT * FROM device_cmds WHERE (aula=? OR aula='*') AND status='pendiente' ORDER BY id LIMIT 1", [$aula])->fetch();
    if ($c) Database::q("UPDATE device_cmds SET status=?,message=CASE WHEN accion='registrar' THEN 'Coloca el dedo en el sensor' ELSE message END WHERE id=?", [$c['accion'] == 'abrir' ? 'completado' : 'enviado', $c['id']]);
    return $c;
  }
  static function progress($id, $estado, $msg) {
    $c = Database::q("SELECT * FROM device_cmds WHERE id=?", [$id])->fetch(); if (!$c) return;
    if ($estado == 'completado') {
      if ($c['accion'] == 'registrar') Database::q("UPDATE professors SET fingerprint_id=? WHERE id=?", [$c['slot'], $c['professor_id']]);
      Database::q("UPDATE device_cmds SET status='completado',message=? WHERE id=?", [$msg ?: 'Listo', $id]);
    } elseif ($estado == 'error') Database::q("UPDATE device_cmds SET status='error',message=? WHERE id=?", [$msg ?: 'Error en el sensor', $id]);
    else Database::q("UPDATE device_cmds SET message=? WHERE id=?", [$msg, $id]);
  }
  static function active($pid) {
    self::expire();
    return Database::q("SELECT * FROM device_cmds WHERE professor_id=? AND accion IN ('registrar','borrar') ORDER BY id DESC LIMIT 1", [$pid])->fetch() ?: null;
  }
  static function freeSlot() {
    $used = array_merge(Database::q("SELECT fingerprint_id FROM professors WHERE fingerprint_id IS NOT NULL")->fetchAll(PDO::FETCH_COLUMN),
      Database::q("SELECT slot FROM device_cmds WHERE accion IN ('registrar','borrar') AND status IN ('pendiente','enviado')")->fetchAll(PDO::FETCH_COLUMN));
    for ($i = 1; $i <= 200; $i++) if (!in_array($i, $used)) return $i;
    return null;
  }
}
