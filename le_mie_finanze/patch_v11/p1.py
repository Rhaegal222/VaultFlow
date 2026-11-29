from lib import Doc
d=Doc()
d.fn('go','')   # vecchio go(tab)
# ---------- stato: alertSent, exportPriv ----------
d.rep("folder:'~/OneDrive/Finanza',notified:'',reminded:'',snaps:[]","folder:'~/OneDrive/Finanza',snaps:[]")
d.rep("ntf:{sal:true,rate:true,bud:true,trig:true,eme:true},ntfSent:{},pay:{}","ntf:{sal:true,rate:true,bud:true,trig:true,eme:true},alertSent:{},exportPriv:{movs:false,buste:false},pay:{}")
d.rep("for(const k of ['folder','notified','reminded','carDate'])","for(const k of ['folder','carDate'])")
d.rep("  if(o.ntfSent&&typeof o.ntfSent==='object')for(const k in s.ntf)if(/^\\d{4}-\\d{2}$/.test(o.ntfSent[k]))s.ntfSent[k]=o.ntfSent[k];\n",
"""  // v11: un solo registro delle consegne degli avvisi (prima ntfSent + notified + reminded)
  {const okM=v=>/^\\d{4}-\\d{2}$/.test(v);
   if(o.alertSent&&typeof o.alertSent==='object'){for(const k in o.alertSent)if(/^\\w{1,12}$/.test(k)&&okM(o.alertSent[k]))s.alertSent[k]=o.alertSent[k]}
   else{if(o.ntfSent&&typeof o.ntfSent==='object')for(const k in s.ntf)if(okM(o.ntfSent[k]))s.alertSent[k]=o.ntfSent[k];
     if(okM(o.notified)&&!(s.alertSent.trig>=o.notified))s.alertSent.trig=o.notified;if(okM(o.reminded))s.alertSent.rem15=o.reminded}}
  // v11: una sola politica di privacy per salvataggio nell'app e report (prima pubex + rp.mov/rp.bud, non salvati)
  if(o.exportPriv&&typeof o.exportPriv==='object')for(const f of ['movs','buste'])if(typeof o.exportPriv[f]==='boolean')s.exportPriv[f]=o.exportPriv[f];
""")
d.rep("try{A.tab=localStorage.getItem('fin3_tab')||'home'}catch(e){}\ntry{A.toolsG=localStorage.getItem('fin3_tg')||'mese'}catch(e){}\n","")

