/* admin/aulas.js — Pabellones, aulas por piso y editor de horarios con arrastrar y soltar. */
const PV = {
  A: 'Pabellón A',
  B: 'Pabellón B',
  C: 'Pabellón C',
  E: 'Pabellón E',
  F: 'Pabellón F',
  G: 'Pabellón G',
  M: 'Pabellón M',
  R: 'Pabellón R'
};
const ST = {ocupado: 'Ocupada ahora', programado: 'Clase más tarde', libre: 'Libre hoy'};
let R = null, E = null, ERR = '', DID = null;
const GRUPOS = ['A', 'B', 'C', 'D', 'E', 'F'];
const CICLO = {1: '1.er', 2: '2.º', 3: '3.er', 4: '4.º', 5: '5.º', 6: '6.º'};
const grupoTxt = x => x.career_code ? `${x.career_code} · ${CICLO[x.cycle] || x.cycle} ciclo · Grupo ${x.section || '—'}` : (x.section || '');
const hmm = m => String(Math.floor(m / 60)).padStart(2, '0') + ':' + String(m % 60).padStart(2, '0');
const nOf = s => { const sp = span(mins(s.start_time), mins(s.end_time)); return sp ? sp[1] - sp[0] + 1 : 1; };

const IC_LOCK = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>';
const IC_CLOCK = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>';
const IC_CHECK = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>';

const sortRooms = list => [...list].sort((a, b) => a.name.localeCompare(b.name, undefined, { numeric: true, sensitivity: 'base' }));

