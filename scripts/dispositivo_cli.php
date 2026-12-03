<?php
/** Herramienta local para pruebas de dispositivos. Solo CLI; no es endpoint web. */
if(PHP_SAPI!=='cli'){http_response_code(403);exit("Forbidden\n");}
define('APP',dirname(__DIR__).'/app');
require APP.'/config/config.php';
spl_autoload_register(function($class){foreach(['core','models','controllers'] as $dir){$f=APP.'/'.$dir.'/'.$class.'.php';if(is_file($f)){require_once $f;return;}}});

function usage(): never {fwrite(STDERR,"Uso:\n  php scripts/dispositivo_cli.php crear <device_id> <codigo_aula>\n  php scripts/dispositivo_cli.php comando <device_id> ENROLL <posicion> <id_docente>\n");exit(2);}
$args=$argv;array_shift($args);$action=$args[0]??'';
try{
  if($action==='crear'){
    if(count($args)!==3)usage();[$_, $deviceId,$roomCode]=$args;
    $room=Database::q('SELECT id FROM classrooms WHERE name=?',[$roomCode])->fetch();if(!$room)throw new RuntimeException("No existe el aula $roomCode.");
    $device=DeviceManager::create($deviceId,'Dispositivo de prueba '.$deviceId,(int)$room['id']);
    echo "Dispositivo creado: {$device['device_id']}\nSecreto (mostrar una sola vez): {$device['secret']}\n";exit(0);
  }
  if($action==='comando'){
    if(count($args)!==5)usage();[$_,$deviceId,$type,$position,$teacherId]=$args;
    if($type!=='ENROLL')throw new InvalidArgumentException('Este comando CLI solo acepta ENROLL.');
    $device=Database::q('SELECT id,classroom_id FROM devices WHERE device_id=? AND active=1',[$deviceId])->fetch();if(!$device)throw new RuntimeException('Dispositivo de prueba no encontrado o inactivo.');
    $hasSlot=Database::q('SELECT 1 FROM schedules WHERE professor_id=? AND classroom_id=? LIMIT 1',[(int)$teacherId,(int)$device['classroom_id']])->fetch();
    if(!$hasSlot)throw new RuntimeException('El docente elegido no tiene horario en el aula del dispositivo.');
    $commandId=DeviceManager::enqueue((int)$device['id'],'ENROLL',(int)$position,(int)$teacherId,5000,null);
    echo "Comando ENROLL creado: $commandId\n";exit(0);
  }
  usage();
}catch(Throwable $e){fwrite(STDERR,'Error: '.$e->getMessage().PHP_EOL);exit(1);}
