<?php
/** Eventos del contrato ESP32 y lectura unificada para el registro administrativo. */
class AccessEvent {
  static function record(int $devicePk,string $type,?int $fingerprint,?array $decision,string $origin,string $detail='',?string $at=null): void {
    $d=Database::q('SELECT d.device_id,d.classroom_id,c.name classroom FROM devices d LEFT JOIN classrooms c ON c.id=d.classroom_id WHERE d.id=?',[$devicePk])->fetch();
    if(!$d)return;
    Database::q('INSERT INTO access_events (dispositivo_id,aula_id,docente_id,fingerprint_id,event_type,authorized,code,origin,detail,created_at) VALUES (?,?,?,?,?,?,?,?,?,COALESCE(CAST(? AS timestamp),NOW()))',
      [$devicePk,$d['classroom_id']?:null,$decision['teacher']['id']??null,$fingerprint,$type,isset($decision['authorized'])?(int)$decision['authorized']:null,$decision['code']??$type,$origin,mb_substr($detail,0,255),$at]);
    if($type==='IDENTIFY'||$type==='OFFLINE_IDENTIFY'){
      $result=match($decision['code']??''){ 'ACCESS_GRANTED'=>'CONCEDIDO','OUTSIDE_SCHEDULE'=>'FUERA DE HORARIO',default=>'DENEGADO'};
      $teacher=$decision['teacher']['name']??null;
      Database::q('INSERT INTO access_logs (professor_id,professor_name,fingerprint_id,classroom,result,medium,origin,device_id,reason,created_at) VALUES (?,?,?,?,?,?,?,?,?,COALESCE(CAST(? AS timestamp),NOW()))',
        [$decision['teacher']['id']??null,$teacher,$fingerprint,$d['classroom']??'',$result,$at?'sin internet':'huella',$origin==='SIMULACION'?'SIMULACION':'ESP32 REAL',$d['device_id'],$decision['code']??null,$at]);
    }
  }
  static function filter(string $type='',string $room='',string $date='',string $origin=''): array {
    $where=['1=1'];$p=[];
    if($type!==''){$where[]='e.event_type=?';$p[]=$type;}
    if($room!==''){$where[]='c.name ILIKE ?';$p[]='%'.$room.'%';}
    if($date!==''){$where[]='DATE(e.created_at)=?';$p[]=$date;}
    if($origin!==''){$where[]='e.origin=?';$p[]=$origin;}
    return Database::q('SELECT e.id,e.created_at,c.name classroom,CONCAT(p.first_name,\' \',p.last_name) professor_name,e.fingerprint_id,
      CASE WHEN e.authorized=1 THEN \'CONCEDIDO\' WHEN e.authorized=0 THEN \'DENEGADO\' ELSE e.code END result,
      e.code,e.event_type,e.origin,COALESCE(e.detail,e.code) reason FROM access_events e LEFT JOIN classrooms c ON c.id=e.aula_id LEFT JOIN professors p ON p.id=e.docente_id WHERE '.implode(' AND ',$where).' ORDER BY e.id DESC LIMIT 300',$p)->fetchAll();
  }
}