# ---------- router, guscio, nav ----------
d.fn('TABS',r'''/* v11: viste (moduli) e barra in basso con 4 voci + «Aggiungi» al centro */
const VIEWS={home:['Panoramica',vHome],cash:['Entrate e spese',vCash],inv:['Investimenti',vInv],goal:['Obiettivi',vGoal],fonti:['Fonti dei dati',vFonti],docs:['Documenti',vDocs],alerts:['Avvisi',vAlerts],chat:['Chiedi ai tuoi dati',vChat]};''')
d.fn('NAV',r'''const NAV=[['home','Panoramica','nHome','home'],['cash','Entrate e spese','nCash','cash'],['inv','Investimenti','nStat','investimenti'],['goal','Obiettivi','nGoal','obiettivi']];
const NAV_OF={home:'home',cash:'cash',inv:'inv',goal:'goal',fonti:'home'};   // le route secondarie evidenziano la voce madre

/* ---------- ROUTER (v11): registro unico, hash solo [a-z0-9-], nessun nome riservato ---------- */
const vslug=id=>String(id).toLowerCase().replace(/[^a-z0-9-]/g,'-');
const voceBySlug=s=>S.assets.find(a=>vslug(a.id)===s);
const voceRoute=(id,upd)=>/^inc:/.test(id)?'fonti-stipendio-'+String(id).slice(4):'fonti-'+vslug(id)+(upd?'-aggiorna':'');
const CF_STEPS=['installazione','permessi','cartella','fonti-prezzi','aggiornamento','notifiche','aspetto'];
const ROUTES=[
  ['home',/^home$/,()=>({v:'home'})],
  ['cash',/^cash(?:-(stipendio|calendario|riconciliazione|documenti|spese|protocollo|rate|risparmio|paga|ferie|abbonamenti|contante|movimenti))?$/,m=>({v:'cash',sec:m[1]&&'cash-'+m[1]})],
  ['cash-mese',/^cash-mese-(\d{4}-(?:0[1-9]|1[0-2]))$/,m=>({v:'cash',sec:'cash-spese',month:m[1]})],
  ['investimenti',/^investimenti$/,()=>({v:'inv'})],
  ['mercati',/^mercati(?:-([nwe]))?$/,m=>({v:'inv',seg:'mkt',sec:m[1]&&'mercati-'+m[1]})],
  ['pac',/^pac(?:-(calendario|trigger|budget|checklist))?$/,m=>({v:'inv',seg:'pac',sec:m[1]&&'pac-'+m[1]})],
  ['pac-rata',/^pac-rata-(\d{1,2})$/,m=>+m[1]<PLAN.length?{v:'inv',seg:'pac',rata:+m[1]}:null],
  ['obiettivi',/^obiettivi(?:-(emergenza|pac|finale|simulatore|auto|risparmio))?$/,m=>({v:'goal',sec:m[1]&&'obiettivi-'+m[1]})],
  ['fonti',/^fonti(?:-(aggiorna|sistemare|cambiamenti|voci|stipendi|crediti|interessi|regola))?$/,m=>({v:'fonti',sec:m[1]&&'fonti-'+m[1],fv:null})],
  ['fonti-categoria',/^fonti-categoria-(eme|sal|inv|cre)$/,m=>({v:'fonti',sec:'fonti-voci',fcat:m[1],fv:null})],
  ['fonti-stipendio',/^fonti-stipendio-(\d{4}-\d{2})$/,m=>({v:'fonti',fv:'inc:'+m[1],sec:'fv-h'})],
  ['fonti-voce',/^fonti-([a-z0-9-]+?)(-aggiorna)?$/,m=>{const a=voceBySlug(m[1]);return a?{v:'fonti',fv:a.id,sec:'fv-h',upd:!!m[2]}:null}],
  ['documenti',/^documenti(?:-(importa|nuovi|archivio|report|file|dati))?$/,m=>({v:'docs',sec:m[1]&&'documenti-'+m[1]})],
  ['documenti-importa',/^documenti-importa-(bp|tr|busta)$/,m=>({v:'docs',sec:'documenti-importa',kind:m[1]})],
  ['report',/^report-(completo|mensile|stato)(?:-(\d{4}-(?:0[1-9]|1[0-2])))?$/,m=>({ov:'rp',base:'documenti-report',mode:m[1],month:m[2]||null})],
  ['avvisi',/^avvisi(?:-([a-z0-9]{2,8}))?$/,m=>({v:'alerts',hi:m[1]||null})],
  ['chat',/^chat$/,()=>({v:'chat'})],
  ['impostazioni',/^impostazioni(?:-(installazione|permessi|cartella|fonti-prezzi|aggiornamento|notifiche|aspetto))?$/,m=>({ov:'cfg',base:'home',step:m[1]||null})],
  ['menu',/^menu$/,()=>({ov:'menu',base:'home'})],
  ['aggiungi',/^aggiungi$/,()=>({ov:'add',base:'home'})]
];
function parseRoute(h){
  h=String(h==null?'':h).replace(/^#/,'').trim().toLowerCase();if(!h)h='home';
  if(!/^[a-z0-9-]{1,60}$/.test(h))return null;
  for(const [id,re,f] of ROUTES){const m=h.match(re);if(m){const o=f(m);if(o)return Object.assign(o,{id,h})}}
  return null;
}
const OLD_TAB={home:'home',cash:'cash',mkt:'mercati',pac:'pac',goal:'obiettivi',set:'home',tools:'avvisi',fonti:'fonti'};   // solo per migrare fin3_tab
function setHash(h,replace){
  if(location.hash==='#'+h)return false;
  try{if(replace)history.replaceState(null,'','#'+h);else history.pushState(null,'','#'+h);return !replace}
  catch(e){try{A.hashSkip=h;location.hash=h}catch(x){}return false}
}
/* go(route, ctx): unica funzione di navigazione (tabella dei collegamenti di ARCHITETTURA.md §5).
   ctx: {replace, focus:id, back:id del pulsante, from:'hash'} */
function go(route,ctx={}){
  const r=parseRoute(route);
  if(!r){if(ctx.from==='hash'){toast('Indirizzo non riconosciuto: apro la Panoramica','info');return go('home',{replace:true})}return false}
  if(r.ov){
    if(!A.route){applyView(parseRoute(r.base),{});A.route=r.base}   // aperto da URL: sotto c'è la vista di base
    ovCloseAll();
    A.ovOpen=r.ov;A.ovRoute=r.h;A.ovPushed=ctx.from==='hash'?false:setHash(r.h,ctx.replace);
    if(r.ov==='cfg')cfgOpen(ctx.back||null,r.step);
    else if(r.ov==='rp')rpOpen(ctx.back||null,{mode:r.mode,month:r.month});
    else sheetOpen(r.ov,ctx.back||null);
    return true;
  }
  ovCloseAll();
  applyView(r,ctx);A.route=r.h;
  if(ctx.from!=='hash')setHash(r.h,ctx.replace);
  return true;
}
/* chiude i pannelli sovrapposti senza toccare l'hash */
function ovCloseAll(){if(!A.ovOpen&&!(A.cf&&A.cf.open)&&!(A.rp&&A.rp.open)&&!A.sheet)return;A.ovOpen=null;sheetClose(true);if(A.cf.open)cfgClose(true);if(A.rp.open)rpClose(true)}
/* un pannello si è chiuso dall'interfaccia: l'hash torna alla vista sotto */
function ovDone(){
  if(!A.ovOpen)return;const was=A.ovRoute;A.ovOpen=null;A.ovRoute=null;
  if(location.hash==='#'+was){if(A.ovPushed){A.ovBack=true;try{history.back();return}catch(e){}}setHash(A.route||'home',true)}
}
function onHash(){
  const h=(location.hash||'').replace(/^#/,'')||'home';
  if(A.hashSkip===h){A.hashSkip=null;return}
  if(A.ovBack&&h===A.route){A.ovBack=false;return}
  if(A.ovOpen&&h===A.ovRoute)return;
  if(h===A.route){if(A.ovOpen)ovCloseAll();return}
  go(h,{from:'hash'});
}
function applyView(r,ctx){
  A.tab=r.v;A.del=null;A.delSt=null;A.resetAsk=false;A.delCr=null;
  if(r.v==='inv'&&r.seg)A.invSeg=r.seg;
  if(r.v==='fonti'){A.fv=r.fv===undefined?null:r.fv;A.fcat=r.fcat||null;A.fvForm=!!r.upd}
  if(r.v==='cash'&&r.month)A.c1m=r.month;
  if(r.v==='docs'&&r.kind)A.docKind=r.kind;
  if(r.v==='alerts')A.alertHi=r.hi||null;
  render();
  const sec=ctx.focus||(r.rata!=null?'pd-'+r.rata:r.upd?'fu-v':r.sec);
  const el=sec&&document.getElementById(sec);
  if(el){if(!el.matches('input,button,select,textarea,a,[tabindex]'))el.setAttribute('tabindex','-1');
    el.scrollIntoView({block:r.rata!=null?'center':'start'});el.focus({preventScroll:true});if(r.upd&&el.select)el.select()}
  else window.scrollTo(0,0);
}
function routeInit(){
  let h=(location.hash||'').replace(/^#/,'');
  if(!parseRoute(h)||!h){let t='';try{t=localStorage.getItem('fin3_tab')||''}catch(e){}h=OLD_TAB[t]||'home'}
  try{localStorage.removeItem('fin3_tab');localStorage.removeItem('fin3_tg')}catch(e){}   // v11: fin3_tab letto una volta sola, per migrare
  window.addEventListener('hashchange',onHash);
  go(h,{replace:true});A.booted=true;
}''')
d.fn('shell',r'''function shell(){
  const nb=([k,l,i,r])=>`<button class="nb" id="tab-${k}" data-tab="${k}" data-route="${r}" aria-label="${l}" title="${l}">${ico(i,27)}</button>`;
  $('#app').innerHTML=`<main class="main" id="main" tabindex="-1"><div id="view"></div>
    <footer class="foot"><span>I prezzi arrivano da fonti gratuite non ufficiali (Yahoo Finance, Tradegate, Twelve Data, BCE). Possono essere in ritardo o sbagliati.</span><span>Non è consulenza finanziaria.</span></footer></main>
    <nav class="bnav" aria-label="Sezioni">${NAV.slice(0,2).map(nb).join('')}<button class="fab" id="fab" data-route="aggiungi" aria-haspopup="dialog" aria-label="Aggiungi: importa, aggiorna, segna" title="Aggiungi">${ico('plus',30)}</button>${NAV.slice(2).map(nb).join('')}</nav>`;
}''')
d.fn('paintNav',r'''function paintNav(){
  const cur=NAV_OF[A.tab]||'';
  $$('.bnav [data-tab]').forEach(b=>{const k=b.dataset.tab;if(k===cur)b.setAttribute('aria-current','page');else b.removeAttribute('aria-current');
    const dt=Alert.dot(k),dot=b.querySelector('.ndot');if(dt&&!dot)b.insertAdjacentHTML('beforeend','<span class="ndot" aria-hidden="true"></span>');if(!dt&&dot)dot.remove();
    b.setAttribute('aria-label',NAV.find(x=>x[0]===k)[1]+(dt?' (avvisi da guardare)':''))});
  const f=$('#fab');if(f)f.setAttribute('aria-expanded',String(A.ovOpen==='add'));
}''')
d.rep("  tipHide();A.mounts=[];\n  const fn={home:vHome,cash:vCash,mkt:vMkt,pac:vPac,goal:vGoal,set:vSet,tools:vTools,fonti:vFonti}[A.tab]||vHome;",
      "  tipHide();A.mounts=[];Alert.dirty();\n  const fn=(VIEWS[A.tab]||VIEWS.home)[1];")
