<?php
/** Panel de administración de dispositivos ESP32 y cola de comandos v2. */
class DispositivosController extends Controller {
  function index() { $this->page('Lectores de huella','devices','dispositivos'); }
  function list() {
    $rows=Database::q('SELECT d.id,d.device_id,d.name,d.classroom_id,c.name classroom_code,c.pavilion,d.active,d.last_seen,d.ip_address,d.status,d.firmware,d.wifi_rssi,d.tamper_open,d.templates_count FROM devices d LEFT JOIN classrooms c ON c.id=d.classroom_id ORDER BY d.id')->fetchAll();
    foreach($rows as &$r){$r['online']=!empty($r['last_seen'])&&(time()-strtotime($r['last_seen'])<90);$r['fingerprints']=(int)Database::q('SELECT COUNT(*) FROM huellas_docente WHERE dispositivo_id=? AND active=1',[$r['id']])->fetchColumn();} unset($r);
    $this->json(['devices'=>$rows,'rooms'=>Database::q('SELECT id,name FROM classrooms ORDER BY name')->fetchAll(),'teachers'=>Database::q("SELECT id,CONCAT(first_name,' ',last_name) name,active FROM professors ORDER BY last_name")->fetchAll(),
      'commands'=>Database::q('SELECT c.*,d.device_id,cl.name classroom_code,p.first_name,p.last_name FROM device_commands c JOIN devices d ON d.id=c.dispositivo_id LEFT JOIN classrooms cl ON cl.id=d.classroom_id LEFT JOIN professors p ON p.id=c.docente_id ORDER BY c.id DESC LIMIT 80')->fetchAll(),
      'fingerprints'=>Database::q('SELECT f.*,d.device_id,cl.name classroom_code,p.first_name,p.last_name FROM huellas_docente f JOIN devices d ON d.id=f.dispositivo_id LEFT JOIN classrooms cl ON cl.id=d.classroom_id JOIN professors p ON p.id=f.docente_id WHERE f.active=1 ORDER BY d.device_id,f.fingerprint_id')->fetchAll(),
      'secret_key_configured'=>DeviceSecrets::configured()]);
  }
  function create() {
    $i=$this->input();$room=(int)($i['classroom_id']??0);$code=(string)Database::q('SELECT name FROM classrooms WHERE id=?',[$room])->fetchColumn();
    $id='TK-'.preg_replace('/[^A-Za-z0-9]/','',$code);$n=1;while(Database::q('SELECT 1 FROM devices WHERE device_id=?',[$id])->fetch())$id='TK-'.preg_replace('/[^A-Za-z0-9]/','',$code).'-'.(++$n);
    $name=trim($i['name']??'')?:'Lector de huella Aula '.$code;
    try{$d=DeviceManager::create($id,$name,$room);$this->json(['ok'=>true,'device_id'=>$id,'secret'=>$d['secret'],'message'=>'Copia el secreto ahora; no volverá a mostrarse.']);}
    catch(Throwable $e){$this->json(['ok'=>false,'error'=>$e->getMessage()]);}
  }
  function rotate() {
    try{$id=(int)($this->input()['id']??0);$secret=DeviceManager::rotate($id);$this->json(['ok'=>true,'device_id'=>Database::q('SELECT device_id FROM devices WHERE id=?',[$id])->fetchColumn(),'secret'=>$secret,'message'=>'Configura el lector con este secreto ahora; no se mostrará de nuevo.']);}
    catch(Throwable $e){$this->json(['ok'=>false,'error'=>$e->getMessage()]);}
  }
  function toggle() { $i=$this->input();Database::q('UPDATE devices SET active=? WHERE id=?',[(int)!empty($i['active']),(int)($i['id']??0)]);$this->json(['ok'=>true]); }
  function command() {
    $i=$this->input();try{DeviceManager::enqueue((int)($i['device_id']??0),(string)($i['type']??''),isset($i['fingerprint_id'])?(int)$i['fingerprint_id']:null,isset($i['teacher_id'])?(int)$i['teacher_id']:null,(int)($i['open_ms']??5000),(int)($_SESSION['uid']??0)?:null);$this->json(['ok'=>true]);}
    catch(Throwable $e){$this->json(['ok'=>false,'error'=>$e->getMessage()]);}
  }
}
