/* docente/home.js — Docente: horario del día (con puerta) y horario semanal. */
async function render() {
  const [L, S, C] = await Promise.all([api('docente', 'today'), api('docente', 'week'), api('docente','calls')]), m = window.msg;
  
  // Calcular hora actual en segundos del día para validación exacta (10 min antes hasta fin)
  const now = new Date();
  const nowSecs = now.getHours() * 3600 + now.getMinutes() * 60 + now.getSeconds();

  const parseSecs = timeStr => {
    if (!timeStr) return 0;
    const parts = timeStr.split(':').map(Number);
    return (parts[0] || 0) * 3600 + (parts[1] || 0) * 60 + (parts[2] || 0);
  };

  const clase = x => {
    const startSecs = parseSecs(x.start_time);
    const endSecs = parseSecs(x.end_time);
    const tolStartSecs = startSecs - 600; // 10 minutos antes

    let btnHtml = '';
    if (nowSecs > endSecs) {
      btnHtml = `<button class="cls-card-btn disabled" disabled style="opacity:0.45;cursor:not-allowed;">Clase finalizada</button>`;
    } else if (nowSecs < tolStartSecs) {
      btnHtml = `<button class="cls-card-btn disabled" disabled style="opacity:0.45;cursor:not-allowed;" title="Disponible a partir de 10 minutos antes del inicio">Disponible 10 min antes</button>`;
    } else {
      btnHtml = `<button class="cls-card-btn" data-open="${esc(x.aula)}">Abrir aula (si falla el sensor)</button>`;
    }

    return `
      <div class="cls-card ${x.estado.replace(' ', '')}">
        <span class="cls-card-type">${x.tipo == 'recuperacion' ? 'Recuperación de clase' : 'Clase Regular'}</span>
        <h3 class="cls-card-title">${esc(x.course)}</h3>
        <div class="cls-card-time">${hm(x.start_time)} – ${hm(x.end_time)}</div>
        
        <div class="cls-card-tags">
          <span class="tag pendiente">Aula ${esc(x.aula)}</span>
          <span class="tag ${x.estado == 'en curso' ? 'CONCEDIDO' : (x.estado == 'finalizada' ? 'DENEGADO' : 'pendiente')}">${x.estado}</span>
          <span class="tag ${x.puerta && x.puerta.abierta ? 'CONCEDIDO' : 'FUERA'}">
            ${x.puerta && x.puerta.abierta ? 'Puerta abierta' : 'Puerta cerrada'}
          </span>
          ${x.marcada ? '<span class="tag CONCEDIDO">Asistencia marcada</span>' : ''}
        </div>

        ${btnHtml}
      </div>
    `;
  };

  return `
    <div class="card">
      <h2 style="margin:0 0 4px;">Bienvenido, ${esc(NAME)}</h2>
      <p class="sub">Consulta tus clases asignadas y solicita la apertura de un aula si el sensor de huella falla.</p>
    </div>

    ${C.length?`<div class="card" style="margin-top:18px;border-color:var(--warn);"><h2>Alumnos en la puerta</h2>${C.map(c=>`<p><b>${esc(c.aula)}</b> · ${esc(c.created_at)}${c.detail?` · ${esc(c.detail)}`:''}</p>`).join('')}</div>`:''}

    <div class="card" style="margin-top:20px;">
      <h2>Horario del día</h2>
      ${m ? `<p class="${m.t == 'ok' ? 'okm' : 'err'}" style="margin-bottom:16px;">${esc(m.m)}</p>` : ''}
      <div class="cls-grid">
        ${L.map(clase).join('') || '<p class="sub" style="padding:16px 0;">Hoy no tienes clases programadas.</p>'}
      </div>
      <p class="sub" style="margin-top:16px;">El botón solo se habilita entre 10 minutos antes del inicio y la hora de fin. Queda auditado como contingencia.</p>
    </div>

    <div class="card" style="margin-top:20px;">
      <h2>Horario semanal</h2>
      <p class="sub" style="margin-bottom:16px;">Cada curso se distingue por su color asignado en el sistema.</p>
      ${S.length ? timetable(S, x => 'Aula ' + x.aula + '<br>' + esc(x.section)) : '<p class="sub">Aún no tienes clases asignadas.</p>'}
    </div>
  `;
}

document.addEventListener('click', async e => {
  const a = e.target.dataset.open;
  if (a && confirm('¿Abrir el aula ' + a + '? Úsalo solo si el sensor de huella falla.')) {
    try {
      const r = await api('docente', 'open', {aula: a});
      window.msg = r.ok ? {t: 'ok', m: 'Apertura enviada al aula ' + a + '. Quedó registrada como contingencia.'} : {t: 'err', m: r.error}; 
    } catch (err) {
      window.msg = {t: 'err', m: err.message || 'Error al intentar abrir el aula.'};
    }
    refresh();
  }
});

start(render);
