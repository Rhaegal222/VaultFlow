from lib import Doc
d=Doc()
# regTodo: route verso il proprietario (Fonti)
d.rep("if(c.disc&&!c.disc.ack)L.push({k:'disc',lv:'wa',t:'Discrepanza: '+a.n,b:discText(a,c.disc),go:'fonti',fv:a.id});",
      "if(c.disc&&!c.disc.ack)L.push({k:'disc',lv:'wa',t:'Discrepanza: '+a.n,b:discText(a,c.disc),route:voceRoute(a.id),fv:a.id});")
d.rep("(${c.age} giorni fa, soglia ${c.lim}).`,go:'fonti',fv:a.id})","(${c.age} giorni fa, soglia ${c.lim}).`,route:voceRoute(a.id,true),fv:a.id})")
d.rep("chiarisci a chi si riferisce.',go:'tools',g:'patr'}))","chiarisci a chi si riferisce.',route:'fonti-crediti',id:'cred-'+c.id}))")
d.rep("function openSourceDetail(voce,focusForm){A.fv=voce;A.fvForm=!!focusForm;go('fonti');\n  const el=focusForm?$('#fu-v'):$('#fv-h');if(el){el.focus({preventScroll:false});if(el.select)el.select()}}",
      "function openSourceDetail(voce,focusForm){go(voceRoute(voce,focusForm))}")
