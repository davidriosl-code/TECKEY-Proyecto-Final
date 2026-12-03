<?php
/** Calcula si la semana es impar o par desde el primer lunes del ciclo. */
class Cycle { // semana impar/par a partir del "primer lunes del ciclo"
  static function week($date = null) {
    $f = Database::q("SELECT first_monday FROM cycles WHERE active=1 LIMIT 1")->fetchColumn();
    if (!$f) return null;
    $n = floor((strtotime($date ?: date('Y-m-d')) - strtotime($f)) / 604800);
    return $n % 2 == 0 ? 'impar' : 'par';
  }
}
