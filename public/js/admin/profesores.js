/* admin/profesores.js — Docentes: ficha, registro de huella, editar y eliminar. */
let P = null; window.AUL = window.AUL || [];
window.profSearch = window.profSearch || '';
window.profPage = window.profPage || 1;
const PER_PAGE = 8;

async function render() {
  const p = await api('profesores');
  const q = window.profSearch.toLowerCase().trim();
  const filtered = q ? p.filter(x => 
    (x.first_name + ' ' + x.last_name).toLowerCase().includes(q) ||
    (x.email || '').toLowerCase().includes(q) ||
    (x.dni || '').includes(q) ||
    (x.career || '').toLowerCase().includes(q)
  ) : p;

  const totalPages = Math.max(1, Math.ceil(filtered.length / PER_PAGE));
  if (window.profPage > totalPages) window.profPage = totalPages;
  const start = (window.profPage - 1) * PER_PAGE;
  const paged = filtered.slice(start, start + PER_PAGE);

  return `
    <!-- Formulario Nuevo Docente -->
    <div class="card">
      <h2>Nuevo docente</h2>
      <form id="fadd">
        <div class="form-grid-prof">
          <input name="first_name" placeholder="Nombres" required>
          <input name="last_name" placeholder="Apellidos" required>
          <input name="dni" placeholder="DNI" required>
          <input name="email" placeholder="Correo" required>
          <input name="career" placeholder="Carrera" required>
          <button type="submit" class="btn-add-prof">Agregar docente</button>
        </div>
      </form>
      <p class="prof-help-text">Al agregarlo se abre su ficha para registrar su huella digital.</p>
    </div>

    <!-- Tabla Plantel Docente -->
    <div class="card table-card">
      <div class="table-toolbar">
        <div>
          <h2>Plantel docente · ${p.length}</h2>
          <span class="sub">Clic en un docente para ver su ficha, registrar su huella, editarlo o eliminarlo</span>
        </div>
        <input type="text" class="table-search" id="prof-search-input" placeholder="Buscar docente, DNI, correo..." value="${esc(window.profSearch)}">
      </div>

      <div class="table-responsive">
        <table>
          <thead>
            <tr>
              <th>Docente</th>
              <th>DNI</th>
              <th>Carrera</th>
              <th>Huella digital</th>
            </tr>
          </thead>
          <tbody>
            ${paged.map(x => `
              <tr class="click" data-open="${x.id}" tabindex="0">
                <td>
                  <div class="who">
                    <span class="av">${esc(ini(x))}</span>
                    <div>
                      <div class="doc-name">${esc(x.first_name + ' ' + x.last_name)}</div>
                      <div class="doc-email">${esc(x.email)}</div>
                    </div>
                  </div>
                </td>
                <td>${esc(x.dni)}</td>
                <td>${esc(x.career)}</td>
                <td>
                  ${x.fingerprint_id ? `
                    <span class="tag no-fp">Legacy #${x.fingerprint_id}</span>
                  ` : `
                    <span class="tag no-fp">Sin huella</span>
                  `}
                </td>
              </tr>
            `).join('') || '<tr><td colspan="4" class="sub" style="text-align:center;padding:24px;">No se encontraron docentes</td></tr>'}
          </tbody>
        </table>
      </div>

      <div class="pagination">
        <span>Mostrando ${paged.length ? start + 1 : 0}–${Math.min(start + PER_PAGE, filtered.length)} de ${filtered.length} docentes</span>
        <div class="pagination-btns">
          <button class="pagination-btn" id="prof-prev" ${window.profPage <= 1 ? 'disabled style="opacity:0.5;cursor:not-allowed;"' : ''}>Anterior</button>
          <button class="pagination-btn" id="prof-next" ${window.profPage >= totalPages ? 'disabled style="opacity:0.5;cursor:not-allowed;"' : ''}>Siguiente</button>
        </div>
      </div>
    </div>
  `;
}

