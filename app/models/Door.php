<?php
/** Estado de la puerta de cada aula (abierta o cerrada). */
class Door { // estado de la puerta de cada aula (abierta o cerrada)
  static function open($aula, $seg, $who = null) {
    Database::q("INSERT INTO door_state (aula,state,until_at,by_name) VALUES (?,'abierta',NOW()+(CAST(? AS int)*INTERVAL '1 second'),?)
      ON CONFLICT (aula) DO UPDATE SET state='abierta',until_at=EXCLUDED.until_at,by_name=EXCLUDED.by_name", [$aula, max(1, (int)$seg), $who]);
  }
  static function close($aula) { Database::q("UPDATE door_state SET state='cerrada',until_at=NULL WHERE aula=?", [$aula]); }
  private static function fmt($r) {
    if ($r && $r['state'] == 'abierta' && $r['until_at'] && strtotime($r['until_at']) > time()) return ['abierta' => true, 'hasta' => substr($r['until_at'], 11, 5), 'por' => $r['by_name']];
    return ['abierta' => false];
  }
  static function state($aula) { return self::fmt(Database::q("SELECT * FROM door_state WHERE aula=?", [$aula])->fetch()); }
  static function all() { $o = []; foreach (Database::q("SELECT * FROM door_state")->fetchAll() as $r) $o[$r['aula']] = self::fmt($r); return $o; }
}