async function render() {
  const a = await api('aulas'), p = location.hash.slice(1);
  
  // Vista 1: Selección de Pabellones
  if (!PV[p]) {
    return `
      <div style="display:flex;align-items:center;gap:12px;flex-wrap:wrap;margin-top:-6px;margin-bottom:16px;">
        <p class="sub" style="margin:0;flex:1;">Infraestructura del campus: 8 pabellones y 114 aulas en tiempo real.</p>
        <button data-import-all style="height:42px;border-radius:12px;padding:0 18px;">Cargar datos de horarios</button>
      </div>
      <div class="pav">
        ${Object.keys(PV).map(k => {
          const r = a.filter(x => x.pavilion == k);
          const ocu = r.filter(x => x.status == 'ocupado').length;
          const prog = r.filter(x => x.status == 'programado').length;
          const lib = r.filter(x => x.status == 'libre').length;
          const wOcu = (ocu / (r.length || 1) * 100) + '%';
          const wProg = (prog / (r.length || 1) * 100) + '%';
          const wLib = (lib / (r.length || 1) * 100) + '%';

          return `
            <div class="pv-card click" data-pv="${k}" tabindex="0">
              <div class="pv-badge">${k}</div>
              <div class="pv-info">
                <div class="pv-title">${PV[k]}</div>
                <div class="pv-sub">${r.length} aulas · clic para entrar</div>
                <div class="segmented-bar" style="margin-bottom:8px;">
                  <div class="segmented-bar-fill red" style="width:${wOcu};"></div>
                  <div class="segmented-bar-fill amber" style="width:${wProg};"></div>
                  <div class="segmented-bar-fill green" style="width:${wLib};"></div>
                </div>
                <div class="pab-occupancy-legend" style="gap:14px;font-size:12px;">
                  <span><i style="background:var(--danger)"></i> ${ocu} ocupadas</span>
                  <span><i style="background:var(--warn)"></i> ${prog} programadas</span>
                  <span><i style="background:var(--ok)"></i> ${lib} libres</span>
                </div>
              </div>
            </div>
          `;
        }).join('')}
      </div>
    `;
  }

  // Vista 2: Aulas del Pabellón Seleccionado
  const r = a.filter(x => x.pavilion == p);
  const fl = [...new Set(r.map(x => Number(x.floor)))].sort((x, y) => x - y);
  const ocuTot = r.filter(x => x.status == 'ocupado').length;
  const progTot = r.filter(x => x.status == 'programado').length;
  const libTot = r.filter(x => x.status == 'libre').length;

  return `
    <div class="tools">
      <button class="g" data-back style="height:42px;border-radius:12px;font-size:13.5px;">← Todos los pabellones</button>
      <h2 style="font-size:22px;">${PV[p]} · ${r.length} aulas</h2>
    </div>

    <!-- 3 Tarjetas de Resumen -->
    <div class="pav-summary-grid">
      <div class="pav-kpi red">
        <div class="pav-kpi-ic">
          <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="4.93" y1="4.93" x2="19.07" y2="19.07"/></svg>
        </div>
        <div>
          <div class="pav-kpi-val">${ocuTot}</div>
          <div class="pav-kpi-lbl">Ocupadas ahora</div>
        </div>
      </div>
      <div class="pav-kpi amber">
        <div class="pav-kpi-ic">
          <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
        </div>
        <div>
          <div class="pav-kpi-val">${progTot}</div>
          <div class="pav-kpi-lbl">Programadas</div>
        </div>
      </div>
      <div class="pav-kpi green">
        <div class="pav-kpi-ic">
          <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
        </div>
        <div>
          <div class="pav-kpi-val">${libTot}</div>
          <div class="pav-kpi-lbl">Libres</div>
        </div>
      </div>
    </div>

    ${legend}

    <!-- Pisos y Aulas -->
    ${fl.map(f => {
      const aulasPiso = sortRooms(r.filter(x => Number(x.floor) === f));
      const ocuPiso = aulasPiso.filter(x => x.status == 'ocupado').length;

      return `
        <div class="floor-section">
          <div class="floor-header">
            <h3 class="floor-title">Piso ${f}</h3>
            <span class="floor-badge">${ocuPiso} de ${aulasPiso.length} ocupadas</span>
          </div>

          <div class="rooms">
            ${aulasPiso.map(x => {
              const isBusy = x.status == 'ocupado' || x.status == 'programado';
              const docName = x.slot ? x.slot.prof : '';
              const docIni = docName ? docName.split(' ').map(w => w[0]).slice(0, 2).join('').toUpperCase() : '??';

              return `
                <div class="room-card ${x.status} click" data-room="${x.name}" tabindex="0">
                  <div class="room-top">
                    <span class="room-code">${x.name}</span>
                    <span class="tag ${x.status == 'libre' ? 'CONCEDIDO' : (x.status == 'ocupado' ? 'DENEGADO' : 'FUERA')}">${x.status == 'libre' ? 'Libre' : (x.status == 'ocupado' ? 'Ocupada' : 'Programada')}</span>
                  </div>

                  <div class="room-door">
                    ${IC_LOCK}
                    <span>${x.door && x.door.abierta ? 'Puerta abierta hasta ' + x.door.hasta : 'Puerta cerrada'}</span>
                  </div>

                  <div class="room-body">
                    ${isBusy && x.slot ? `
                      <div class="room-busy-course">${esc(x.slot.course)}</div>
                      <div class="room-busy-meta">
                        <span class="tag pendiente" style="font-size:11px;padding:1px 8px;">${esc(x.slot.section || 'Teoría')}</span>
                      </div>
                      <div class="room-busy-doc">
                        <span class="room-doc-av">${esc(docIni)}</span>
                        <span>${esc(docName)}</span>
                      </div>
                      <div class="room-busy-time">
                        ${IC_CLOCK}
                        <span>${hm(x.slot.st)} – ${hm(x.slot.en)}</span>
                      </div>
                    ` : `
                      <div class="room-free-state">
                        ${IC_CHECK}
                        <span>Sin clases programadas hoy</span>
                      </div>
                    `}
                  </div>

                  <button class="room-btn">Ver y editar horario</button>
                </div>
              `;
            }).join('')}
          </div>
        </div>
      `;
    }).join('')}
  `;
}

async function loadRoom(n) { R = {n, ...await api('aulas', 'schedule&n=' + encodeURIComponent(n))}; }
async function openRoom(n) {
  await loadRoom(n); E = null; ERR = '';
  modal(`
    <div class="mh">
      <div style="width:48px;height:48px;border-radius:14px;background:rgba(255,255,255,.15);display:grid;place-items:center;font-size:18px;font-weight:700;flex-shrink:0;">${esc(n)}</div>
      <div style="flex:1;min-width:0;">
        <h2>Aula ${esc(n)}</h2>
        <div id="rmsub" class="mi"></div>
      </div>
      <div class="mt" style="margin-right:48px;">
        <button class="g" data-import-room="${esc(n)}" style="background:rgba(255,255,255,.15);color:#fff;font-weight:600;border-radius:12px;height:40px;padding:0 16px;white-space:nowrap;margin-right:8px;">Cargar archivo</button>
        <button class="g" data-add style="background:#FFFFFF;color:var(--navy);font-weight:600;border-radius:12px;height:40px;padding:0 18px;white-space:nowrap;">+ Agregar clase</button>
      </div>
    </div>
    <div class="mb" id="rm"></div>
  `, true);
  paint();
}

