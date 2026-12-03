<?php
/** Acciones compartidas por el panel administrativo y herramientas CLI. */
class DeviceManager {
  static function create(string $deviceId,string $name,int $roomId): array {
    if(!DeviceSecrets::configured())throw new RuntimeException('DEVICE_SECRET_KEY falta o no es válida.');
    if(!preg_match('/^[A-Za-z0-9_-]{1,40}$/',$deviceId)||trim($name)==='')throw new InvalidArgumentException('ID o nombre del dispositivo inválido.');
    if(!Database::q('SELECT 1 FROM classrooms WHERE id=?',[$roomId])->fetchColumn())throw new InvalidArgumentException('El aula no existe.');
    if(Database::q('SELECT 1 FROM devices WHERE device_id=?',[$deviceId])->fetch())throw new RuntimeException('Ese identificador de dispositivo ya existe.');
    $secret=DeviceSecrets::generate();
    Database::q("INSERT INTO devices (device_id,name,classroom_id,status,active,secret_ciphertext) VALUES (?,?,?,'offline',1,?)",[$deviceId,trim($name),$roomId,DeviceSecrets::encrypt($secret)]);
    return ['id'=>(int)Database::pdo()->lastInsertId(),'device_id'=>$deviceId,'secret'=>$secret];
  }
  static function rotate(int $id): string {
    if(!DeviceSecrets::configured())throw new RuntimeException('DEVICE_SECRET_KEY falta o no es válida.');
    $secret=DeviceSecrets::generate();$n=Database::q('UPDATE devices SET secret_ciphertext=? WHERE id=?',[DeviceSecrets::encrypt($secret),$id])->rowCount();
    if(!$n)throw new RuntimeException('Dispositivo no encontrado.');return $secret;
  }
  static function enqueue(int $deviceId,string $type,?int $fingerprintId=null,?int $teacherId=null,int $openMs=5000,?int $createdBy=null): int {
    if(!Database::q('SELECT 1 FROM devices WHERE id=? AND active=1',[$deviceId])->fetch())throw new InvalidArgumentException('Dispositivo inválido o desactivado.');
    if(!in_array($type,['ENROLL','DELETE','OPEN'],true))throw new InvalidArgumentException('Tipo de comando inválido.');
    if($type==='OPEN'){$fingerprintId=null;$teacherId=null;$openMs=max(1000,min(10000,$openMs));}
    else{
      if($fingerprintId===null||$fingerprintId<1||$fingerprintId>300)throw new InvalidArgumentException('La posición debe estar entre 1 y 300.');
      if($type==='ENROLL'){
        $teacher=Database::q('SELECT active FROM professors WHERE id=?',[$teacherId])->fetch();
        if(!$teacher||(int)$teacher['active']!==1)throw new InvalidArgumentException('Elige un docente activo.');
        if(Database::q('SELECT 1 FROM huellas_docente WHERE dispositivo_id=? AND fingerprint_id=? AND active=1',[$deviceId,$fingerprintId])->fetch())throw new InvalidArgumentException('Esa posición ya está asociada en este dispositivo.');
      }elseif(!Database::q('SELECT 1 FROM huellas_docente WHERE dispositivo_id=? AND fingerprint_id=? AND active=1',[$deviceId,$fingerprintId])->fetch())throw new InvalidArgumentException('No existe una asociación de huella para borrar en este dispositivo.');
      if(Database::q("SELECT 1 FROM device_commands WHERE dispositivo_id=? AND fingerprint_id=? AND status IN ('PENDIENTE','ENVIADO')",[$deviceId,$fingerprintId])->fetch())throw new InvalidArgumentException('Ya hay un comando pendiente para esa posición.');
    }
    Database::q("INSERT INTO device_commands (dispositivo_id,command_type,fingerprint_id,docente_id,open_ms,status,created_by) VALUES (?,?,?,?,?,'PENDIENTE',?)",[$deviceId,$type,$fingerprintId,$teacherId,$openMs,$createdBy]);
    return (int)Database::pdo()->lastInsertId();
  }
  /** Completa un comando a partir de un resultado del dispositivo. */
  static function complete(int $deviceId,int $commandId,bool $ok,int $fingerprintId,string $message): void {
    $cmd=Database::q('SELECT * FROM device_commands WHERE id=? AND dispositivo_id=? FOR UPDATE',[$commandId,$deviceId])->fetch();
    if(!$cmd||$cmd['status']!=='ENVIADO')throw new InvalidArgumentException('Comando desconocido o no enviado.');
    if($cmd['fingerprint_id']!==null&&$fingerprintId!==(int)$cmd['fingerprint_id'])throw new InvalidArgumentException('fingerprint_id no coincide con el comando.');
    if($ok&&$cmd['command_type']==='ENROLL'){
      if($fingerprintId<1||$fingerprintId>300||!$cmd['docente_id'])throw new InvalidArgumentException('Asociación ENROLL inválida.');
      Database::q('INSERT INTO huellas_docente (dispositivo_id,fingerprint_id,docente_id) VALUES (?,?,?) ON CONFLICT (dispositivo_id,fingerprint_id) DO UPDATE SET docente_id=EXCLUDED.docente_id,active=1',[$deviceId,$fingerprintId,(int)$cmd['docente_id']]);
    }elseif($ok&&$cmd['command_type']==='DELETE')Database::q('DELETE FROM huellas_docente WHERE dispositivo_id=? AND fingerprint_id=?',[$deviceId,$fingerprintId]);
    Database::q('UPDATE device_commands SET status=?,result=?,updated_at=NOW() WHERE id=?',[$ok?'HECHO':'FALLIDO',mb_substr($message,0,255),$commandId]);
  }
}
