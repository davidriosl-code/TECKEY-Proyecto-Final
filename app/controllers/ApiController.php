<?php
/** API ESP32 LEGACY obsoleta: se conserva para firmware previo. El firmware actual usa /api/esp32/*. */
class ApiController extends Controller { // cada petición lleva X-Nonce y X-Firma; cada respuesta lleva X-Firma
  protected $role = null;
  private $nonce;

  function nonce() { $this->json(['nonce' => Firma::nuevoNonce()]); }           // GET  /api/nonce  (el ESP32 pide uno antes de cada llamada)

  // Valida la firma. En GET el cuerpo firmado es la query ("aula=F-201"); en POST es el JSON tal cual llegó.
  private function entrar($accion) {
    $cuerpo = $accion == 'comando' ? 'aula=' . ($_GET['aula'] ?? '') : file_get_contents('php://input');
    $this->nonce = Firma::verificar($accion, $cuerpo);
    if (!$this->nonce) { http_response_code(401); $this->json(['error' => 'firma invalida']); }
  }
  // Responde con el JSON firmado, para que el ESP32 sepa que la orden viene de este servidor y no de un impostor.
  private function firmado($d) {
    $c = json_encode($d, JSON_UNESCAPED_UNICODE);
    header('X-Firma: ' . Firma::firmar($this->nonce . '|respuesta|' . $c));
    header('Content-Type: application/json; charset=utf-8');
    echo $c; exit;
  }

  function acceso() { $this->entrar('acceso'); $this->firmado(AccessLog::check($this->input())); }   // POST {"huella":5,"aula":"F-201"}
  function comando() {                                                                               // GET  ?aula=F-201  (cada 2 s)
    $this->entrar('comando');
    $c = DeviceCmd::next($_GET['aula'] ?? '');
    if (!$c) $this->firmado(['accion' => 'ninguna']);
    $this->firmado(['accion' => $c['accion'], 'id' => (int)$c['id'], 'slot' => (int)$c['slot'], 'segundos' => (int)$c['seconds']]);
  }
  function puerta() {                                                                                // POST {"aula":"F-201","estado":"abierta"|"cerrada","segundos":300}
    $this->entrar('puerta'); $i = $this->input();
    if (($i['estado'] ?? '') == 'abierta') Door::open($i['aula'] ?? '', (int)($i['segundos'] ?? 60), 'Sensor'); else Door::close($i['aula'] ?? '');
    $this->firmado(['ok' => true]);
  }
  function progreso() {                                                                              // POST {"id":3,"estado":"completado","mensaje":"..."}
    $this->entrar('progreso'); $i = $this->input();
    DeviceCmd::progress((int)($i['id'] ?? 0), $i['estado'] ?? 'progreso', $i['mensaje'] ?? '');
    $this->firmado(['ok' => true]);
  }
}