const opts = (arr, sel) => arr.map(a => `<option value="${a[0]}"${a[0] == sel ? ' selected' : ''}>${a[1]}</option>`).join('');
const prevTxt = (p0, n) => p0 + n > 20 ? 'No cabe: se sale del último periodo' : `${PT[p0]} a ${PT[p0 + n]}`;

function paint() {
  const s = R.slots; if (!$('#rm')) return;
  $('#rmsub').textContent = `${PV[R.aula.pavilion]} · Piso ${R.aula.floor} · ${s.length} clases por semana · ${R.door && R.door.abierta ? 'Puerta abierta hasta ' + R.door.hasta : 'Puerta cerrada'}`;
  let h = ERR ? `<p class="err" style="margin-bottom:16px;">${esc(ERR)}</p>` : '';
  
  if (E) {
    const sp = (E.start_time && span(mins(E.start_time), mins(E.end_time))) || [2, 3], p0 = sp[0], n = sp[1] - sp[0] + 1;
    h += `
      <div class="card" style="margin-bottom:20px;padding:20px;border-radius:16px;background:var(--input-bg);">
        <form id="fslot">
          <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:12px;margin-bottom:14px;">
            <label class="filter-group">Curso<input name="course" value="${esc(E.course || '')}" required></label>
            <label class="filter-group">Carrera
              <select name="career_id" required>
                <option value="">Elegir…</option>
                ${opts(R.careers.map(c => [c.id, esc(c.code + ' · ' + c.name)]), E.career_id)}
              </select>
            </label>
            <label class="filter-group">Ciclo<select name="cycle">${opts([1, 2, 3, 4, 5, 6].map(k => [k, CICLO[k] + ' ciclo']), E.cycle || 1)}</select></label>
            <label class="filter-group">Grupo<select name="section">${opts(GRUPOS.map(g => [g, 'Grupo ' + g]), GRUPOS.includes(E.section) ? E.section : 'A')}</select></label>
            <label class="filter-group">Docente (tendrá acceso)
              <select name="professor_id" required>
                <option value="">Elegir…</option>
                ${opts(R.profs.map(p => [p.id, esc(p.n)]), E.professor_id)}
              </select>
            </label>
            <label class="filter-group">Día<select name="dow">${opts(DN.slice(1).map((x, i) => [i + 1, x]), E.dow || 1)}</select></label>
            <label class="filter-group">Semana<select name="week_type">${opts([['ambas', 'Todas'], ['impar', 'Impar'], ['par', 'Par']], E.week_type || 'ambas')}</select></label>
            <label class="filter-group">Desde el periodo<select name="p0">${opts(PT.slice(0, 20).map((t, i) => [i, `${i + 1} · ${t}`]), p0)}</select></label>
            <label class="filter-group">Duración<select name="n">${opts([1, 2, 3, 4, 5, 6, 7, 8].map(k => [k, `${k} bloque${k > 1 ? 's' : ''} · ${k * 50} min`]), n)}</select></label>
          </div>
          <details style="margin-bottom:14px;"><summary class="sub" style="cursor:pointer;">Opciones avanzadas</summary>
            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:12px;margin-top:10px;">
              <label class="filter-group">Periodo académico<input name="academic_period" value="${esc(E.academic_period || '2026-II')}" maxlength="20"></label>
              ${E.section && !GRUPOS.includes(E.section) ? `<label class="filter-group">Sección anterior<input value="${esc(E.section)}" disabled></label>` : ''}
            </div>
          </details>
          <p class="sub" id="prev" style="margin-bottom:16px;">Horario: ${prevTxt(p0, n)}. Cada bloque dura 50 minutos.</p>
          <div style="display:flex;gap:10px;">
            <button style="height:44px;padding:0 22px;border-radius:12px;">${E.id ? 'Guardar cambios' : 'Agregar clase'}</button>
            <button type="button" class="g" data-cancel style="height:44px;border-radius:12px;">Cancelar</button>
            ${E.id ? '<button type="button" class="r" data-del style="height:44px;border-radius:12px;margin-left:auto;">Eliminar clase</button>' : ''}
          </div>
        </form>
      </div>
    `;
  } else {
    h += '<p class="sub" style="margin-bottom:16px;">Arrastra una clase para moverla completa (verás una sombra verde si cabe y roja si choca) · clic en una clase para editarla · clic en una celda vacía para agregar.</p>';
  }

  h += timetable(s, x => esc(x.prof) + '<br>' + esc(grupoTxt(x)), true);

  const pr = [...new Map(s.map(x => [x.professor_id, x])).values()];
  h += `
    <h3 style="margin:24px 0 12px;font-size:16px;color:var(--navy);">Quién puede abrir esta aula</h3>
    <div class="chips" style="margin-bottom:8px;">
      ${pr.map(x => `
        <span class="chip" style="--h:${hue(x.prof)}">
          <b>${esc(x.prof)}</b> ${x.fp ? '· huella registrada' : '· sin huella'}
        </span>
      `).join('') || '<span class="sub">Nadie: el aula no tiene clases.</span>'}
    </div>
    <p class="sub">El docente de cada clase es quien puede abrir el aula con su huella en ese horario. Cambia el docente de la clase para cambiar el permiso.</p>
  `;

  $('#rm').innerHTML = h;
}

