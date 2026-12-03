/* admin/dashboard.js — Panel: bloques, gráfico por pabellón y tabla de accesos recientes. */
let pab = 'A';
const PABS = ['A', 'B', 'C', 'E', 'F', 'G', 'M', 'R'];

const SVG_ICONS = {
  blue: '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>',
  green: '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>',
  red: '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="4.93" y1="4.93" x2="19.07" y2="19.07"/></svg>',
  amber: '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>'
};

async function render() {
  const d = await api('dashboard', 'data'), s = d.stats, c = d.pabellones[pab] || {};
  
  const ocu = c.ocupado || 0;
  const prog = c.programado || 0;
  const lib = c.libre || 0;
  const total = ocu + prog + lib;
  
  const wOcu = total ? ((ocu / total) * 100).toFixed(1) : 0;
  const wProg = total ? ((prog / total) * 100).toFixed(1) : 0;
  const wLib = total ? ((lib / total) * 100).toFixed(1) : 0;

  const kpis = [
    { label: 'Solicitudes pendientes', val: s.pendientes, desc: 'Docentes esperando aprobación', color: 'blue' },
    { label: 'Aulas en actividad', val: s.activas, desc: 'Clases dictándose ahora', color: 'green' },
    { label: 'Ingresos denegados', val: s.denegados, desc: 'Últimas 24 horas', color: 'red' },
    { label: 'Ingresos fuera de horario', val: s.fuera, desc: 'Últimas 24 horas', color: 'amber' }
  ];

  return `
    <!-- 1. Tarjetas KPI -->
    <div class="stats">
      ${kpis.map(x => `
        <div class="kpi-card ${x.color}">
          <div class="kpi-header">
            <span class="kpi-label">${x.label}</span>
            <div class="kpi-ic">${SVG_ICONS[x.color]}</div>
          </div>
          <div class="kpi-value">${x.val}</div>
          <div class="kpi-desc">${x.desc}</div>
        </div>
      `).join('')}
    </div>

    <!-- 2. Ocupación en tiempo real por pabellón -->
    <div class="card">
      <div class="tools">
        <h2>Ocupación en tiempo real por pabellón</h2>
        <div class="seg" style="overflow-x:auto;max-width:100%;white-space:nowrap;">
          ${PABS.map(k => `
            <button class="${k == pab ? 'on' : ''}" data-p="${k}">Pab. ${k}</button>
          `).join('')}
        </div>
      </div>

      <div class="pab-occupancy">
        <div class="pab-occupancy-header">
          <span class="pab-occupancy-title">Pabellón ${pab}</span>
          <span class="pab-occupancy-count">${total} aulas en total</span>
        </div>

        <div class="segmented-bar">
          <div class="segmented-bar-fill red" style="width: ${wOcu}%;" title="${ocu} ocupadas"></div>
          <div class="segmented-bar-fill amber" style="width: ${wProg}%;" title="${prog} programadas"></div>
          <div class="segmented-bar-fill green" style="width: ${wLib}%;" title="${lib} disponibles"></div>
        </div>

        <div class="pab-occupancy-legend">
          <span><i style="background: var(--danger);"></i> <b>${ocu}</b> ocupada${ocu === 1 ? '' : 's'}</span>
          <span><i style="background: var(--warn);"></i> <b>${prog}</b> programada${prog === 1 ? '' : 's'}</span>
          <span><i style="background: var(--ok);"></i> <b>${lib}</b> libre${lib === 1 ? '' : 's'}</span>
        </div>
      </div>
    </div>

    <!-- 3. Accesos recientes -->
    <div class="card table-card">
      <h2>Accesos recientes</h2>
      <div class="table-responsive">
        <table>
          <thead>
            <tr>
              <th>Hora</th>
              <th>Aula</th>
              <th>Docente</th>
              <th>Medio</th>
              <th>Resultado</th>
            </tr>
          </thead>
          <tbody>
            ${d.recientes.map(r => `
              <tr>
                <td>${ago(r.created_at)}</td>
                <td><b>${esc(r.classroom)}</b></td>
                <td>${esc(r.professor_name || 'Desconocido')}</td>
                <td>${esc(r.medium)}</td>
                <td>${tag(r.result)}</td>
              </tr>
            `).join('') || '<tr><td colspan="5" class="sub" style="text-align:center;padding:24px;">Sin registros todavía</td></tr>'}
          </tbody>
        </table>
      </div>
    </div>
  `;
}

document.addEventListener('click', e => { 
  const p = e.target.dataset.p; 
  if (p) { 
    pab = p; 
    refresh(); 
  } 
});

start(render);
