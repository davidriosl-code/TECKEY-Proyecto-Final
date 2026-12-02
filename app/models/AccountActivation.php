<?php
/** Tokens de activación docente, hash-only y de un solo uso. */
class AccountActivation {
  static function issue(int $userId): string {
    $token=bin2hex(random_bytes(32));Database::q('UPDATE account_activations SET used_at=NOW() WHERE user_id=? AND used_at IS NULL',[$userId]);
    Database::q('INSERT INTO account_activations (user_id,token_hash,expires_at) VALUES (?,?,NOW()+INTERVAL \'24 hours\')',[$userId,hash('sha256',$token)]);return $token;
  }
  static function find(string $token): ?array {
    if(!preg_match('/^[a-f0-9]{64}$/i',$token))return null;
    return Database::q('SELECT id,user_id FROM account_activations WHERE token_hash=? AND used_at IS NULL AND expires_at>NOW() LIMIT 1',[hash('sha256',$token)])->fetch()?:null;
  }
  static function consume(string $token,string $password): bool {
    $pdo=Database::pdo();$pdo->beginTransaction();
    try{$row=Database::q('SELECT id,user_id FROM account_activations WHERE token_hash=? AND used_at IS NULL AND expires_at>NOW() FOR UPDATE',[hash('sha256',$token)])->fetch();if(!$row){$pdo->rollBack();return false;}
      Database::q('UPDATE users SET password=?,is_active=1 WHERE id=?',[password_hash($password,PASSWORD_DEFAULT),(int)$row['user_id']]);
      Database::q('UPDATE account_activations SET used_at=NOW() WHERE id=?',[(int)$row['id']]);$pdo->commit();return true;
    }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
  }
}