async function persist(b) { const r = await api('aulas', 'slot_save', b); ERR = r.ok ? '' : r.error; if (r.ok) E = null; await loadRoom(R.n); paint(); }

document.addEventListener('submit', e => {
  if (e.target.id != 'fslot') return; e.preventDefault();
  const f = Object.fromEntries(new FormData(e.target)), p0 = +f.p0, n = +f.n;
  if (p0 + n > 20) { ERR = 'La clase no cabe: se sale del último periodo.'; return paint(); }
  const b = {id: E.id || 0, classroom_id: R.aula.id, professor_id: f.professor_id, course: f.course, section: f.section, career_id: f.career_id, cycle: f.cycle, academic_period: f.academic_period, week_type: f.week_type, dow: f.dow, start_time: hmm(PER[p0][0]), end_time: hmm(PER[p0 + n - 1][1])};
  E = {...E, ...b}; persist(b);
});

document.addEventListener('change', e => { const f = e.target.form; if (f && f.id == 'fslot' && (e.target.name == 'p0' || e.target.name == 'n')) $('#prev').textContent = 'Horario: ' + prevTxt(+f.p0.value, +f.n.value) + '. Cada bloque dura 50 minutos.'; });

const act = async e => {
  const t = e.target.closest('[data-pv],[data-room],[data-back],[data-add],[data-cancel],[data-del],td.blk.ed,td.drop'); if (!t) return; const d = t.dataset;
  if (d.pv) location.hash = d.pv; else if (d.back !== undefined) location.hash = ''; else if (d.room) openRoom(d.room);
  else if (!$('#rm')) return;
  else if (d.add !== undefined) { E = {dow: 1, week_type: 'ambas'}; ERR = ''; paint(); }
  else if (d.cancel !== undefined) { E = null; ERR = ''; paint(); }
  else if (d.del !== undefined) { await api('aulas', 'slot_delete', {id: E.id}); E = null; ERR = ''; await loadRoom(R.n); paint(); }
  else if (t.matches('td.blk.ed')) { E = {...R.slots.find(x => x.id == d.id)}; ERR = ''; paint(); }
  else if (t.matches('td.drop')) { const p = +d.p; E = {dow: +d.d, week_type: 'ambas', start_time: hmm(PER[p][0]), end_time: hmm(PER[Math.min(p + 1, 19)][1])}; ERR = ''; paint(); }
};

document.addEventListener('click', act); document.addEventListener('keydown', e => { if (e.key == 'Enter' && !['BUTTON', 'INPUT', 'SELECT'].includes(e.target.tagName)) act(e); });

