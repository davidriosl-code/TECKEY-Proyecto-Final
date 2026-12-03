<?php
/** Docentes: lista, ficha, editar, eliminar y registro de huella. */
class ProfesoresController extends Controller {
  function index() { $this->page('Docentes', 'profesores', 'profesores'); }
  function list() { $this->json(Professor::all()); }
  function detail() { $this->json(Professor::detail((int)($_GET['id'] ?? 0))); }
  function add() { $this->json(Professor::save($this->input())); }
  function update() { $i = $this->input(); $this->json(Professor::save($i, (int)$i['id'])); }
  function delete() { Professor::remove((int)$this->input()['id']); $this->json(['ok' => true]); }
  function enroll() { $i = $this->input(); $this->json(Professor::startEnroll((int)$i['id'])); }
  function fp_status() { $this->json(Professor::fpStatus((int)($_GET['id'] ?? 0))); }
  function fp_cancel() { Professor::cancelEnroll((int)$this->input()['id']); $this->json(['ok' => true]); }
  function fp_delete() { Professor::deleteFp((int)$this->input()['id']); $this->json(['ok' => true]); }
  function set_active() { $i=$this->input();Database::q('UPDATE professors SET active=? WHERE id=?',[(int)!empty($i['active']),(int)($i['id']??0)]);$this->json(['ok'=>true]); }
  function activation() { $this->json(Professor::sendActivation((int)($this->input()['id']??0))); }
}