# NTF_T e liste notifiche: alertSent
d.rep("${S.ntfSent[k]===mk?' · inviata questo mese':''}","${S.alertSent[k]===mk?' · inviata questo mese':''}")
# alerts()+todo() -> produttori di Alert
d.fn('alerts',r'''/* E2 (v11): produttori degli avvisi. Ogni modulo registra i suoi; nessuna superficie ricalcola nulla. */
Alert.register('cash',()=>{
  const out=[],l=salaryLate();   // unica chiamata a salaryLate() fuori dalla definizione
  if(l)out.push({k:'sal',lv:'ko',t:'Stipendio non ancora arrivato',b:`Nessun accredito per la competenza di ${ymLabel(l.c,true).toLowerCase()} dopo il 15. Ultimo dato: ${fmtD(parseISO(dataEnd()))}. Se è arrivato, importa l'estratto aggiornato.`,route:'documenti-importa-bp',cta:'Importa estratto',banner:true,notify:true});
  const np=newPlans();if(np.length)out.push({k:'rate',lv:'wa',t:'Nuova rateizzazione',b:np.map(p=>p.prov+' da '+eur2(p.rata)+' dal '+fmtD(parseISO(p.first),{day:'numeric',month:'short'})).join(', ')+'. Obiettivo del protocollo: zero impegni.',route:'cash-rate',cta:'Vedi gli impegni',banner:true,notify:true});
  const pr=protocol(monthStats()).slice(-1)[0];
  if(pr&&pr.lv==='ko')out.push({k:'bud',lv:'wa',t:'Budget superato',b:`${ymLabel(pr.k,true)}: vita quotidiana ${eur0(pr.life)} su ${eur0(D0.prot.bud)}.`,route:'cash-mese-'+pr.k,notify:pr.k>=ymAdd(ymNow(),-2)});
  const bsa=reconAll().filter(r=>r.es==='bsa');   // RICONCILIAZIONE.md §4
  if(bsa.length)out.push({k:'bsa',lv:'ko',t:`${bsa.length} ${bsa.length===1?'busta senza pagamento':'buste senza pagamento'} (${bsa.map(r=>(r.c.endsWith('-13')?'13ª':MESI[+r.c.slice(5,7)-1])+' '+r.c.slice(0,4)+', '+eur0(r.b.netto)).join('; ')})`,b:'Busta emessa ma nessun accredito negli estratti: da verificare con il datore.',route:'cash-riconciliazione'});
  const gp=bpGaps();if(gp.length)out.push({k:'mest',lv:'wa',t:'Manca estratto BancoPosta '+gp.map(gapLabel).join(', '),b:'Senza, gli stipendi di quei mesi restano «da report» o non verificabili.',route:'documenti-importa-bp'});
  const pd=payday();if(pd.arrived&&pd.done<pd.n)out.push({k:'pay',lv:'ac',t:'Checklist del giorno di paga',b:`Stipendio arrivato (${eur2(pd.stip)}): ${pd.done} di ${pd.n} passi fatti.`,route:'cash-paga'});
  return out});
Alert.register('inv',()=>{
  const tr=triggerState(),out=[];
  if(tr.active){const e=S.etfs[tr.top.k];out.push({k:'trig',lv:'ac',t:'Trigger PAC attivo su '+e.short,b:`${e.short} a ${F.n1.format(tr.top.dd)}% dal massimo: +${eur0(tr.amount)} al versamento del 16 (rata del mese ${eur0(rataMese()+tr.amount)}).`,route:'pac-trigger',cta:'Regola del 15',banner:true,notify:true})}
  if(new Date().getDate()===15&&nextPac())out.push({k:'rem15',lv:'ac',t:'Oggi è il 15: controlla il drawdown',b:'Verifica i tre ETF prima del versamento PAC di domani.',route:'pac-trigger',notify:true,nk:'trig'});
  return out});
Alert.register('goal',()=>{const T=totals();return T.eme<S.cashTarget?[{k:'eme',lv:'wa',t:'Fondo di emergenza sotto soglia',b:`${eur2(T.eme)} su ${eur0(S.cashTarget)}: mancano ${eur2(S.cashTarget-T.eme)}.`,route:'obiettivi-emergenza',notify:true}]:[]});
Alert.register('docs',()=>{const nd=(A.scan&&A.scan.items||[]).filter(x=>x.kind!=='altro').length;
  return nd?[{k:'docs',lv:'ac',t:`${nd} ${nd===1?'nuovo documento':'nuovi documenti'} da importare`,b:'Nella cartella Finanza: estratti o buste paga non ancora importati.',route:'documenti-nuovi'}]:[]});
Alert.register('fonti',()=>regTodo());''')
d.fn('todo','')
d.rep("/* E2 (v11): produttori degli avvisi.",r'''/* =====================================================================
   v11. AVVISI — un solo elenco, Alert.list(): lo leggono campanella, «Da fare», banner,
   pallini della nav, vista #avvisi, notifiche desktop e barra dei menu.
   ===================================================================== */
const ALV={ko:0,wa:1,ac:2,mu:3},ALC={ko:'var(--ko)',wa:'var(--wa)',ac:'var(--pri)',mu:'var(--mu)'};
const ALERT_IC={sal:'clock',rate:'alert',bud:'alert',trig:'bolt',rem15:'clock',eme:'shield',docs:'file',pay:'cal',cred:'user',disc:'alert',stale:'clock',bsa:'alert',mest:'file'};
const Alert={
  P:[],C:null,
  register(owner,fn){this.P.push([owner,fn])},
  dirty(){this.C=null},
  list(){
    if(this.C&&Date.now()-this.C.t<400)return this.C.L;
    const L=[];
    this.P.forEach(([owner,fn],pi)=>{let r=[];try{r=fn()||[]}catch(e){console.warn(e)}
      r.forEach((a,i)=>L.push(Object.assign({owner,banner:false,notify:false,nk:a.k,month:monthKey(),ord:pi*100+i},a,{id:a.id||(a.k+(a.fv?'-'+vslug(a.fv):''))})))});
    L.sort((a,b)=>(ALV[a.lv]-ALV[b.lv])||a.ord-b.ord);
    this.C={t:Date.now(),L};return L;
  },
  count(){return this.list().length},
  dot(nav){return this.list().some(a=>(a.lv==='ko'||a.lv==='ac')&&(NAV_OF[a.owner]||a.owner)===nav)},
  banner(view){
    const a=this.list().find(x=>x.banner&&x.owner===view);if(!a)return '';
    return `<div class="banner${a.lv==='wa'||a.lv==='mu'?' info':''}" role="${a.lv==='ko'?'alert':'status'}"><div class="bi">${ico(ALERT_IC[a.k]||'info',22)}</div><div class="bx"><h3>${esc(a.t)}</h3><p>${esc(a.b)}</p></div>${a.cta?`<button class="btn sm" data-route="${a.route}">${esc(a.cta)}</button>`:''}</div>`;
  },
  row(a){return `<div class="li${A.tab==='alerts'&&A.alertHi===a.k?' hi':''}" id="al-${esc(a.id)}"><span class="av" style="--c:${ALC[a.lv]||'var(--pri)'}">${ico(ALERT_IC[a.k]||'info',18)}</span>
      <span class="ln"><b class="wrap">${esc(a.t)}</b><span class="mu xs">${esc(a.b)}</span></span>
      <button class="btn sm ghost" data-route="${a.route}" aria-label="Apri: ${esc(a.t)}">${ico('ext',14)}</button></div>`},
  async deliver(){   // notifiche desktop: stessa lista, al massimo una per tipo al mese
    if(!A.ready||A.perm.notifications!=='granted'||!D||!D.notification)return;const mk=monthKey();
    for(const a of this.list()){if(!a.notify||!S.ntf[a.nk]||S.alertSent[a.k]===mk)continue;
      if(await notify(a.t+': '+a.b)){S.alertSent[a.k]=mk;persist()}}
  }
};
/* E2 (v11): produttori degli avvisi.''')
d.fn('checkNotify','async function checkNotify(){await Alert.deliver()}')
d.rep("menu:[{label:'Patrimonio '+eur2(T.tot),enabled:false},{label:`Obiettivo: ${F.n1.format(p)}% di ${eur0(S.goal)}`,enabled:false},",
      "menu:[{label:'Patrimonio '+eur2(T.tot),enabled:false},{label:`Obiettivo: ${F.n1.format(p)}% di ${eur0(S.goal)}`,enabled:false},{label:(n=>n?n+(n===1?' avviso':' avvisi'):'Nessun avviso')(Alert.count()),click:()=>{showWin();go('avvisi')}},")