function shadow(t) {
  const s = R.slots.find(x => x.id == DID); if (!s) return;
  const n = nOf(s), p = +t.dataset.p, d = +t.dataset.d, nw = s.week_type == 'ambas' ? 'ambas' : t.dataset.w;
  const bad = p + n > 20 || R.slots.some(o => { if (o.id == s.id || o.dow != d) return false; const sp = span(mins(o.start_time), mins(o.end_time)); return sp && (o.week_type == 'ambas' || nw == 'ambas' || o.week_type == nw) && sp[0] <= p + n - 1 && sp[1] >= p; });
  showShadow(d, nw, p, n, bad, bad ? 'No se puede aquí' : `${n} bloque${n > 1 ? 's' : ''}`);
}

document.addEventListener('dragstart', e => { const t = e.target.closest && e.target.closest('td.blk.ed'); if (t) { DID = +t.dataset.id; e.dataTransfer.setData('text/plain', DID); e.dataTransfer.effectAllowed = 'move'; } });
document.addEventListener('dragover', e => { const t = e.target.closest && e.target.closest('td.drop'); if (t && DID) { e.preventDefault(); shadow(t); } });
document.addEventListener('dragend', () => { DID = null; clearShadow(); });
document.addEventListener('drop', e => {
  const t = e.target.closest && e.target.closest('td.drop'); clearShadow(); if (!t || !DID) return; e.preventDefault();
  const s = R.slots.find(x => x.id == DID); DID = null; if (!s) return; const n = nOf(s), p = +t.dataset.p;
  if (p + n > 20) { ERR = 'La clase no cabe ahí: se sale del último periodo.'; return paint(); }
  persist({id: s.id, classroom_id: R.aula.id, professor_id: s.professor_id, course: s.course, section: s.section, week_type: s.week_type == 'ambas' ? 'ambas' : t.dataset.w, dow: t.dataset.d, start_time: hmm(PER[p][0]), end_time: hmm(PER[p + n - 1][1])});
});

addEventListener('hashchange', () => refresh());
start(render);

/* ===================== Carga de horarios desde archivos (CSV / Excel) ===================== */
const IMP_COLS = {
  aula: ['aula', 'salon', 'ambiente'], dia: ['dia', 'day'], inicio: ['inicio', 'hora inicio', 'desde', 'entrada'],
  fin: ['fin', 'hora fin', 'hasta', 'salida'], curso: ['curso', 'asignatura', 'materia', 'unidad didactica'],
  docente: ['docente', 'profesor', 'dni', 'codigo docente'], carrera: ['carrera', 'programa'], ciclo: ['ciclo', 'semestre'],
  grupo: ['grupo', 'seccion'], semana: ['semana', 'tipo semana'], periodo: ['periodo', 'periodo academico']
};
const IMP_HEAD = 'aula,dia,inicio,fin,curso,docente,carrera,ciclo,grupo,semana';
let IMP = null;
const normH = h => String(h).toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '').replace(/[_\-.]+/g, ' ').replace(/\s+/g, ' ').trim();
const colKey = h => { const n = normH(h); for (const k in IMP_COLS) if (IMP_COLS[k].includes(n)) return k; return null; };

function parseCSV(text) { // lector simple (comas o punto y coma, con comillas)
  text = text.replace(/^﻿/, '');
  const sep = (text.split('\n')[0].match(/;/g) || []).length > (text.split('\n')[0].match(/,/g) || []).length ? ';' : ',';
  const rows = []; let row = [], cur = '', q = false;
  for (let i = 0; i < text.length; i++) {
    const c = text[i];
    if (q) { if (c == '"' && text[i + 1] == '"') { cur += '"'; i++; } else if (c == '"') q = false; else cur += c; }
    else if (c == '"') q = true; else if (c == sep) { row.push(cur); cur = ''; }
    else if (c == '\n' || c == '\r') { if (c == '\r' && text[i + 1] == '\n') i++; row.push(cur); rows.push(row); row = []; cur = ''; }
    else cur += c;
  }
  if (cur !== '' || row.length) { row.push(cur); rows.push(row); }
  const head = rows.shift() || [];
  return rows.filter(r => r.some(v => String(v).trim() !== '')).map(r => Object.fromEntries(head.map((h, i) => [h, r[i] ?? ''])));
}
let xlsxLib = null;
const loadXLSX = () => xlsxLib || (xlsxLib = new Promise((ok, bad) => { const s = document.createElement('script'); s.src = BASE + '/js/vendor/xlsx.full.min.js'; s.onload = () => ok(window.XLSX); s.onerror = () => bad(new Error('No se pudo cargar el lector de Excel. Guarda el archivo como CSV y vuelve a intentarlo.')); document.head.appendChild(s); }));

