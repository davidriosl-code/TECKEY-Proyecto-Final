/* docente/recuperar.js — Docente: elegir clase, fecha, aula y horas, y enviar la solicitud. */
window.RQ = window.RQ || {cls: '', n: 1, date: '', room: '', p0: 0, rt: '', tx: '', msg: null};
let RG = null;
const RS = ['Feriado o día no laborable', 'Paro o huelga', 'Problemas de salud', 'Emergencia familiar', 'Cruce con otra actividad académica', 'Falla técnica en el aula', 'Capacitación o comisión de servicio', 'Otros'];
const manana = () => { const d = new Date(); d.setDate(d.getDate() + 1); return d.toLocaleDateString('sv-SE'); };
const dowOf = d => (new Date(d + 'T00:00').getDay() + 6) % 7 + 1;

async function render() {
  const q = window.RQ, ms = await api('docente', 'missed'), sel = ms.find(x => x.schedule_id + '|' + x.date == q.cls);
  const rooms = sel && q.date ? await api('docente', `rooms&date=${q.date}&n=${sel.n}`) : [];
  const ok = sel && q.date && q.room && q.p0 && q.rt && (q.rt != 'Otros' || q.tx.trim().length >= 5);
  const floors = p => [...new Set(rooms.filter(r => r.pavilion == p).map(r => r.floor))].sort();
  
  const tile = r => `
    <div class="room-card ${r.free ? 'libre click' : 'ocupado dis'}${q.room == r.name ? ' sel' : ''}" 
         ${r.free ? `data-room="${r.name}"` : ''} 
         style="${r.free ? '' : 'opacity:0.55;cursor:not-allowed;'};min-height:130px;padding:14px;">
      <div class="room-top" style="margin-bottom:4px;">
        <span class="room-code" style="font-size:18px;">${r.name}</span>
        <span class="tag ${r.free ? 'CONCEDIDO' : 'DENEGADO'}" style="font-size:11px;padding:2px 8px;">
          ${r.free ? 'Disponible' : 'Ocupada'}
        </span>
      </div>
      <div class="sub" style="font-size:12px;margin-top:4px;">
        ${r.free ? `${r.free} horario${r.free > 1 ? 's' : ''} libre${r.free > 1 ? 's' : ''}` : 'Sin horarios disponibles'}
      </div>
    </div>
  `;

  return `
    <div class="card">
      <h2 style="margin-bottom:8px;">Solicitar recuperación de clase</h2>
      <p class="sub" style="margin-bottom:24px;">Sigue los pasos para reprogramar tu clase en un aula con horario disponible.</p>

      ${q.msg ? `<p class="${q.msg.t == 'ok' ? 'okm' : 'err'}" style="margin-bottom:20px;padding:12px 16px;border-radius:12px;background:${q.msg.t == 'ok' ? 'var(--ok-bg)' : 'var(--danger-bg)'}">${esc(q.msg.m)}</p>` : ''}

      <!-- Paso 1 -->
      <div class="step-badge">
        <span style="width:28px;height:28px;border-radius:50%;background:var(--blue-soft);color:var(--blue);display:grid;place-items:center;font-size:14px;font-weight:700;">1</span>
        Clase que quieres recuperar
      </div>
      <div style="display:grid;grid-template-columns:repeat(auto-fill, minmax(320px, 1fr));gap:12px;margin-bottom:24px;">
        ${ms.map(x => {
          const k = x.schedule_id + '|' + x.date;
          const isSelected = q.cls == k;
          return `
            <label class="opt-radio-card ${isSelected ? 'on' : ''}">
              <div style="display:flex;align-items:flex-start;">
                <input type="radio" name="cls" ${isSelected ? 'checked' : ''} data-cls="${k}" data-n="${x.n}" style="margin-top:3px;">
                <div style="flex:1;">
                  <div style="font-weight:600;color:var(--navy);font-size:14.5px;margin-bottom:2px;">${esc(x.course)}</div>
                  <div class="sub" style="font-size:12.5px;margin-bottom:4px;">
                    ${x.date} · ${hm(x.start_time)}–${hm(x.end_time)} · Aula <b>${esc(x.aula)}</b> · ${x.n} bloque${x.n > 1 ? 's' : ''}
                  </div>
                  <span class="tag FUERA" style="font-size:11px;padding:1px 8px;">No dictada / pendiente</span>
                </div>
              </div>
            </label>
          `;
        }).join('') || '<p class="sub" style="padding:12px 0;">No tienes clases pendientes de recuperar.</p>'}
      </div>

      <!-- Paso 2 -->
      ${sel ? `
        <div class="step-badge">
          <span style="width:28px;height:28px;border-radius:50%;background:var(--blue-soft);color:var(--blue);display:grid;place-items:center;font-size:14px;font-weight:700;">2</span>
          Fecha de la recuperación (mínimo desde mañana)
        </div>
        <div style="max-width:320px;margin-bottom:24px;">
          <label class="filter-group">
            <span style="font-size:13px;font-weight:600;color:var(--muted);margin-bottom:4px;display:block;">Selecciona la fecha</span>
            <input type="date" id="rdate" min="${manana()}" value="${q.date}" style="height:48px;border-radius:12px;width:100%;">
          </label>
        </div>
      ` : ''}

      <!-- Paso 3 -->
      ${sel && q.date ? `
        <div class="step-badge">
          <span style="width:28px;height:28px;border-radius:50%;background:var(--blue-soft);color:var(--blue);display:grid;place-items:center;font-size:14px;font-weight:700;">3</span>
          Elige el aula y las horas disponibles
        </div>
        <p class="sub" style="margin-bottom:16px;">Haz clic en un aula disponible para ver su horario y marcar en qué periodo recuperar (${sel.n} bloque${sel.n > 1 ? 's' : ''} consecutivo${sel.n > 1 ? 's' : ''}).</p>
        
        <div style="margin-bottom:20px;">${legend}</div>

        ${['B', 'F'].map(p => `
          <h3 style="margin:20px 0 12px;font-size:18px;color:var(--navy);font-family:var(--font-title);">Pabellón ${p}</h3>
          ${floors(p).map(f => `
            <div style="margin-bottom:18px;">
              <div class="sub" style="font-weight:600;margin-bottom:10px;">Piso ${f}</div>
              <div class="rooms" style="grid-template-columns:repeat(5, 1fr);gap:14px;">
                ${rooms.filter(r => r.pavilion == p && r.floor == f).map(tile).join('')}
              </div>
            </div>
          `).join('')}
        `).join('')}

        ${q.room && q.p0 ? `
          <div style="margin:20px 0;padding:16px 20px;border-radius:14px;background:var(--ok-bg);border:1.5px solid #B8E4CE;color:var(--ok-text);font-size:14.5px;display:flex;align-items:center;gap:12px;">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
            <div>Horario seleccionado: <b>Aula ${esc(q.room)}</b> · De <b>${PT[q.p0 - 1]}</b> a <b>${PT[q.p0 - 1 + sel.n]}</b></div>
          </div>
        ` : ''}

        <!-- Paso 4 -->
        <div class="step-badge">
          <span style="width:28px;height:28px;border-radius:50%;background:var(--blue-soft);color:var(--blue);display:grid;place-items:center;font-size:14px;font-weight:700;">4</span>
          Motivo de la recuperación
        </div>
        <div style="max-width:540px;margin-bottom:16px;">
          <label class="filter-group" style="margin-bottom:12px;">
            <span style="font-size:13px;font-weight:600;color:var(--muted);margin-bottom:4px;display:block;">¿Por qué no se dictó la clase?</span>
            <select id="rrt" style="height:48px;border-radius:12px;width:100%;">
              <option value="">Selecciona el motivo…</option>
              ${RS.map(x => `<option${q.rt == x ? ' selected' : ''}>${x}</option>`).join('')}
            </select>
          </label>

          ${q.rt == 'Otros' ? `
            <label class="filter-group">
              <span style="font-size:13px;font-weight:600;color:var(--muted);margin-bottom:4px;display:block;">Detalla el motivo de la recuperación</span>
              <textarea id="rtx" style="min-height:90px;border:1.5px solid var(--input-border);border-radius:12px;padding:12px;font-family:var(--font);width:100%;">${esc(q.tx)}</textarea>
            </label>
          ` : ''}
        </div>

        <div style="margin-top:24px;">
          <button data-send ${ok ? '' : 'disabled style="opacity:.45;cursor:not-allowed;"'} 
                  style="height:48px;padding:0 28px;font-size:14.5px;border-radius:12px;">
            Enviar solicitud de recuperación
          </button>
          ${ok ? '' : `
            <p class="sub" style="margin-top:10px;color:var(--danger);">
              Falta: ${[!q.room || !q.p0 ? 'elegir aula y horario' : '', !q.rt ? 'seleccionar el motivo' : '', q.rt == 'Otros' && q.tx.trim().length < 5 ? 'escribir el detalle' : ''].filter(Boolean).join(', ')}.
            </p>
          `}
        </div>
      ` : ''}
    </div>
  `;
}

