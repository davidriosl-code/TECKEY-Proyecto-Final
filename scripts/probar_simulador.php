<?php
/** Prueba CLI de AccessDecisionService contra filas controladas del dispositivo de prueba. */
if(PHP_SAPI!=='cli'){http_response_code(403);exit("Forbidden\n");}
define('APP',dirname(__DIR__).'/app');
require APP.'/config/config.php';
spl_autoload_register(function($class){foreach(['core','models','controllers'] as $dir){$f=APP.'/'.$dir.'/'.$class.'.php';if(is_file($f)){require_once $f;return;}}});
$deviceId=$argv[1]??'ESP32-PRUEBA';$device=Database::q('SELECT id FROM devices WHERE device_id=? AND active=1',[$deviceId])->fetch();
if(!$device){fwrite(STDERR,"Dispositivo activo no encontrado: $deviceId\n");exit(1);}$pk=(int)$device['id'];
function enrollFixture(int $devicePk,int $fid,int $teacher):void{
  $cmd=DeviceManager::enqueue($devicePk,'ENROLL',$fid,$teacher,5000,null);
  Database::q("UPDATE device_commands SET status='ENVIADO',attempts=1 WHERE id=?",[$cmd]);
  DeviceManager::complete($devicePk,$cmd,true,$fid,'CLI test enrollment');
}
function assertScenario(int $devicePk,string $deviceId,?int $fid,string $expected,DateTimeImmutable $now,string $label):void{
  $decision=AccessDecisionService::decide($deviceId,$fid,$now);
  if($decision['code']!==$expected)throw new RuntimeException("$label: esperado $expected, obtenido {$decision['code']}");
  AccessEvent::record($devicePk,'IDENTIFY',$fid,$decision,'SIMULACION','CLI simulador: '.$label);
  echo "$label => {$decision['code']} [SIMULACION]\n";
}
try{
  $tz=new DateTimeZone('America/Lima');$nowUnknown=new DateTimeImmutable('2026-11-22 12:00:00',$tz);$nowWrong=new DateTimeImmutable('2026-11-23 12:00:00',$tz);
  // Profesor 7 ya fue vinculado a posición 5 por el flujo real de ENROLL virtual.
  assertScenario($pk,$deviceId,null,'UNKNOWN_FINGERPRINT',$nowUnknown,'Huella desconocida');
  $old=(int)Database::q('SELECT active FROM professors WHERE id=7')->fetchColumn();
  $pdo=Database::pdo();$pdo->beginTransaction();
  try{Database::q('UPDATE professors SET active=0 WHERE id=7');$d=AccessDecisionService::decide($deviceId,5,$nowUnknown);
    if($d['code']!=='TEACHER_INACTIVE')throw new RuntimeException('Docente inactivo: obtenido '.$d['code']);
    AccessEvent::record($pk,'IDENTIFY',5,$d,'SIMULACION','CLI simulador: Docente inactivo');
    Database::q('UPDATE professors SET active=? WHERE id=7',[$old]);$pdo->commit();echo "Docente inactivo => {$d['code']} [SIMULACION; active restaurado]\n";
  }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
  assertScenario($pk,$deviceId,5,'OUTSIDE_SCHEDULE',$nowUnknown,'Fuera de horario');
  // La profesora 1 tiene una clase registrada en A109 el lunes de 08:50 a 12:10.
  enrollFixture($pk,6,1);
  assertScenario($pk,$deviceId,6,'WRONG_CLASSROOM',$nowWrong,'Aula incorrecta');
  $n=(int)Database::q("SELECT COUNT(*) FROM access_events WHERE dispositivo_id=? AND origin='SIMULACION' AND detail LIKE 'CLI simulador:%'",[$pk])->fetchColumn();
  if($n<4)throw new RuntimeException("Se esperaban al menos cuatro eventos SIMULACION; hay $n.");
  echo "Eventos SIMULACION registrados: $n\n";
}catch(Throwable $e){fwrite(STDERR,'Fallo: '.$e->getMessage().PHP_EOL);exit(1);}
