/* admin/logs.js — Registro de accesos con filtros. */
window.F = window.F || {type: '', event: '', aula: '', fecha: ''};
const EVENTO = {IDENTIFY: 'Acceso con huella', OFFLINE_IDENTIFY: 'Acceso sin internet', EXIT_BUTTON: 'Botón de salida', STUDENT_CALL: 'Aviso de alumnos', TAMPER_OPEN: 'Caja abierta (alerta)', TAMPER_CLOSED: 'Caja cerrada', BOOT: 'Lector encendido', SENSOR_ERROR: 'Falla del sensor'};
const MOTIVO = {ACCESS_GRANTED: 'Acceso autorizado', UNKNOWN_FINGERPRINT: 'Huella no registrada', TEACHER_INACTIVE: 'Docente inactivo', OUTSIDE_SCHEDULE: 'Fuera de su horario', WRONG_CLASSROOM: 'Su clase es en otra aula', NO_CLASSROOM: 'Lector sin aula asignada', BOOT: 'Encendido', EXIT_BUTTON: 'Salida desde adentro', STUDENT_CALL: 'Alumnos llaman al docente', TAMPER_OPEN: 'Abrieron la caja del pasillo', TAMPER_CLOSED: 'Caja cerrada', SENSOR_ERROR: 'El sensor no responde'};
window.logsPage = window.logsPage || 1;
const LOGS_PER_PAGE = 8;

async function render() {
  const F = window.F;
  const l = await api('logs', `list&type=${encodeURIComponent(F.type)}&event=${encodeURIComponent(F.event)}&aula=${encodeURIComponent(F.aula)}&date=${F.fecha}`);

  const totalPages = Math.max(1, Math.ceil(l.length / LOGS_PER_PAGE));
  if (window.logsPage > totalPages) window.logsPage = totalPages;
  const start = (window.logsPage - 1) * LOGS_PER_PAGE;
  const paged = l.slice(start, start + LOGS_PER_PAGE);

  return `
    <!-- 1. Tarjeta de Filtros -->
    <div class="card">
      <h2>Filtros</h2>
      <div class="filters-grid">
        <div class="filter-group">
          <label>Evento</label>
          <select name="event" data-f><option value="">Todos</option>${Object.entries(EVENTO).map(([t,n])=>`<option value="${t}"${F.event===t?' selected':''}>${n}</option>`).join('')}</select>
        </div>
        <div class="filter-group">
          <label>Tipo</label>
          <select name="type" data-f>
            <option value="">Todos</option>
            ${['CONCEDIDO', 'DENEGADO', 'FUERA DE HORARIO', 'CONTINGENCIA'].map(t => `
              <option${F.type == t ? ' selected' : ''}>${t}</option>
            `).join('')}
          </select>
        </div>

        <div class="filter-group">
          <label>Aula</label>
          <input name="aula" value="${esc(F.aula)}" placeholder="Ej: F101" data-f>
        </div>

        <div class="filter-group">
          <label>Fecha</label>
          <input type="date" name="fecha" value="${F.fecha}" data-f>
        </div>

        <button class="btn-filter-clear" data-clear>Limpiar</button>
      </div>
    </div>

    <!-- 2. Tabla de Registros -->
    <div class="card table-card" style="margin-top:20px;">
      <div class="table-responsive">
        <table>
          <thead>
            <tr>
              <th>Fecha y hora</th>
              <th>Aula</th>
              <th>Docente</th>
              <th>Huella ID</th>
              <th>Resultado</th>
              <th>Evento</th>
              <th>Detalle</th>
            </tr>
          </thead>
          <tbody>
            ${paged.map(x => `
              <tr>
                <td>${x.created_at}</td>
                <td><b>${esc(x.classroom)}</b></td>
                <td>${esc(x.professor_name || 'Desconocido')}</td>
                <td>${x.fingerprint_id ? '#' + x.fingerprint_id : '—'}</td>
                <td>${x.result ? tag(x.result) : '—'}</td>
                <td>${esc(EVENTO[x.event_type] || 'Acceso con huella')}</td>
                <td class="sub">${esc(MOTIVO[x.reason] || x.reason || '—')}</td>
              </tr>
            `).join('') || '<tr><td colspan="7" class="sub" style="text-align:center;padding:24px;">Sin resultados</td></tr>'}
          </tbody>
        </table>
      </div>

      <div class="pagination">
        <span>Mostrando ${paged.length ? start + 1 : 0}–${Math.min(start + LOGS_PER_PAGE, l.length)} de ${l.length} registros</span>
        <div class="pagination-btns">
          <button class="pagination-btn" id="logs-prev" ${window.logsPage <= 1 ? 'disabled style="opacity:0.5;cursor:not-allowed;"' : ''}>Anterior</button>
          <button class="pagination-btn" id="logs-next" ${window.logsPage >= totalPages ? 'disabled style="opacity:0.5;cursor:not-allowed;"' : ''}>Siguiente</button>
        </div>
      </div>
    </div>
  `;
}

document.addEventListener('change', e => { 
  if (e.target.dataset.f !== undefined) { 
    window.F[e.target.name] = e.target.value; 
    window.logsPage = 1;
    refresh(); 
  } 
});

document.addEventListener('click', e => { 
  if (e.target.id == 'logs-prev') { if (window.logsPage > 1) { window.logsPage--; refresh(); } return; }
  if (e.target.id == 'logs-next') { window.logsPage++; refresh(); return; }
  if (e.target.dataset.clear !== undefined) { 
    window.F = {type: '', event: '', aula: '', fecha: ''};
    window.logsPage = 1;
    refresh(); 
  } 
});

start(render);