# Da fare (Panoramica) e vista Avvisi
d.fn('todoBox',r'''/* «Da fare» in Panoramica: i primi 4 di Alert.list(), nessun filtro proprio */
function todoBox(){
  const L=Alert.list(),shown=L.slice(0,4);
  const body=shown.length?`<div class="list">${shown.map(a=>Alert.row(a)).join('')}</div>`
    :`<div class="empty" style="padding:16px"><div class="ei">${ico('check',20)}</div><b>Niente da fare</b><span>Nessun avviso aperto.</span></div>`;
  return `<section class="card todo" id="home-avvisi" aria-labelledby="todo-h"><div class="ch"><div><h2 id="todo-h">Da fare</h2><p>${L.length?L.length+(L.length===1?' avviso aperto':' avvisi aperti'):'Tutto in ordine'}</p></div><button class="btn sm" id="todo-all" data-route="avvisi">${ico('bell',15)} Tutti gli avvisi</button></div>${body}${L.length>shown.length?`<div class="note">E altri ${L.length-shown.length} in <button class="lnk" data-route="avvisi">Avvisi</button>.</div>`:''}</section>`;
}
function vAlerts(v){
  const L=Alert.list(),n=L.length;
  let h=pageHead('Avvisi',n?`${n} ${n===1?'avviso aperto':'avvisi aperti'}: ogni avviso porta alla sezione che lo risolve.`:'Nessun avviso aperto.');
  const own={cash:'Entrate e spese',inv:'Investimenti',goal:'Obiettivi',docs:'Documenti',fonti:'Fonti dei dati'};
  h+=`<section class="card" id="avvisi-elenco" aria-labelledby="av-h"><div class="ch"><div><h2 id="av-h">Elenco unico</h2><p>Stesso elenco della campanella, di «Da fare», dei pallini e delle notifiche desktop.</p></div><span class="chip ${n?'wa':'ok'}">${n?n+' aperti':'tutto ok'}</span></div>
   ${n?`<div class="list">${L.map(a=>Alert.row(a).replace('<span class="mu xs">',`<span class="mu xs">${esc(own[a.owner]||'')} · `)).join('')}</div>`:`<div class="empty" style="padding:16px"><div class="ei">${ico('check',20)}</div><b>Niente da fare</b><span>Nessun avviso aperto.</span></div>`}</section>
   <section class="card"><div class="ch"><div><h2>Notifiche desktop</h2><p>${A.ready&&A.perm.notifications==='granted'?'Attive per i tipi scelti, al massimo una per tipo al mese.':A.mode==='browser'?'Solo nell\'app desktop: qui gli stessi avvisi compaiono in questo elenco.':'Serve il permesso «Notifiche».'}</p></div>
    <button class="btn sm" id="av-ntf" data-route="impostazioni-notifiche" aria-haspopup="dialog">${ico('bell',15)} Gestisci le notifiche</button></div></section>`;
  v.innerHTML=h;
  if(A.alertHi)A.mounts.push(()=>{const el=$('#avvisi-elenco .li.hi');if(el){el.scrollIntoView({block:'center'})}});
}

/* ---------- v11: fogli «Aggiungi» e «Menu» (avatar) ---------- */
function sheetHtml(kind){
  if(kind==='menu'){const T=totals(),n=Alert.count(),st=cfgSummary();
    const it=(r,i,l,s,extra='')=>`<button class="li sh-i" data-route="${r}" id="mn-${r}"><span class="av" style="--c:var(--pri)">${ico(i,20)}</span><span class="ln"><b>${l}</b><span class="mu xs">${s}</span></span>${extra}${ico('chev',16)}</button>`;
    return `<span class="md-grab" aria-hidden="true"></span><div class="md-hd"><div class="hi prof-sh"><span class="avatar lg" aria-hidden="true">F</span><div><h2 id="sh-t">Francesco</h2><p id="sh-d">Obiettivo ${eur0(S.goal)}, ${esc(pct(goalPct(T)))} fatto</p></div></div><button class="md-x" data-shx="x" aria-label="Chiudi">${ico('x',20)}</button></div>
     <div class="md-bd"><div class="list sh-l">
      ${it('documenti','file','Documenti','Importa, nuovi PDF, archivio, report ed export')}
      ${it('fonti','shield','Fonti dei dati','Valori del patrimonio, quote, crediti, interessi')}
      ${it('avvisi','bell','Avvisi',n?n+(n===1?' avviso aperto':' avvisi aperti'):'Nessun avviso aperto',n?`<span class="chip sm wa">${n}</span>`:'')}
      ${it('chat','chat','Chiedi ai tuoi dati','Domande sui tuoi numeri, con Claude')}
      ${it('impostazioni','set','Impostazioni','Automazioni, cartella, fonti prezzi, notifiche, aspetto')}
     </div><p class="xs mu sh-st"><span class="dot ${st.dot}"></span> ${esc(st.txt)} · <button class="lnk xs" data-route="impostazioni-aspetto">Aspetto: ${esc(THEME_L[themeMode()])}</button></p></div>`}
  const np=nextPac(),acts=[
    ['documenti-importa','up','Importa documento','Estratto BancoPosta o Trade Republic, busta paga'],
    ['fonti-aggiorna','refresh','Aggiorna un valore','Saldo, contanti o quote, con la data di riferimento'],
    np?['pac-rata-'+np.i,'qRata','Segna rata PAC',`Rata ${np.i+1} di 13 del ${fmtD(np.d,{day:'numeric',month:'short'})}`]:null,
    ['pac-budget','bolt','Registra extra del trigger','Utilizzo del budget opportunistico (+200 €)'],
    ['fonti-crediti','user','Registra un credito','Somma prestata: nel registro crediti','cradd'],
    A.ready?['mercati','qPrice','Aggiorna prezzi','Yahoo, Tradegate, Twelve Data e BCE','refresh']:['mercati','qPrice','Aggiorna prezzi','Nel browser: drawdown a mano in Mercati','mddfocus']].filter(Boolean);
  return `<span class="md-grab" aria-hidden="true"></span><div class="md-hd"><div class="hi"><h2 id="sh-t">Aggiungi</h2><p id="sh-d">Le azioni più frequenti, ciascuna nella sezione che la possiede</p></div><button class="md-x" data-shx="x" aria-label="Chiudi">${ico('x',20)}</button></div>
   <div class="md-bd"><div class="list sh-l">${acts.map(([r,i,l,s,then])=>`<button class="li sh-i" data-route="${r}" id="ad-${r}" ${then?`data-then="${then}"`:''}><span class="av" style="--c:var(--pri)">${ico(i,22)}</span><span class="ln"><b>${l}</b><span class="mu xs">${esc(s)}</span></span>${ico('chev',16)}</button>`).join('')}</div></div>`;
}
function sheetOpen(kind,back){
  const m=$('#sht');if(!m)return;A.sheet=kind;A.shBack=back||(kind==='add'?'fab':'avatar');tipHide();
  const box=$('.md-box',m);box.innerHTML=sheetHtml(kind);box.className='md-box sh-box sh-'+kind;
  m.hidden=false;document.body.classList.add('md-open');const app=$('#app');app.inert=true;app.setAttribute('aria-hidden','true');paintNav();
  const f=$('.sh-i',box);(f||box).focus();
}
function sheetClose(silent){
  const m=$('#sht');if(!m||m.hidden){A.sheet=null;return}
  m.hidden=true;$('.md-box',m).innerHTML='';document.body.classList.remove('md-open');const app=$('#app');app.inert=false;app.removeAttribute('aria-hidden');
  const back=A.shBack;A.sheet=null;paintNav();
  if(!silent){ovDone();const b=back&&document.getElementById(back);if(b)b.focus({preventScroll:true})}
}
function sheetBind(){
  const m=$('#sht');
  m.addEventListener('click',async e=>{if(e.target.closest('[data-shx]')){sheetClose();return}
    const rt=e.target.closest('[data-route]');if(rt){e.preventDefault();sheetClose(true);routeClick(e);return}
    const b=e.target.closest('button[data-act]');if(b&&ACT[b.dataset.act])try{await ACT[b.dataset.act](b)}catch(err){toast('Operazione non riuscita','ko')}});
  m.addEventListener('keydown',e=>{if(e.key==='Escape'){e.preventDefault();sheetClose();return}if(e.key==='Tab')trapTab(e,$('.md-box',m))});
}''')
d.rep('<div id="rpv" aria-hidden="true"></div>','<div id="sht" class="md" hidden><div class="md-bg" data-shx="bg"></div><div class="md-box" role="dialog" aria-modal="true" aria-labelledby="sh-t" aria-describedby="sh-d" tabindex="-1"></div></div>\n<div id="rpv" aria-hidden="true"></div>')
d.save()
