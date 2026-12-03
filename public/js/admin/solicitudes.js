/* admin/solicitudes.js — Solicitudes: habilitar aula o rechazar con mensaje. */
window.tab = window.tab || 'p'; window.rej = null;

async function render() {
  const all = await api('solicitudes'), m = window.msg, t = window.tab;
  const pendientesCount = all.filter(x => x.status == 'pendiente').length;
  const L = all.filter(x => t == 'p' ? x.status == 'pendiente' : x.status != 'pendiente');

  return `
    <div class="card">
      <div class="tools" style="margin-bottom:16px;">
        <div class="seg">
          <button class="${t == 'p' ? 'on' : ''}" data-tab="p">Pendientes (${pendientesCount})</button>
          <button class="${t == 'r' ? 'on' : ''}" data-tab="r">Resueltas</button>
        </div>
      </div>

      ${m ? `<p class="${m.t == 'ok' ? 'okm' : 'err'}" style="margin-bottom:16px;">${esc(m.m)}</p>` : ''}

      <div class="req-list">
        ${L.map(x => `
          <div class="req-item">
            <div class="req-info">
              <div class="req-line1">
                <span class="req-name">${esc(x.prof)}</span>
                <span class="tag ${x.type == 'emergencia' ? 'Emergencia' : 'Recuperación'}">
                  ${x.type == 'emergencia' ? 'Emergencia' : 'Recuperación'}
                </span>
                <span class="req-room">· Aula ${esc(x.aula)}</span>
              </div>
              <div class="req-line2">
                ${esc(x.course || '')} · ${x.date} · ${hm(x.start_time)}–${hm(x.end_time)}
              </div>
              <div class="req-line3">
                ${esc(x.reason_type || '')}${x.reason ? ': ' + esc(x.reason) : ''}
              </div>
              ${x.reply ? `<div class="req-reply"><b>Respuesta:</b> ${esc(x.reply)}</div>` : ''}
            </div>

            ${x.status == 'pendiente' ? `
              <div class="req-acts">
                <button class="req-btn-ok" data-ok="${x.id}">Habilitar aula</button>
                <button class="req-btn-rej" data-rej="${x.id}">Rechazar</button>
              </div>
            ` : `
              <span class="tag ${x.status == 'aprobada' ? 'CONCEDIDO' : 'DENEGADO'}" style="padding:6px 14px;font-size:13px;">
                ${x.status.toUpperCase()}
              </span>
            `}
          </div>

          ${window.rej == x.id ? `
            <form class="rejf" data-id="${x.id}">
              <textarea name="message" placeholder="Mensaje para el docente (ej. el aula no estará disponible en ese horario, elige otra)" required></textarea>
              <div style="display:flex;gap:10px;">
                <button class="req-btn-ok" style="height:40px;">Enviar respuesta</button>
                <button type="button" class="g" data-cancel style="height:40px;border-radius:12px;">Cancelar</button>
              </div>
            </form>
          ` : ''}
        `).join('') || '<p class="sub" style="padding:20px 0;">No hay solicitudes.</p>'}
      </div>
    </div>
  `;
}

document.addEventListener('click', async e => {
  const d = e.target.dataset;
  if (d.tab) { window.tab = d.tab; window.msg = null; return refresh(); }
  if (d.rej) { window.rej = +d.rej; return refresh(); }
  if (d.cancel !== undefined) { window.rej = null; return refresh(); }
  if (d.ok) { 
    const r = await api('solicitudes', 'resolve', {id: d.ok, approve: 1, message: ''}); 
    window.msg = r.ok ? {t: 'ok', m: 'Aula habilitada: el docente podrá abrirla con su tarjeta o huella en ese horario.'} : {t: 'err', m: r.error}; 
    refresh(); 
  }
});

document.addEventListener('submit', async e => { 
  e.preventDefault(); 
  const r = await api('solicitudes', 'resolve', {id: e.target.dataset.id, approve: 0, message: e.target.message.value}); 
  window.rej = null; 
  window.msg = r.ok ? {t: 'ok', m: 'Respuesta enviada al docente.'} : {t: 'err', m: r.error}; 
  refresh(); 
});

start(render);
