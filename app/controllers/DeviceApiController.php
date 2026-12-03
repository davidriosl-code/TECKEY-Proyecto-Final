<?php
/** Endpoints nuevos ESP32. Autenticación HMAC por dispositivo, sin sesión ni CSRF. */
class DeviceApiController extends Controller {
  protected $role = null;
  private $device;
  private $body;
  private $raw;
  private $requestId;
  private $path;

  private function output(int $status, array $data, bool $cache = true): never {
    $pdo = Database::pdo();
    $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($cache && $this->device && $this->requestId) {
      Database::q('INSERT INTO device_requests (dispositivo_id,request_id,http_status,response_body) VALUES (?,?,?,?)',
        [(int)$this->device['id'],$this->requestId,$status,$json]);
    }
    if ($pdo->inTransaction()) $pdo->commit();
    http_response_code($status); header('Content-Type: application/json; charset=utf-8'); echo $json; exit;
  }
  private function reject(int $status, string $code, string $message, bool $cache = false): never {
    $this->output($status,['success'=>false,'code'=>$code,'message'=>$message],$cache);
  }
  private function begin(string $route): void {
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') $this->reject(405,'INVALID_REQUEST','Solo POST');
    $this->path = '/api/esp32/'.$route;
    $deviceId = (string)($_SERVER['HTTP_X_DEVICE_ID'] ?? '');
    if ($deviceId === '') $this->reject(401,'DEVICE_UNAUTHORIZED','Dispositivo no registrado');
    $this->device = Database::q('SELECT * FROM devices WHERE device_id=? LIMIT 1',[$deviceId])->fetch();
    if (!$this->device) $this->reject(401,'DEVICE_UNAUTHORIZED','Dispositivo no registrado');
    try { $secret = DeviceSecrets::decrypt($this->device['secret_ciphertext'] ?? ''); }
    catch (Throwable $e) { $this->reject(401,'DEVICE_UNAUTHORIZED','Dispositivo no autorizado'); }
    $ts = (string)($_SERVER['HTTP_X_TIMESTAMP'] ?? '');
    $signature = strtolower((string)($_SERVER['HTTP_X_SIGNATURE'] ?? ''));
    $this->raw = file_get_contents('php://input'); if ($this->raw === false) $this->raw = '';
    $expected = hash_hmac('sha256',$ts."\n".$this->path."\n".$this->raw,$secret);
    if (!hash_equals($expected,$signature)) $this->reject(401,'BAD_SIGNATURE','Firma inválida');
    if (!ctype_digit($ts) || abs(time()-(int)$ts)>120) $this->reject(401,'EXPIRED_TIMESTAMP','Hora fuera de rango');
    if (!(int)$this->device['active']) $this->reject(403,'DEVICE_INACTIVE','Dispositivo desactivado');
    $decoded = json_decode($this->raw,true);
    if (!is_array($decoded) || json_last_error() !== JSON_ERROR_NONE) $this->reject(400,'INVALID_REQUEST','JSON inválido');
    $this->body = $decoded;
    $this->requestId = $decoded['request_id'] ?? null;
    if (!is_string($this->requestId) || !preg_match('/^[A-Za-z0-9_-]{1,64}$/',$this->requestId)) $this->reject(400,'INVALID_REQUEST','request_id inválido');
    $pdo = Database::pdo(); $pdo->beginTransaction();
    Database::q('DELETE FROM device_requests WHERE created_at < NOW() - INTERVAL \'10 minutes\'');
    $prior = Database::q('SELECT http_status,response_body FROM device_requests WHERE dispositivo_id=? AND request_id=?',[(int)$this->device['id'],$this->requestId])->fetch();
    if ($prior) {
      Database::q('UPDATE devices SET last_seen=NOW(),ip_address=? WHERE id=?',[$_SERVER['REMOTE_ADDR'] ?? null,(int)$this->device['id']]);
      $pdo->commit(); http_response_code((int)$prior['http_status']); header('Content-Type: application/json; charset=utf-8'); header('X-Replay: 1'); echo $prior['response_body']; exit;
    }
    Database::q('UPDATE devices SET last_seen=NOW(),ip_address=? WHERE id=?',[$_SERVER['REMOTE_ADDR'] ?? null,(int)$this->device['id']]);
  }
  private function logEvent(string $type, ?int $fingerprint, ?array $decision, string $origin, string $detail=''): void {
    AccessEvent::record((int)$this->device['id'],$type,$fingerprint,$decision,$origin,$detail);
  }
  function identify(): void {
    try {
      $this->begin('identify'); $fid=$this->body['fingerprint_id'] ?? null; $confidence=$this->body['confidence'] ?? 0;
      if (($fid !== null && (!is_int($fid) || $fid<1 || $fid>300)) || !is_int($confidence) || $confidence<0 || $confidence>500) $this->reject(400,'INVALID_REQUEST','fingerprint_id o confidence inválido',true);
      $result=AccessDecisionService::decide($this->device['device_id'],$fid);
      $this->logEvent('IDENTIFY',$fid,$result,'ESP32_REAL','confidence='.$confidence);
      $this->output(200,$result);
    } catch (Throwable $e) { $this->internalError($e); }
  }
  function heartbeat(): void {
    try {
      $this->begin('heartbeat'); $b=$this->body;
      if (!isset($b['fw'],$b['ip'],$b['rssi'],$b['uptime_s'],$b['tamper'],$b['templates']) || !is_string($b['fw']) || !is_string($b['ip']) || !is_int($b['rssi']) || !is_int($b['uptime_s']) || !is_bool($b['tamper']) || !is_int($b['templates']) || $b['templates']<0 || $b['templates']>300) $this->reject(400,'INVALID_REQUEST','heartbeat inválido',true);
      Database::q('UPDATE devices SET firmware=?,wifi_rssi=?,tamper_open=?,templates_count=?,status=\'online\' WHERE id=?',
        [mb_substr($b['fw'],0,40),$b['rssi'],(int)$b['tamper'],min(300,$b['templates']),(int)$this->device['id']]);
      $dev=Database::q('SELECT * FROM devices WHERE id=?',[(int)$this->device['id']])->fetch();
      Database::q("UPDATE device_commands SET status=CASE WHEN attempts>=3 THEN 'FALLIDO' ELSE 'PENDIENTE' END, result=CASE WHEN attempts>=3 THEN 'Sin respuesta del dispositivo' ELSE result END, updated_at=NOW() WHERE dispositivo_id=? AND status='ENVIADO' AND updated_at<NOW()-INTERVAL '2 minutes'",[(int)$dev['id']]);
      $cmd=Database::q("SELECT * FROM device_commands WHERE dispositivo_id=? AND status='PENDIENTE' AND attempts<3 ORDER BY id LIMIT 1",[(int)$dev['id']])->fetch();
      $command=null;
      if($cmd){ Database::q("UPDATE device_commands SET status='ENVIADO',attempts=attempts+1,updated_at=NOW() WHERE id=?",[(int)$cmd['id']]);
        $command=['id'=>(int)$cmd['id'],'type'=>$cmd['command_type'],'fingerprint_id'=>$cmd['fingerprint_id']!==null?(int)$cmd['fingerprint_id']:null];
        if($cmd['command_type']==='OPEN')$command['open_ms']=(int)($cmd['open_ms']?:5000);
      }
      $room=Database::q('SELECT c.name FROM classrooms c WHERE c.id=?',[$dev['classroom_id']])->fetchColumn();
      $this->output(200,['success'=>true,'code'=>'OK','message'=>'ok','server_time'=>time(),'device'=>['classroom_code'=>$room?:'','name'=>$dev['name']],'command'=>$command]);
    } catch (Throwable $e) { $this->internalError($e); }
  }
  function event(): void {
    try {
      $this->begin('event'); $b=$this->body; $type=$b['type']??null; $allowed=['BOOT','EXIT_BUTTON','STUDENT_CALL','TAMPER_OPEN','TAMPER_CLOSED','SENSOR_ERROR','OFFLINE_IDENTIFY'];
      if (!is_string($type) || !in_array($type,$allowed,true) || !isset($b['detail']) || !is_string($b['detail'])) $this->reject(400,'INVALID_REQUEST','type o detail inválido',true);
      if ($type==='OFFLINE_IDENTIFY') {
        // Acceso decidido por el ESP32 sin internet, con el horario guardado. Se registra con la hora real en que ocurrió.
        $fid=$b['fingerprint_id']??null; $code=$b['code']??null; $at=$b['at']??null;
        $codes=['ACCESS_GRANTED','UNKNOWN_FINGERPRINT','TEACHER_INACTIVE','OUTSIDE_SCHEDULE','NO_SCHEDULE'];
        if (($fid!==null && (!is_int($fid)||$fid<1||$fid>300)) || !is_string($code) || !in_array($code,$codes,true) || !is_int($at) || $at<1700000000 || $at>time()+300) $this->reject(400,'INVALID_REQUEST','OFFLINE_IDENTIFY inválido',true);
        $teacher=null;
        if ($fid!==null) { $t=Database::q('SELECT p.id,p.first_name,p.last_name FROM huellas_docente f JOIN professors p ON p.id=f.docente_id WHERE f.dispositivo_id=? AND f.fingerprint_id=? LIMIT 1',[(int)$this->device['id'],$fid])->fetch();
          if ($t) $teacher=['id'=>(int)$t['id'],'name'=>trim($t['first_name'].' '.$t['last_name'])]; }
        $decision=['authorized'=>$code==='ACCESS_GRANTED','code'=>$code==='NO_SCHEDULE'?'OUTSIDE_SCHEDULE':$code,'teacher'=>$teacher];
        $when=(new DateTimeImmutable('@'.$at))->setTimezone(new DateTimeZone('America/Lima'))->format('Y-m-d H:i:s');
        AccessEvent::record((int)$this->device['id'],'OFFLINE_IDENTIFY',$fid,$decision,'ESP32_REAL','Sin internet: '.mb_substr($b['detail'],0,200),$when);
        $this->output(200,['success'=>true,'code'=>'OK','message'=>'registrado']);
      }
      if($type==='TAMPER_OPEN'||$type==='TAMPER_CLOSED')Database::q('UPDATE devices SET tamper_open=? WHERE id=?',[$type==='TAMPER_OPEN'?1:0,(int)$this->device['id']]);
      $this->logEvent($type,null,null,'ESP32_REAL',$b['detail']);
      $this->output(200,['success'=>true,'code'=>'OK','message'=>'registrado']);
    } catch (Throwable $e) { $this->internalError($e); }
  }
  /** Horario del aula de los próximos días + huellas del sensor, para el modo sin internet. */
  function schedule(): void {
    try {
      $this->begin('schedule');
      $dev=$this->device; $room=(int)$dev['classroom_id'];
      $fps=Database::q('SELECT f.fingerprint_id f,p.id t,p.first_name,p.last_name,p.active FROM huellas_docente f JOIN professors p ON p.id=f.docente_id WHERE f.dispositivo_id=? AND f.active=1 ORDER BY f.fingerprint_id',[(int)$dev['id']])->fetchAll();
      $fingerprints=array_map(fn($r)=>['f'=>(int)$r['f'],'t'=>(int)$r['t'],'n'=>mb_substr(trim($r['first_name'].' '.$r['last_name']),0,40),'a'=>(int)$r['active']],$fps);
      $teachers=array_flip(array_column($fingerprints,'t'));
      $windows=array_values(array_filter(AccessDecisionService::roomWindows($room,8),fn($w)=>isset($teachers[$w['t']])));
      $code=Database::q('SELECT name FROM classrooms WHERE id=?',[$room])->fetchColumn();
      $this->output(200,['success'=>true,'code'=>'OK','generated_at'=>time(),'classroom_code'=>$code,'tolerance_min'=>AccessDecisionService::TOLERANCIA_MIN,
        'open_ms'=>5000,'fingerprints'=>$fingerprints,'windows'=>$windows],false);
    } catch (Throwable $e) { $this->internalError($e); }
  }
  function commandResult(): void {
    try {
      $this->begin('command-result'); $b=$this->body;
      if (!isset($b['command_id']) || !is_int($b['command_id']) || !isset($b['ok']) || !is_bool($b['ok']) || !isset($b['fingerprint_id']) || !is_int($b['fingerprint_id']) || !isset($b['message']) || !is_string($b['message'])) $this->reject(400,'INVALID_REQUEST','command-result inválido',true);
      $cmd=Database::q('SELECT * FROM device_commands WHERE id=? AND dispositivo_id=? FOR UPDATE',[$b['command_id'],(int)$this->device['id']])->fetch();
      if(!$cmd || $cmd['status']!=='ENVIADO')$this->reject(400,'INVALID_REQUEST','Comando desconocido o no enviado',true);
      if($cmd['fingerprint_id']!==null && $b['fingerprint_id']!==(int)$cmd['fingerprint_id'])$this->reject(400,'INVALID_REQUEST','fingerprint_id no coincide con el comando',true);
      $ok=$b['ok'];
      if($ok && $cmd['command_type']==='ENROLL'){
        if($b['fingerprint_id']<1 || $b['fingerprint_id']>300 || !$cmd['docente_id'])$this->reject(400,'INVALID_REQUEST','Asociación ENROLL inválida',true);
        Database::q('INSERT INTO huellas_docente (dispositivo_id,fingerprint_id,docente_id) VALUES (?,?,?) ON CONFLICT (dispositivo_id,fingerprint_id) DO UPDATE SET docente_id=EXCLUDED.docente_id,active=1',[(int)$this->device['id'],$b['fingerprint_id'],(int)$cmd['docente_id']]);
      } elseif($ok && $cmd['command_type']==='DELETE') Database::q('DELETE FROM huellas_docente WHERE dispositivo_id=? AND fingerprint_id=?',[(int)$this->device['id'],(int)$cmd['fingerprint_id']]);
      Database::q('UPDATE device_commands SET status=?,result=?,updated_at=NOW() WHERE id=?',[$ok?'HECHO':'FALLIDO',mb_substr($b['message'],0,255),(int)$cmd['id']]);
      $this->output(200,['success'=>true,'code'=>'OK','message'=>'registrado']);
    } catch (Throwable $e) { $this->internalError($e); }
  }
  private function internalError(Throwable $e): never {
    error_log('TECKEY ESP32 API: '.$e->getMessage()); if(Database::pdo()->inTransaction())Database::pdo()->rollBack();
    http_response_code(500); header('Content-Type: application/json; charset=utf-8'); echo json_encode(['success'=>false,'code'=>'SERVER_ERROR','message'=>'Error interno']); exit;
  }
}
