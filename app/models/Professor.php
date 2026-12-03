<?php
/** Docentes: datos, huella y eliminación. */
class Professor {
  // El listado administrativo no necesita el DNI completo; solo detail() lo entrega
  // al formulario protegido de edición.
  static function all() { return Database::q("SELECT id,code,first_name,last_name,CONCAT('****',RIGHT(dni,4)) dni,email,career,specialty,active,fingerprint_id FROM professors ORDER BY last_name")->fetchAll(); }
  static function find($id) { return Database::q("SELECT * FROM professors WHERE id=?", [$id])->fetch(); }
  static function names() { return Database::q("SELECT id,CONCAT(first_name,' ',last_name) n FROM professors ORDER BY last_name")->fetchAll(); }
  static function detail($id) {
    return ['p' => Database::q("SELECT * FROM professors WHERE id=?", [$id])->fetch(), 'cmd' => DeviceCmd::active($id),
      'account' => Database::q('SELECT id,username,is_active FROM users WHERE professor_id=? LIMIT 1',[$id])->fetch()?:null,
      'fingerprints' => Database::q("SELECT f.fingerprint_id,d.device_id,c.name classroom_code,f.created_at FROM huellas_docente f JOIN devices d ON d.id=f.dispositivo_id LEFT JOIN classrooms c ON c.id=d.classroom_id WHERE f.docente_id=? AND f.active=1 ORDER BY d.device_id,f.fingerprint_id", [$id])->fetchAll(),
      'slots' => Database::q("SELECT s.id,s.course,s.section,s.week_type,s.dow,s.start_time,s.end_time,c.name aula FROM schedules s JOIN classrooms c ON c.id=s.classroom_id
        WHERE s.professor_id=? ORDER BY s.dow,s.start_time", [$id])->fetchAll()];
  }
  static function save($in, $id = 0) {
    $v = [trim($in['first_name']), trim($in['last_name']), trim($in['dni']), trim($in['email']), trim($in['career'])];
    if ($id) Database::q("UPDATE professors SET first_name=?,last_name=?,dni=?,email=?,career=? WHERE id=?", [...$v, $id]);
    else {
      $pdo=Database::pdo();$pdo->beginTransaction();
      try{
        Database::q("INSERT INTO professors (first_name,last_name,dni,email,career) VALUES (?,?,?,?,?)", $v);$id=(int)$pdo->lastInsertId();
        $exists=Database::q('SELECT 1 FROM users WHERE email=? OR username=? LIMIT 1',[$v[3],$v[3]])->fetch();
        if(!$exists){
          $name=trim($v[0].' '.$v[1]);$randomPassword=password_hash(bin2hex(random_bytes(32)),PASSWORD_DEFAULT);
          Database::q('INSERT INTO users (username,email,password,role,name,professor_id,is_active) VALUES (?,?,?,\'docente\',?,?,0)',[$v[3],$v[3],$randomPassword,$name,$id]);
          $uid=(int)$pdo->lastInsertId();$pdo->commit();
          if(!APP_URL)return ['ok'=>true,'id'=>$id,'activation_sent'=>false,'activation_error'=>'Configura APP_URL y SMTP para enviar la activación.'];
          $token=AccountActivation::issue($uid);$url=APP_URL.BASE.'/activar?token='.urlencode($token);$mail=Mailer::sendActivationEmail($v[3],$name,$url);
          return ['ok'=>true,'id'=>$id,'activation_sent'=>(bool)$mail['ok']];
        }
        $pdo->commit();
      }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
    }
    return ['ok' => true, 'id' => $id];
  }
  static function sendActivation($professorId){
    if(!APP_URL)return ['ok'=>false,'error'=>'Configura APP_URL en .env para generar enlaces de activación seguros.'];
    $u=Database::q("SELECT u.id,u.email,u.username,CONCAT(p.first_name,' ',p.last_name) name FROM users u JOIN professors p ON p.id=u.professor_id WHERE p.id=? AND u.is_active=0 LIMIT 1",[$professorId])->fetch();
    if(!$u)return ['ok'=>false,'error'=>'No hay una cuenta pendiente de activación para este docente.'];
    $token=AccountActivation::issue((int)$u['id']);$url=APP_URL.BASE.'/activar?token='.urlencode($token);$r=Mailer::sendActivationEmail($u['email']?:$u['username'],$u['name'],$url);
    return $r['ok']?['ok'=>true]:['ok'=>false,'error'=>'No se pudo enviar el correo. Revisa la configuración SMTP.'];
  }
  static function fpStatus($id) { return ['fingerprint_id' => Database::q("SELECT fingerprint_id FROM professors WHERE id=?", [$id])->fetchColumn() ?: null, 'cmd' => DeviceCmd::active($id)]; }
  static function startEnroll($id) { // el ESP32 consulta /api/comando y activa el sensor
    $s = self::fpStatus($id);
    if ($s['fingerprint_id']) return ['ok' => false, 'error' => 'Este docente ya tiene huella registrada.'];
    if ($s['cmd'] && in_array($s['cmd']['status'], ['pendiente', 'enviado'])) return ['ok' => false, 'error' => 'Ya hay un registro en curso.'];
    $slot = DeviceCmd::freeSlot(); if (!$slot) return ['ok' => false, 'error' => 'El sensor no tiene espacio libre.'];
    DeviceCmd::push('registrar', '*', $id, $slot); return ['ok' => true];
  }
  static function cancelEnroll($id) { Database::q("UPDATE device_cmds SET status='error',message='Cancelado' WHERE professor_id=? AND accion='registrar' AND status IN ('pendiente','enviado')", [$id]); }
  static function deleteFp($id, $aula = '*') {
    $fp = Database::q("SELECT fingerprint_id FROM professors WHERE id=?", [$id])->fetchColumn();
    if ($fp) { Database::q("UPDATE professors SET fingerprint_id=NULL WHERE id=?", [$id]); DeviceCmd::push('borrar', $aula, $id, $fp, 0, 'Borrando huella del sensor'); }
  }
  static function remove($id) { // borra al docente, sus clases y solicitudes; su huella se borra del sensor
    self::deleteFp($id);
    Database::q("DELETE FROM schedules WHERE professor_id=?", [$id]); Database::q("DELETE FROM requests WHERE professor_id=?", [$id]);
    Database::q("DELETE FROM users WHERE professor_id=?", [$id]); Database::q("DELETE FROM professors WHERE id=?", [$id]);
  }
}
