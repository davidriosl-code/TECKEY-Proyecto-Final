<?php
/** Solicitudes: listar y responder (habilitar o rechazar). */
class RoomRequest {
  private const SQL = "SELECT r.*,CONCAT(p.first_name,' ',p.last_name) prof,c.name aula FROM requests r JOIN professors p ON p.id=r.professor_id JOIN classrooms c ON c.id=r.classroom_id";
  static function all() { return Database::q(self::SQL . " ORDER BY r.status='pendiente' DESC,r.id DESC LIMIT 100")->fetchAll(); }
  static function pending() { return Database::q(self::SQL . " WHERE r.status='pendiente' ORDER BY r.id DESC")->fetchAll(); }
  static function count() { return (int)Database::q("SELECT COUNT(*) FROM requests WHERE status='pendiente'")->fetchColumn(); }
  static function resolve($id, $ok, $msg) { // devuelve un texto de error o null si todo salió bien
    $r = Database::q("SELECT * FROM requests WHERE id=? AND status='pendiente'", [$id])->fetch();
    if (!$r) return 'La solicitud ya fue respondida.';
    if ($ok && ($b = Schedule::busy($r['classroom_id'], $r['date'], $r['start_time'], $r['end_time'])))
      return "No se puede habilitar: $b Rechaza la solicitud con un mensaje para que el docente elija otra aula u horario.";
    Database::q("UPDATE requests SET status=?,reply=?,resolved_at=NOW() WHERE id=?", [$ok ? 'aprobada' : 'rechazada', $msg ?: ($ok ? 'Aula habilitada.' : 'Solicitud rechazada.'), $id]);
    return null;
  }
}