async function readFile(f) { // devuelve [{name, sheet, rows}]
  const toRows = (name, sheet, raw) => ({name, sheet, rows: raw.map(o => { const r = {}; for (const k in o) { const c = colKey(k); if (c) r[c] = String(o[k] ?? '').trim(); } return r; }).filter(r => Object.values(r).some(v => v !== ''))});
  if (/\.csv$|\.txt$/i.test(f.name)) return [toRows(f.name, '', parseCSV(await f.text()))];
  const X = await loadXLSX(), wb = X.read(await f.arrayBuffer(), {type: 'array'});
  return wb.SheetNames.map(sn => toRows(f.name, wb.SheetNames.length > 1 ? sn : '', X.utils.sheet_to_json(wb.Sheets[sn], {defval: '', raw: false})));
}

function downloadTemplate() {
  const ej = [IMP_HEAD, 'A101,Lunes,8:00,9:40,Base de Datos Avanzado,45678123,DDS,3,A,ambas', 'A101,Miércoles,10:30,12:10,Base de Datos Avanzado,DOC-0001,DDS,3,A,ambas'].join('\r\n');
  const a = document.createElement('a'); a.href = URL.createObjectURL(new Blob(['﻿' + ej], {type: 'text/csv;charset=utf-8'})); a.download = 'plantilla_horarios.csv'; a.click();
}

function openImport(room) {
  IMP = {room: room || null, parts: [], replace: false, choose: false, preview: null, result: null, err: '', busy: false, rooms: []};
  modal(`<div class="mh"><div style="flex:1;min-width:0;"><h2>Cargar datos de horarios${room ? ' · Aula ' + esc(room) : ''}</h2><div class="mi">CSV o Excel · puedes elegir varios archivos a la vez</div></div></div><div class="mb" id="imp"></div>`, true);
  api('aulas', 'import_info').then(d => { IMP.rooms = d.rooms || []; paintImp(); });
  paintImp();
}

const destOf = (p, r) => (IMP.choose && p.assign) || IMP.room || r.aula || p.detected || '';
function allRows() {
  const out = [];
  IMP.parts.forEach((p, pi) => p.rows.forEach((r, i) => out.push({...r, aula: destOf(p, r), _fila: i + 2, _archivo: p.label, _p: pi})));
  return out;
}
async function previewImp() {
  IMP.busy = true; paintImp();
  const r = await api('aulas', 'import_rows', {rows: allRows(), replace: IMP.replace ? 1 : 0});
  IMP.busy = false; if (!r.ok) { IMP.err = r.error; IMP.preview = null; } else { IMP.err = ''; IMP.preview = r; } paintImp();
}
async function applyImp() {
  const rows = allRows().filter((r, i) => IMP.preview.filas[i] && IMP.preview.filas[i].ok);
  IMP.busy = true; paintImp();
  const r = await api('aulas', 'import_rows', {rows, apply: 1, replace: IMP.replace ? 1 : 0});
  IMP.busy = false; if (!r.ok) IMP.err = r.error; else IMP.result = r; paintImp(); refresh();
}