// Ventana con el horario del aula para marcar periodo inicial
async function openGrid(name) {
  const q = window.RQ, dw = dowOf(q.date);
  RG = await api('docente', `roomday&aula=${encodeURIComponent(name)}&date=${q.date}`);
  modal(`
    <div class="mh">
      <div style="width:48px;height:48px;border-radius:14px;background:rgba(255,255,255,.15);display:grid;place-items:center;font-size:18px;font-weight:700;flex-shrink:0;">${esc(name)}</div>
      <div style="flex:1;">
        <h2>Aula ${esc(name)}</h2>
        <div class="mi">${DN[dw]} ${q.date} · semana ${RG.week || 'única'}</div>
      </div>
    </div>
    <div class="mb">
      <div class="gridmsg ok" id="gridmsg" style="padding:12px 18px;border-radius:12px;margin-bottom:16px;">
        Marca en las filas de ${DN[dw]} (resaltadas): se seleccionarán ${q.n} bloque${q.n > 1 ? 's' : ''} consecutivo${q.n > 1 ? 's' : ''}.
      </div>
      ${timetable(RG.slots, () => '', 'pick')}
    </div>
  `, true);
  document.querySelectorAll('.tt tr').forEach((tr, i) => { if (i > 0 && Math.ceil(i / 2) != dw) tr.classList.add('dim'); });
}

