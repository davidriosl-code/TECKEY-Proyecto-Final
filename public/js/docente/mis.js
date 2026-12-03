/* docente/mis.js — Docente: estado y respuesta de sus solicitudes. */
async function render() {
  const L = await api('docente', 'mine');
  return `
    <div class="card">
      <h2 style="margin-bottom:16px;">Mis solicitudes de recuperación</h2>
      <div class="req-list">
        ${L.map(x => `
          <div class="req-item">
            <div class="req-info">
              <div class="req-line1">
                <span class="req-name">${esc(x.course)}</span>
                <span class="tag ${x.type == 'emergencia' ? 'Emergencia' : 'Recuperación'}">
                  ${x.type == 'emergencia' ? 'Emergencia' : 'Recuperación'}
                </span>
                <span class="req-room">· Aula ${esc(x.aula)}</span>
              </div>
              <div class="req-line2">
                ${x.date} · ${hm(x.start_time)}–${hm(x.end_time)}
              </div>
              <div class="req-line3">
                ${esc(x.reason_type || '')}${x.reason ? ': ' + esc(x.reason) : ''}
              </div>
              ${x.reply ? `<div class="req-reply"><b>Respuesta del administrador:</b> ${esc(x.reply)}</div>` : ''}
            </div>
            <span class="tag ${x.status == 'aprobada' ? 'CONCEDIDO' : (x.status == 'rechazada' ? 'DENEGADO' : 'pendiente')}" style="padding:6px 14px;font-size:13px;">
              ${x.status.toUpperCase()}
            </span>
          </div>
        `).join('') || '<p class="sub" style="padding:24px 0;">Aún no has enviado solicitudes de recuperación.</p>'}
      </div>
    </div>
  `;
}

start(render);
