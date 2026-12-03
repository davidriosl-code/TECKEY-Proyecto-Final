/* Lectores de huella de las aulas y su cola de comandos. */
const aulaDe = x => 'Aula ' + (x.classroom_code || '—');
async function render(){
  const d=await api('dispositivos');
  const secretWarning=d.secret_key_configured?'':'<p class="err">Falta DEVICE_SECRET_KEY en .env. No se pueden crear ni regenerar secretos hasta configurarla.</p>';
  return `${secretWarning}
  <section class="card"><h2>Lectores de huella</h2><p class="sub">En línea = el lector se comunicó en los últimos 90 segundos. Si se va el internet, cada lector sigue funcionando con el horario guardado.</p>
  <form id="device-create" style="display:flex;gap:10px;flex-wrap:wrap;align-items:end;margin:14px 0">
    <label class="filter-group">Aula<select name="classroom_id" required>${d.rooms.map(r=>`<option value="${r.id}">${esc(r.name)}</option>`).join('')}</select></label>
    <label class="filter-group">Nombre (opcional)<input name="name" maxlength="80" placeholder="Lector de huella Aula A101"></label>
    <button ${d.secret_key_configured?'':'disabled'}>Agregar lector</button>
  </form>
  <div style="overflow:auto"><table><thead><tr><th>Aula</th><th>Pabellón</th><th>Estado</th><th>Último latido</th><th>IP / firmware</th><th>WiFi / tapa / huellas</th><th>Acciones</th></tr></thead><tbody>
  ${d.devices.map(x=>`<tr><td><b>${esc(aulaDe(x))}</b><br><span class="sub">${esc(x.name)}</span></td><td>${esc(x.pavilion||'—')}</td>
    <td>${x.active?(x.online?'<span class="tag CONCEDIDO">En línea</span>':'<span class="tag FUERA">Desconectado</span>'):'<span class="tag DENEGADO">Inactivo</span>'}</td>
    <td>${esc(x.last_seen||'Nunca')}</td><td>${esc(x.ip_address||'—')}<br>${esc(x.firmware||'—')}</td><td>${x.wifi_rssi===null?'—':`${x.wifi_rssi} dBm`} · ${x.tamper_open===null?'Tapa —':(x.tamper_open?'Tapa abierta':'Tapa cerrada')} · ${x.templates_count??'—'} sensor / ${x.fingerprints} asociadas</td>
    <td><button data-rotate="${x.id}" ${d.secret_key_configured?'':'disabled'}>Regenerar secreto</button> <button class="g" data-toggle="${x.id}" data-active="${x.active?0:1}">${x.active?'Desactivar':'Activar'}</button></td></tr>`).join('')||'<tr><td colspan="7">Aún no hay lectores registrados.</td></tr>'}</tbody></table></div></section>
  <section class="card" style="margin-top:18px"><h2>Encolar comando</h2><form id="device-command" style="display:flex;gap:10px;flex-wrap:wrap;align-items:end">
    <label class="filter-group">Aula<select name="device_id">${d.devices.filter(x=>x.active).map(x=>`<option value="${x.id}">${esc(aulaDe(x))}</option>`).join('')}</select></label>
    <label class="filter-group">Acción<select name="type"><option value="ENROLL">Registrar huella</option><option value="DELETE">Borrar huella</option><option value="OPEN">Abrir puerta</option></select></label>
    <label class="filter-group">Posición 1–300<input name="fingerprint_id" type="number" min="1" max="300" value="1"></label>
    <label class="filter-group">Docente<select name="teacher_id"><option value="">Elegir…</option>${d.teachers.filter(x=>+x.active===1).map(x=>`<option value="${x.id}">${esc(x.name)}</option>`).join('')}</select></label>
    <label class="filter-group">Abrir (ms)<input name="open_ms" type="number" min="1000" max="10000" value="5000"></label><button>Crear comando</button>
  </form><p class="sub">Las asociaciones de huella cambian únicamente cuando llega un resultado exitoso del dispositivo.</p></section>
  <section class="card" style="margin-top:18px"><h2>Huellas asociadas por sensor</h2><div style="overflow:auto"><table><thead><tr><th>Aula</th><th>Posición</th><th>Docente</th><th>Asociada</th></tr></thead><tbody>${d.fingerprints.map(f=>`<tr><td>${esc(aulaDe(f))}</td><td>${f.fingerprint_id}</td><td>${esc(f.first_name+' '+f.last_name)}</td><td>${esc(f.created_at)}</td></tr>`).join('')||'<tr><td colspan="4">Aún no hay huellas registradas en los lectores.</td></tr>'}</tbody></table></div></section>
  <section class="card" style="margin-top:18px"><h2>Cola de comandos</h2><div style="overflow:auto"><table><thead><tr><th>#</th><th>Aula</th><th>Acción</th><th>Posición</th><th>Docente</th><th>Estado</th><th>Intentos</th><th>Resultado</th></tr></thead><tbody>${d.commands.map(c=>`<tr><td>${c.id}</td><td>${esc(aulaDe(c))}</td><td>${({ENROLL:'Registrar huella',DELETE:'Borrar huella',OPEN:'Abrir puerta'})[c.command_type]||c.command_type}</td><td>${c.fingerprint_id??'—'}</td><td>${esc([c.first_name,c.last_name].filter(Boolean).join(' ')||'—')}</td><td>${c.status}</td><td>${c.attempts}</td><td>${esc(c.result||'—')}</td></tr>`).join('')||'<tr><td colspan="8">Cola vacía.</td></tr>'}</tbody></table></div></section>`;
}
const secretNotice=x=>{if(!x?.ok){alert(x?.error||'No se pudo completar la operación.');return;}if(x.secret)alert(`${x.message}\n\nPara el config.h del lector:\nDEVICE_ID = ${x.device_id||'(el de este lector)'}\nDEVICE_SECRET = ${x.secret}`);refresh();};
document.addEventListener('submit',async e=>{
  if(e.target.id==='device-create'){e.preventDefault();const r=await api('dispositivos','create',Object.fromEntries(new FormData(e.target)));secretNotice(r);}
  if(e.target.id==='device-command'){e.preventDefault();const x=Object.fromEntries(new FormData(e.target));for(const k of ['device_id','fingerprint_id','teacher_id','open_ms'])x[k]=x[k]===''?null:Number(x[k]);const r=await api('dispositivos','command',x);if(!r.ok)alert(r.error);else refresh();}
});
document.addEventListener('click',async e=>{
  const rotate=e.target.closest('[data-rotate]'),toggle=e.target.closest('[data-toggle]');
  if(rotate){if(confirm('Regenerar el secreto? El dispositivo dejará de autenticar hasta que configures el nuevo secreto.'))secretNotice(await api('dispositivos','rotate',{id:+rotate.dataset.rotate}));}
  if(toggle){const r=await api('dispositivos','toggle',{id:+toggle.dataset.toggle,active:+toggle.dataset.active});if(!r.ok)alert(r.error);else refresh();}
});
start(render);