function paintImp() {
  const box = $('#imp'); if (!box || !IMP) return;
  let h = IMP.err ? `<p class="err" style="margin-bottom:14px;">${esc(IMP.err)}</p>` : '';
  if (IMP.result) {
    const bad = IMP.preview.total - IMP.result.validas;
    h += `<div class="card" style="padding:20px;border-radius:16px;"><h3 style="margin-bottom:8px;color:var(--navy);">Listo: se guardaron ${IMP.result.validas} clases.</h3>
      <p class="sub">${bad ? bad + ' filas tenían errores y no se cargaron.' : 'Todas las filas se cargaron.'}</p>
      <div style="display:flex;gap:10px;margin-top:16px;">${IMP.room ? `<button data-imp-back="${esc(IMP.room)}">Ver el aula ${esc(IMP.room)}</button>` : ''}<button class="g" data-imp-close>Cerrar</button></div></div>`;
    box.innerHTML = h; return;
  }
  h += `<div class="card" style="padding:20px;border-radius:16px;background:var(--input-bg);margin-bottom:16px;">
    <p style="margin-bottom:10px;">El archivo debe tener una fila de títulos con estas columnas (en cualquier orden):</p>
    <p class="sub" style="font-family:monospace;margin-bottom:10px;">${IMP_HEAD}</p>
    <ul style="margin:0 0 14px 18px;font-size:13.5px;line-height:1.7;color:var(--muted,#5b6b82);">
      <li><b>docente</b>: DNI, código (DOC-0001), correo o nombre completo</li>
      <li><b>carrera</b>: código (DDS) o nombre · <b>ciclo</b>: 1 a 6 · <b>grupo</b>: A a F · <b>semana</b>: ambas, impar o par</li>
      <li><b>dia</b>: Lunes a Domingo · <b>inicio / fin</b>: horas de los bloques (8:00, 9:40, 10:30…)</li>
      <li><b>aula</b>: ${IMP.room ? 'opcional: todo se aplica en ' + esc(IMP.room) : 'si falta, se detecta por el nombre del archivo o de la hoja (p. ej. <i>horario_F202.xlsx</i>)'}</li>
    </ul>
    <div style="display:flex;gap:10px;flex-wrap:wrap;align-items:center;">
      <input type="file" id="imp-files" accept=".csv,.txt,.xlsx,.xls" multiple hidden>
      <button type="button" data-imp-pick style="height:42px;border-radius:12px;padding:0 18px;">Elegir archivos</button>
      <button class="g" data-imp-template style="height:42px;border-radius:12px;">Descargar plantilla</button>
      <label style="display:flex;align-items:center;gap:8px;font-size:14px;"><input type="checkbox" id="imp-replace" ${IMP.replace ? 'checked' : ''}> Reemplazar el horario actual de las aulas que vienen en el archivo</label>
    </div>
    ${IMP.parts.length ? `<p class="sub" style="margin-top:12px;">${IMP.parts.length} hoja(s) leída(s): ${IMP.parts.map(p => esc(p.label) + ' (' + p.rows.length + ' filas)').join(' · ')}</p>` : ''}
  </div>`;
  if (IMP.busy) h += '<p class="sub">Revisando…</p>';
  if (IMP.preview && !IMP.busy) {
    const f = IMP.preview.filas, okRows = f.filter(x => x.ok), porAula = {};
    f.forEach(x => { const k = x.aula || '(sin aula)'; porAula[k] = porAula[k] || {ok: 0, bad: 0}; porAula[k][x.ok ? 'ok' : 'bad']++; });
    const aulasOk = Object.keys(porAula).filter(k => porAula[k].ok);
    h += `<h3 style="margin:4px 0 10px;color:var(--navy);font-size:16px;">Dónde se va a aplicar</h3>
      <div style="overflow:auto;margin-bottom:14px;"><table><thead><tr><th>Archivo / hoja</th><th>Filas</th><th>Aula</th>${IMP.choose ? '<th>Aplicar en</th>' : ''}</tr></thead><tbody>
      ${IMP.parts.map((p, pi) => { const tieneCol = p.rows.some(r => r.aula); const det = IMP.room ? IMP.room + ' (aula abierta)' : tieneCol ? 'según la columna "aula"' : (p.detected ? p.detected + ' (por el nombre)' : '<span class="err" style="padding:0;background:none;">no detectada</span>');
        return `<tr><td>${esc(p.label)}</td><td>${p.rows.length}</td><td>${det}</td>${IMP.choose ? `<td><select data-imp-assign="${pi}"><option value="">Lo detectado</option>${IMP.rooms.map(r => `<option${p.assign == r.name ? ' selected' : ''}>${esc(r.name)}</option>`).join('')}</select></td>` : ''}</tr>`; }).join('')}
      </tbody></table></div>
      <div class="chips" style="margin-bottom:14px;">${Object.entries(porAula).map(([k, v]) => `<span class="chip" style="--h:${hue(k)}"><b>${esc(k)}</b> · ${v.ok} listas${v.bad ? ' · <span style="color:var(--danger)">' + v.bad + ' con error</span>' : ''}</span>`).join('')}</div>
      ${f.some(x => !x.ok) ? `<details style="margin-bottom:14px;" ${okRows.length ? '' : 'open'}><summary style="cursor:pointer;color:var(--danger);">${f.filter(x => !x.ok).length} filas con error (no se cargarán)</summary>
        <div style="overflow:auto;max-height:260px;margin-top:8px;"><table><thead><tr><th>Archivo</th><th>Fila</th><th>Aula</th><th>Curso</th><th>Problema</th></tr></thead><tbody>
        ${f.filter(x => !x.ok).slice(0, 200).map(x => `<tr><td>${esc(x.archivo)}</td><td>${x.fila}</td><td>${esc(x.aula || '—')}</td><td>${esc(x.curso || '—')}</td><td class="sub">${esc(x.error)}</td></tr>`).join('')}</tbody></table></div></details>` : ''}
      ${okRows.length ? `<div class="card" style="padding:18px;border-radius:16px;border:2px solid var(--navy);">
        <h3 style="margin-bottom:6px;color:var(--navy);">¿Estás seguro?</h3>
        <p style="margin-bottom:14px;">Se van a agregar <b>${okRows.length} clases</b> en ${aulasOk.length === 1 ? 'el aula' : 'las aulas'} <b>${aulasOk.map(esc).join(', ')}</b>.${IMP.replace ? ' <b>Antes se borrará el horario actual de esas aulas.</b>' : ''}</p>
        <div style="display:flex;gap:10px;flex-wrap:wrap;">
          <button data-imp-apply style="height:44px;border-radius:12px;">Aceptar y aplicar ${IMP.choose ? 'así' : 'en las aulas detectadas'}</button>
          ${IMP.choose ? '' : '<button class="g" data-imp-choose style="height:44px;border-radius:12px;">Elegir dónde aplicar</button>'}
          <button class="g" data-imp-close style="height:44px;border-radius:12px;">Cancelar</button>
        </div></div>` : '<p class="sub">No hay filas válidas para cargar. Corrige el archivo o elige el aula donde aplicarlo.</p>' + (IMP.choose ? '' : '<button class="g" data-imp-choose style="margin-top:10px;height:42px;border-radius:12px;">Elegir dónde aplicar</button>')}`;
  }
  box.innerHTML = h;
}

