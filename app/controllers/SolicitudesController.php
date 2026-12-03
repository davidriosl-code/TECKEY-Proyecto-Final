<?php
/** Solicitudes de recuperación: lista, notificaciones y responder. */
class SolicitudesController extends Controller {
  function index() { $this->page('Solicitudes de acceso', 'solicitudes', 'solicitudes'); }
  function list() { $this->json(RoomRequest::all()); }
  function notifs() { $this->json(['total' => RoomRequest::count(), 'solicitudes' => array_slice(RoomRequest::pending(), 0, 5), 'alertas' => AccessLog::alerts(5)]); }
  function resolve() { $i = $this->input(); $e = RoomRequest::resolve((int)$i['id'], !empty($i['approve']), trim($i['message'] ?? '')); $this->json(['ok' => !$e, 'error' => $e]); }
}
