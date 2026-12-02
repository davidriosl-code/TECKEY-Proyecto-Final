<?php
/** Límite de intentos por ventana temporal, usando sujeto seudonimizado. */
class RateLimiter {
  private static function key(string $subject): string { return hash('sha256',$subject); }
  static function allowed(string $scope,string $subject,int $max=5,int $windowMinutes=15): bool {
    Database::q('DELETE FROM auth_attempts WHERE created_at < NOW() - INTERVAL \'1 day\'');
    $n=(int)Database::q('SELECT COUNT(*) FROM auth_attempts WHERE scope=? AND subject_hash=? AND created_at>=NOW()-(CAST(? AS int)*INTERVAL \'1 minute\')',[$scope,self::key($scope."\0".$subject),$windowMinutes])->fetchColumn();
    return $n<$max;
  }
  static function hit(string $scope,string $subject): void { Database::q('INSERT INTO auth_attempts (scope,subject_hash) VALUES (?,?)',[$scope,self::key($scope."\0".$subject)]); }
  static function clear(string $scope,string $subject): void { Database::q('DELETE FROM auth_attempts WHERE scope=? AND subject_hash=?',[$scope,self::key($scope."\0".$subject)]); }
}
