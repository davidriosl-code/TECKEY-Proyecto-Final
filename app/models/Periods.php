<?php
/** Los 20 periodos de 50 minutos y funciones para convertir horas y periodos. */
class Periods { // 20 periodos de 50 minutos (6:20 a 23:00)
  const PT = ['06:20','07:10','08:00','08:50','09:40','10:30','11:20','12:10','13:00','13:50','14:40','15:30','16:20','17:10','18:00','18:50','19:40','20:30','21:20','22:10','23:00'];
  static function range($p0, $n) { return [self::PT[$p0 - 1], self::PT[$p0 - 1 + $n]]; } // p0 va de 1 a 20
  static function aligned($s, $e) { $s = substr($s, 0, 5); $e = substr($e, 0, 5); return in_array($s, self::PT) && in_array($e, self::PT) && $s < $e; }
  static function index($t) { $i = array_search(substr($t, 0, 5), self::PT); return $i === false ? 0 : $i; }
}
