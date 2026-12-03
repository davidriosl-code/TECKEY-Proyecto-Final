/* core/core.js — Funciones comunes: api(), reloj, campana y ciclo de actualización cada segundo. */
const $ = s => document.querySelector(s), esc = s => String(s ?? '').replace(/[&<>"]/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]));
const api = (m, a = 'list', body) => fetch(`${BASE}/${m}/${a.replace('&', '?')}`, body ? {method: 'POST', headers: {'Content-Type': 'application/json','X-CSRF-Token': (typeof CSRF !== 'undefined' ? CSRF : '')}, body: JSON.stringify(body)} : {}).then(async x => { const t = await x.text(); try { return JSON.parse(t); } catch (e) { throw new Error(t.replace(/<[^>]+>/g, ' ').replace(/\s+/g, ' ').trim().slice(0, 300) || 'Respuesta vacía del servidor'); } });
const hm = t => (t || '').slice(0, 5), tag = r => `<span class="tag ${r.split(' ')[0]}">${r}</span>`;
const legend = '<div class="legend"><span><i style="background:var(--danger)"></i>Ocupado</span><span><i style="background:var(--warn)"></i>Programado</span><span><i style="background:var(--ok)"></i>Libre</span></div>';
const ago = t => { const m = Math.max(0, Math.round((Date.now() - new Date(String(t).replace(' ', 'T'))) / 60000)); return m < 60 ? `hace ${m} min` : `hace ${Math.floor(m / 60)} h`; };
const tick = () => {
  const d = new Date();
  if ($('#clk')) $('#clk').textContent = d.toLocaleTimeString('es-PE', {hour12: false});
  if ($('#dt')) {
    const raw = d.toLocaleDateString('es-PE', {weekday: 'long', day: 'numeric', month: 'long', year: 'numeric'});
    $('#dt').textContent = raw.charAt(0).toUpperCase() + raw.slice(1);
  }
};
tick(); setInterval(tick, 1000);

// Sistema de lectura local para descartar notificaciones al abrir la campana o al resolver
window.dismissedNotifs = JSON.parse(localStorage.getItem('teckey_read_notifs') || '[]');

const NOTIF_MOTIVO = {UNKNOWN_FINGERPRINT: 'Huella no reconocida', TEACHER_INACTIVE: 'Docente inactivo intentó ingresar', WRONG_CLASSROOM: 'Docente en aula equivocada', OUTSIDE_SCHEDULE: 'Ingreso fuera de horario', NO_CLASSROOM: 'Lector sin aula asignada'};
const notifTitulo = x => (x.medium === 'sin internet' ? '(Sin internet) ' : '') + (NOTIF_MOTIVO[x.reason] || {DENEGADO: 'Acceso denegado', 'FUERA DE HORARIO': 'Ingreso fuera de horario', CONTINGENCIA: 'Apertura por contingencia'}[x.result] || 'Alerta de acceso');
async function bell() { // campana: solicitudes pendientes + alertas de acceso; al responder una solicitud desaparece sola
  try {
    const n = await api('solicitudes', 'notifs');
    const icCal = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>';
    const icShield = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>';

    const allItems = [
      ...n.solicitudes.map(x => ({
        id: 'req_' + x.id,
        html: `<div class="nt"><div class="nt-ic">${icCal}</div><div class="nt-content"><b>Solicitud de ${x.type == 'emergencia' ? 'apertura por emergencia' : 'recuperación'}</b><small>${esc(x.prof)} pide ${esc(x.aula)} · ${ago(x.created_at)}</small></div></div>`
      })),
      ...n.alertas.map(x => ({
        id: 'alt_' + x.id,
        html: `<div class="nt"><div class="nt-ic" style="background:var(--danger-bg);color:var(--danger)">${icShield}</div><div class="nt-content"><b>${notifTitulo(x)} en ${esc(x.classroom)}</b><small>${esc(x.professor_name || 'Huella desconocida')} · ${ago(x.created_at)}</small></div></div>`
      }))
    ];

    const unreadCount = allItems.filter(x => !window.dismissedNotifs.includes(x.id)).length;

    if ($('#bell-list')) {
      $('#bell-list').innerHTML = allItems.map(x => x.html).join('') || '<div class="nt"><small class="sub">Sin notificaciones pendientes</small></div>';
    }
    
    if ($('#bell-n')) { 
      $('#bell-n').hidden = unreadCount === 0; 
      $('#bell-n').textContent = unreadCount; 
    }
    if ($('#bell-badge-total')) {
      $('#bell-badge-total').textContent = `${unreadCount} nueva${unreadCount === 1 ? '' : 's'}`;
    }
    if ($('#nb')) { 
      $('#nb').hidden = !n.total; 
      $('#nb').textContent = n.total; 
    }

    window.currentNotifIds = allItems.map(x => x.id);
  } catch (e) {}
}

if ($('#bell')) {
  $('#bell').onclick = e => { 
    e.stopPropagation(); 
    const box = $('#bell-box');
    const opening = !box.classList.contains('open');
    box.classList.toggle('open'); 
    
    // Al abrir la campana, marcamos como leídas las alertas actuales
    if (opening && window.currentNotifIds) {
      window.dismissedNotifs = Array.from(new Set([...window.dismissedNotifs, ...window.currentNotifIds]));
      localStorage.setItem('teckey_read_notifs', JSON.stringify(window.dismissedNotifs.slice(-50)));
      if ($('#bell-n')) $('#bell-n').hidden = true;
      if ($('#bell-badge-total')) $('#bell-badge-total').textContent = '0 nuevas';
    }
  };
}

if ($('#bell')) document.addEventListener('click', e => { if (!e.target.closest('.bellw')) $('#bell-box').classList.remove('open'); });
document.addEventListener('keydown', e => { if (e.key === 'Escape' && $('#bell-box')) $('#bell-box').classList.remove('open'); });
if ($('#bell')) { bell(); setInterval(bell, 4000); }

let busy = false; const typing = () => ['INPUT', 'SELECT', 'TEXTAREA'].includes(document.activeElement?.tagName);
function start(render) {
  let last = '';
  async function show(force) {
    if (busy || (!force && typing())) return; busy = true;
    try { const h = await render(); if (force || h !== last) { $('#v').innerHTML = h; last = h; } }
    catch (e) { $('#v').innerHTML = `<p class="err">No se pudo cargar. Revisa que Apache y MySQL estén iniciados, o vuelve a iniciar sesión.<br><small>${esc(e.message)}</small></p>`; }
    busy = false;
  }
  window.refresh = () => show(true); show(true); setInterval(() => show(false), 1000);
}
