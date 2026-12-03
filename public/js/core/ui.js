/* core/ui.js — Ventanas emergentes, horario semanal (timetable) y sombra de arrastre. */
// Utilidades compartidas: ventanas emergentes y horario semanal tipo aSc
const mins=t=>{const[a,b]=t.split(':');return +a*60+ +b};
const PT=['6:20','7:10','8:00','8:50','9:40','10:30','11:20','12:10','13:00','13:50','14:40','15:30','16:20','17:10','18:00','18:50','19:40','20:30','21:20','22:10','23:00'];
const PER=PT.slice(0,-1).map((t,i)=>[mins(t),mins(PT[i+1])]);
const DAYS=['Lu','Ma','Mi','Ju','Vi','Sá','Do'],DN=['','Lunes','Martes','Miércoles','Jueves','Viernes','Sábado','Domingo'];
const hue=s=>{let h=0;for(const c of String(s))h=(h*31+c.charCodeAt(0))%360;return h};
const ini=p=>((p.first_name||'?')[0]+(p.last_name||'')[0]).toUpperCase();
const span=(s,e)=>{const k=PER.map((p,i)=>Math.min(e,p[1])-Math.max(s,p[0])>=25?i:-1).filter(i=>i>=0);return k.length?[k[0],k[k.length-1]]:null};
function timetable(slots,info,ed){
  let h='<div class="tt-wrap"><table class="tt"><tr><th></th><th></th>'+PER.map((p,i)=>`<th><b>${i+1}</b><small>${PT[i]}<br>${PT[i+1]}</small></th>`).join('')+'</tr>';
  DAYS.forEach((d,di)=>['impar','par'].forEach((w,wi)=>{
    h+='<tr>'+(wi==0?`<th rowspan="2" class="day">${d}</th>`:'')+`<th class="wk">Sem. ${w=='impar'?'Impar':'Par'}</th>`;
    const row=slots.filter(s=>s.dow==di+1&&(s.week_type=='ambas'||s.week_type==w)).map(s=>({s,sp:span(mins(s.start_time),mins(s.end_time))})).filter(x=>x.sp);
    for(let i=0;i<20;){const x=row.find(x=>x.sp[0]==i);
      if(x){const n=x.sp[1]-i+1;h+=`<td colspan="${n}" class="blk${ed===true?' ed':''}"${ed===true?` draggable="true" data-id="${x.s.id}"`:''} style="--h:${hue(x.s.course)}"><b>${esc(x.s.course)}</b><span>${info(x.s)}</span></td>`;i+=n}else{h+=ed?`<td class="drop" data-d="${di+1}" data-w="${w}" data-p="${i}"></td>`:'<td></td>';i++}}
    h+='</tr>'}));
  return h+'</table></div>'}
function closeModal(){document.querySelector('.ov')?.remove();document.body.style.overflow=''}
function modal(html,wide){closeModal();const o=document.createElement('div');o.className='ov';
  o.innerHTML=`<div class="md${wide?' wide':''}" role="dialog" aria-modal="true"><button class="x" aria-label="Cerrar">×</button>${html}</div>`;
  o.onclick=e=>{if(e.target==o||e.target.closest('.x'))closeModal()};document.body.appendChild(o);document.body.style.overflow='hidden';o.querySelector('.x').focus()}
document.addEventListener('keydown',e=>{if(e.key=='Escape')closeModal()});

// Sombra de vista previa sobre la cuadrícula. d = día (1-7), w = 'impar' | 'par' | 'ambas', p = periodo inicial (0-19), n = bloques, bad = ¿choca?
function clearShadow() { document.querySelectorAll('.shadow').forEach(x => x.remove()); }
function showShadow(d, w, p, n, bad, label) {
  clearShadow(); const tab = document.querySelector('.tt'), wrap = document.querySelector('.tt-wrap'); if (!tab) return;
  const h = tab.rows[0].cells, r1 = 1 + (d - 1) * 2 + (w == 'par' ? 1 : 0), r2 = w == 'ambas' ? r1 + 1 : r1, last = Math.min(p + n - 1, 19);
  const el = document.createElement('div'); el.className = 'shadow ' + (bad ? 'bad' : 'ok'); el.textContent = label;
  el.style.left = h[p + 2].offsetLeft + 'px'; el.style.width = (h[last + 2].offsetLeft + h[last + 2].offsetWidth - h[p + 2].offsetLeft) + 'px';
  el.style.top = tab.rows[r1].offsetTop + 'px'; el.style.height = (tab.rows[r2].offsetTop + tab.rows[r2].offsetHeight - tab.rows[r1].offsetTop) + 'px'; wrap.appendChild(el);
}