d.rep("v.setAttribute('aria-label',(TABS.find(x=>x[0]===A.tab)||TABS[0])[1]);","v.setAttribute('aria-label',(VIEWS[A.tab]||VIEWS.home)[0]);")
d.rep('''const pageHead=(t,sub,act='',extra='')=>`<div class="phd"><div class="phd-bar"><button class="hbtn" data-goto="home" ''','''const pageHead=(t,sub,act='',extra='')=>`<div class="phd"><div class="phd-bar"><button class="hbtn" data-route="home" ''')
d.rep('''const HSTAT='<div class="hstat"><button type="button" id="hstat" class="stat" data-act="cfgopen" aria-haspopup="dialog"></button></div>';''',
      '''const HSTAT='<div class="hstat"><button type="button" id="hstat" class="stat" data-route="impostazioni" aria-haspopup="dialog"></button></div>';''')
# eventi: data-route sostituisce data-tab/data-goto
d.rep('''    const tb=e.target.closest('button[data-tab]');if(tb){go(tb.dataset.tab);return}
    const gt=e.target.closest('[data-goto]');if(gt){if(gt.dataset.g){A.toolsG=gt.dataset.g;try{localStorage.setItem('fin3_tg',A.toolsG)}catch(x){}}if(gt.dataset.goto==='fonti')A.fv=gt.dataset.fv||null;go(gt.dataset.goto);return}
''','''    if(routeClick(e))return;
''')
d.rep('''function bindEvents(){''','''/* clic su un collegamento contestuale (data-route): unico punto, anche dentro i pannelli sovrapposti */
function routeClick(e){
  const rt=e.target.closest('[data-route]');if(!rt||rt.disabled)return false;e.preventDefault();
  go(rt.dataset.route,{back:rt.id||null,focus:rt.dataset.focus||null});
  if(rt.dataset.then&&ACT[rt.dataset.then])Promise.resolve(ACT[rt.dataset.then](rt)).catch(()=>{});
  return true;
}
function bindEvents(){''')
d.rep('''      e.preventDefault();const i=Math.max(0,NAV.findIndex(x=>x[0]===t.dataset.tab));let j=e.key==='ArrowRight'?(i+1)%NAV.length:e.key==='ArrowLeft'?(i+NAV.length-1)%NAV.length:e.key==='Home'?0:NAV.length-1;
      go(NAV[j][0]);$('#tab-'+NAV[j][0]).focus()}''','''      e.preventDefault();const i=Math.max(0,NAV.findIndex(x=>x[0]===t.dataset.tab));let j=e.key==='ArrowRight'?(i+1)%NAV.length:e.key==='ArrowLeft'?(i+NAV.length-1)%NAV.length:e.key==='Home'?0:NAV.length-1;
      go(NAV[j][3]);$('#tab-'+NAV[j][0]).focus()}''')
d.rep("    if(e.target.closest('[data-cfx]')){cfgClose();return}\n","    if(e.target.closest('[data-cfx]')){cfgClose();return}\n    if(routeClick(e))return;\n")
d.rep("    if(e.target.closest('[data-rpx]')){rpClose();return}\n","    if(e.target.closest('[data-rpx]')){rpClose();return}\n    if(routeClick(e))return;\n")
d.save()