function hint(txt, kind) { const h = document.querySelector('#gridmsg'); if (h) { h.textContent = txt; h.className = 'gridmsg ' + kind; } }

function pickShadow(t) {
  const q = window.RQ, d = +t.dataset.d, p = +t.dataset.p, n = q.n, dw = dowOf(q.date);
  if (d != dw) { clearShadow(); hint(`Ese día no corresponde a tu fecha. Marca en las filas de ${DN[dw]} ${q.date}.`, 'bad'); return false; }
  const w2 = RG.week || 'ambas';
  const bad = p + n > 20 || RG.slots.some(o => { if (o.dow != d || !(o.week_type == 'ambas' || w2 == 'ambas' || o.week_type == w2)) return false; const sp = span(mins(o.start_time), mins(o.end_time)); return sp && sp[0] <= p + n - 1 && sp[1] >= p; });
  showShadow(d, w2, p, n, bad, bad ? 'No disponible' : `${n} bloque${n > 1 ? 's' : ''}`);
  hint(bad ? 'No disponible: choca con una clase, una solicitud o tu propio horario.' : `Se marcará de ${PT[p]} a ${PT[p + n]}. Haz clic para elegir.`, bad ? 'bad' : 'ok');
  return !bad;
}

document.addEventListener('mouseover', e => { const t = e.target.closest && e.target.closest('td.drop'); if (t && RG && document.querySelector('.tt')) pickShadow(t); });

document.addEventListener('change', e => {
  const q = window.RQ, t = e.target;
  if (t.dataset.cls) { q.cls = t.dataset.cls; q.n = +t.dataset.n; q.room = ''; q.p0 = 0; }
  else if (t.id == 'rdate') { q.date = t.value; q.room = ''; q.p0 = 0; }
  else if (t.id == 'rrt') q.rt = t.value; else if (t.id == 'rtx') q.tx = t.value; else return;
  q.msg = null; refresh();
});

document.addEventListener('input', e => { if (e.target.id == 'rtx') window.RQ.tx = e.target.value; });

document.addEventListener('click', async e => {
  const q = window.RQ, cell = e.target.closest('td.drop');
  if (cell && RG && document.querySelector('.tt')) { if (pickShadow(cell)) { q.room = RG.aula.name; q.p0 = +cell.dataset.p + 1; closeModal(); refresh(); } return; }
  const r = e.target.closest('[data-room]'); if (r) return openGrid(r.dataset.room);
  if (e.target.dataset.send !== undefined) {
    try {
      const res = await api('docente', 'request', {class: q.cls, date: q.date, p0: q.p0, room: q.room, reason_type: q.rt, reason: q.tx});
      window.RQ = res.ok ? {cls: '', n: 1, date: '', room: '', p0: 0, rt: '', tx: '', msg: {t: 'ok', m: 'Solicitud enviada al administrador. Revisa su respuesta en "Mis solicitudes".'}} : {...q, msg: {t: 'err', m: res.error}};
    } catch (err) { window.RQ = {...q, msg: {t: 'err', m: 'No se pudo guardar: ' + err.message}}; }
    window.scrollTo({top: 0, behavior: 'smooth'}); refresh();
  }
});

start(render);