async function openProf(id) {
  const d = await api('profesores', 'detail&id=' + id), p = P = d.p, s = d.slots, D = {};
  s.forEach(x => (D[x.dow] = D[x.dow] || []).push(x));
  const hrs = s.reduce((a, x) => a + (mins(x.end_time) - mins(x.start_time)) / 60 * (x.week_type == 'ambas' ? 1 : .5), 0), cs = [...new Set(s.map(x => x.course))], au = new Set(s.map(x => x.aula));

  modal(`
    <div class="mh">
      <div class="av lg" style="width:52px;height:52px;border-radius:14px;background:rgba(255,255,255,.18);font-size:18px;font-weight:700;flex-shrink:0;">${esc(ini(p))}</div>
      <div style="flex:1;min-width:0;">
        <h2>${esc(p.first_name + ' ' + p.last_name)}</h2>
        <div style="font-size:13.5px;opacity:0.9;">${esc(p.career)}</div>
        <div class="mi">${esc(p.email)} · DNI ${esc(p.dni)}</div>
      </div>
      <div class="mt" style="margin-right:48px;">
        <button class="g" data-edit style="background:#FFFFFF;color:var(--navy);border-radius:12px;height:40px;padding:0 18px;font-weight:600;white-space:nowrap;">Editar datos</button>
        <button class="g" data-prof-active="${p.active?0:1}" style="background:#FFFFFF;color:var(--navy);border-radius:12px;height:40px;padding:0 18px;font-weight:600;white-space:nowrap;">${p.active?'Desactivar':'Reactivar'}</button>
      </div>
    </div>
    <div class="mb">
      ${d.account?`<p>${+d.account.is_active===1?'<span class="tag CONCEDIDO">Cuenta activada</span>':'<span class="tag pendiente">Cuenta pendiente de activación</span>'}${+d.account.is_active===0?' <button class="g" data-resend-activation>Reenviar activación</button>':''}</p>`:'<p class="sub">Sin cuenta de acceso vinculada.</p>'}
      <h3 style="margin-top:0">Huellas por dispositivo</h3>
      <div class="card" style="padding:18px;background:var(--input-bg);border-radius:16px;">
        ${p.fingerprint_id?`<p><span class="tag no-fp">Legacy #${p.fingerprint_id} · solo lectura</span> Este ID global no autoriza accesos v2.</p>`:''}
        ${(d.fingerprints||[]).map(f=>`<p><span class="tag registered-fp">Aula ${esc(f.classroom_code||"—")} · posición ${f.fingerprint_id}</span> <small>${esc(f.created_at)}</small></p>`).join('')||'<p class="sub">Sin huellas asociadas a sensores. Registra desde Dispositivos ESP32.</p>'}
      </div>

      <h3>Resumen</h3>
      <div class="tiles">
        ${[[cs.length, 'Cursos'], [Object.keys(D).length, 'Días con clases'], [Math.round(hrs * 10) / 10, 'Horas por semana'], [au.size, 'Aulas']].map(t => `
          <div class="tile"><b>${t[0]}</b>${t[1]}</div>
        `).join('')}
      </div>

      <h3>Carrera y cursos que dicta</h3>
      <div class="chips">
        <span class="chip" style="--h:210"><b>${esc(p.career)}</b></span>
        ${cs.map(c => { const x = s.find(y => y.course == c); return `<span class="chip" style="--h:${hue(c)}"><b>${esc(c)}</b> ${esc(x.section)}</span>`; }).join('') || '<span class="sub">Aún no tiene clases asignadas.</span>'}
      </div>

      ${s.length ? `
        <h3>Días y clases</h3>
        <div class="days">
          ${Object.keys(D).map(k => `
            <div class="dayc">
              <h4>${DN[k]}</h4>
              ${D[k].map(x => `
                <div class="it" style="--h:${hue(x.course)}">
                  <b>${hm(x.start_time)}–${hm(x.end_time)}</b> ${esc(x.course)}
                  <small>Aula ${x.aula} · ${esc(x.section)}${x.week_type != 'ambas' ? ' · sem. ' + x.week_type : ''}</small>
                </div>
              `).join('')}
            </div>
          `).join('')}
        </div>

        <h3>Horario semanal</h3>
        ${timetable(s, x => 'Aula ' + x.aula + '<br>' + esc(x.section))}
      ` : ''}

      <div class="card" style="margin-top:28px;background:#FDF2F4;border-color:#F5C6CB;border-radius:16px;">
        <b style="color:var(--danger);font-size:15px;">Eliminar docente</b>
        <p class="sub" style="margin:4px 0 14px;">Se borra del sistema junto con sus clases y solicitudes, y su huella se borra del sensor. No se puede deshacer.</p>
        <button class="r" id="dask" data-delask style="border-radius:12px;height:42px;">Eliminar docente…</button>
        <span id="delc" hidden>
          ¿Seguro que quieres eliminar a ${esc(p.first_name)}? 
          <button class="r" data-del style="border-radius:12px;height:40px;margin-left:8px;">Sí, eliminar</button> 
          <button class="g" data-delno style="border-radius:12px;height:40px;">Cancelar</button>
        </span>
      </div>
    </div>
  `, true);

}

function editProf() {
  const p = P;
  modal(`
    <div class="mh">
      <div class="av lg">${esc(ini(p))}</div>
      <div>
        <h2>Editar datos</h2>
        <div style="font-size:14px;opacity:0.9;">${esc(p.first_name + ' ' + p.last_name)}</div>
      </div>
    </div>
    <div class="mb">
      <form id="fedit">
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:14px;margin-bottom:18px;">
          ${[['first_name', 'Nombres'], ['last_name', 'Apellidos'], ['dni', 'DNI'], ['email', 'Correo'], ['career', 'Carrera']].map(k => `
            <label class="filter-group">${k[1]}<input name="${k[0]}" value="${esc(p[k[0]])}" required></label>
          `).join('')}
        </div>
        <div style="display:flex;gap:10px;">
          <button style="height:44px;padding:0 24px;border-radius:12px;">Guardar cambios</button>
          <button type="button" class="g" data-back2 style="height:44px;border-radius:12px;">Cancelar</button>
        </div>
      </form>
    </div>
  `);
}

document.addEventListener('input', e => {
  if (e.target.id == 'prof-search-input') {
    window.profSearch = e.target.value;
    window.profPage = 1;
    refresh();
  }
});

document.addEventListener('submit', async e => {
  e.preventDefault(); const f = Object.fromEntries(new FormData(e.target));
  if (e.target.id == 'fedit') { await api('profesores', 'update', {...f, id: P.id}); closeModal(); return refresh(); }
  if (e.target.id == 'fadd') {
    const r = await api('profesores', 'add', f); 
    if(r.activation_sent===false) alert(r.activation_error||'Docente creado; falta configurar el correo de activación.');
    refresh(); 
    e.target.reset(); 
    openProf(r.id);
  }
});

const go = async e => {
  const d = e.target.dataset;
  if (e.target.id == 'prof-prev') { if (window.profPage > 1) { window.profPage--; refresh(); } return; }
  if (e.target.id == 'prof-next') { window.profPage++; refresh(); return; }
  if (d.edit !== undefined) return editProf();
  if (d.resendActivation !== undefined) { const r=await api('profesores','activation',{id:P.id});if(!r.ok)alert(r.error);else alert('Correo de activación enviado.');return openProf(P.id); }
  if (d.profActive !== undefined) { await api('profesores','set_active',{id:P.id,active:+d.profActive}); return openProf(P.id); }
  if (d.back2 !== undefined) return openProf(P.id);
  if (d.delask !== undefined) { e.target.hidden = true; $('#delc').hidden = false; return; }
  if (d.delno !== undefined) { $('#delc').hidden = true; $('#dask').hidden = false; return; }
  if (d.del !== undefined) { await api('profesores', 'delete', {id: P.id}); closeModal(); return refresh(); }
  const r = e.target.closest('[data-open]'); if (r) openProf(r.dataset.open);
};

document.addEventListener('click', go); 
document.addEventListener('keydown', e => { if (e.key == 'Enter' && e.target.tagName != 'BUTTON' && e.target.tagName != 'INPUT') go(e); });

start(render);
