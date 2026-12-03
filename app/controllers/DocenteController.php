<?php
/** Portal del docente: su horario, recuperaciones y apertura por contingencia. */
class DocenteController extends Controller {
  protected $role = 'docente';
  private function pid() { return (int)($_SESSION['professor_id'] ?? 0); }
  private function show($titulo, $js, $nav) { $this->view('modulo/index', ['titulo' => $titulo, 'js' => $js, 'nav' => $nav, 'prof' => Professor::find($this->pid())], 'docente'); }
  // --- Páginas ---
  function index() { $this->show('Mi horario', 'home', 'inicio'); }
  function recuperar() { $this->show('Solicitar recuperación de clase', 'recuperar', 'recuperar'); }
  function solicitudes() { $this->show('Mis solicitudes', 'mis', 'mis'); }
  // --- JSON para el JavaScript ---
  function today() { $this->json(Teacher::today($this->pid())); }
  function calls() { $this->json(Teacher::studentCalls($this->pid())); }
  function week() { $this->json(Professor::detail($this->pid())['slots']); }
  function missed() { $this->json(Teacher::missed($this->pid())); }
  function rooms() { $this->json(Teacher::rooms($_GET['date'] ?? '', (int)($_GET['n'] ?? 1), $this->pid())); }
  function roomday() { $this->json(Teacher::roomDay($_GET['aula'] ?? '', $_GET['date'] ?? '', $this->pid())); }
  function request() { $this->json(Teacher::createRequest($this->pid(), $this->input())); }
  function mine() { $this->json(Teacher::mine($this->pid())); }
  function open() {
    $res = Teacher::openDoor($this->pid(), trim($this->input()['aula'] ?? ''));
    if (!empty($res['status']) && $res['status'] === 403) {
      http_response_code(403);
    }
    $this->json($res);
  }
}