document.addEventListener('change', async e => {
  if (e.target.id === 'imp-files') {
    IMP.err = ''; IMP.parts = []; IMP.preview = null; IMP.busy = true; paintImp();
    try {
      for (const f of e.target.files) for (const p of await readFile(f)) IMP.parts.push({...p, label: p.sheet ? `${p.name} › ${p.sheet}` : p.name});
      const det = await api('aulas', 'import_detect', {names: IMP.parts.flatMap(p => [p.sheet || '', p.name])});
      IMP.parts.forEach((p, i) => p.detected = det.rooms[2 * i] || det.rooms[2 * i + 1] || null);
      if (!IMP.parts.some(p => p.rows.length)) { IMP.err = 'No se encontraron filas. Revisa que la primera fila tenga los títulos de las columnas.'; IMP.busy = false; return paintImp(); }
      e.target.value = '';
      await previewImp();
    } catch (er) { IMP.busy = false; IMP.err = er.message; paintImp(); }
  }
  if (e.target.id === 'imp-replace') { IMP.replace = e.target.checked; if (IMP.parts.length) previewImp(); }
  if (e.target.dataset && e.target.dataset.impAssign !== undefined) { IMP.parts[+e.target.dataset.impAssign].assign = e.target.value || null; previewImp(); }
});
document.addEventListener('click', e => {
  const t = e.target.closest('[data-imp-pick],[data-import-all],[data-import-room],[data-imp-template],[data-imp-apply],[data-imp-choose],[data-imp-close],[data-imp-back]'); if (!t) return;
  const d = t.dataset;
  if (d.impPick !== undefined) $('#imp-files').click();
  else if (d.importAll !== undefined) openImport(null);
  else if (d.importRoom) openImport(d.importRoom);
  else if (d.impTemplate !== undefined) downloadTemplate();
  else if (d.impApply !== undefined) applyImp();
  else if (d.impChoose !== undefined) { IMP.choose = true; paintImp(); }
  else if (d.impClose !== undefined) { closeModal(); IMP = null; }
  else if (d.impBack) { const n = d.impBack; IMP = null; openRoom(n); }
});
