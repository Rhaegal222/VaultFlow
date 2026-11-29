/* =====================================================================
   19. ENTRATE E SPESE: dati di partenza verificati (A6)
   Solo aggregati presi dai report in «Report e Analisi» (dati al 18/09/2026).
   Nessun IBAN, codice fiscale, indirizzo o numero di carta.
   ===================================================================== */
const REP_T='report verificato 18/09/2026';
const D0={
  /* stipendi accreditati su BancoPosta: data, mese di competenza, importo, datore (Analisi Estratti Conto) */
  stip:[['2025-02-13','2025-01',950,'DA.DIF'],['2025-03-11','2025-02',1300,'DA.DIF'],['2025-04-10','2025-03',1300,'DA.DIF'],['2025-05-13','2025-04',1300,'DA.DIF'],['2025-06-12','2025-05',1300,'DA.DIF'],
    ['2025-08-08','2025-07',1442,'Galileo'],['2025-09-11','2025-08',1757,'Galileo'],['2025-10-15','2025-09',2191,'Galileo'],['2025-11-14','2025-10',2305,'Galileo'],['2025-12-17','2025-11',2211,'Galileo'],
    ['2025-12-23','2025-13',436,'Galileo'],['2026-01-16','2025-12',2021,'Galileo'],['2026-02-13','2026-01',998,'Galileo'],['2026-03-10','2026-02',1002,'Galileo'],['2026-04-13','2026-03',1110,'Galileo'],
    ['2026-05-14','2026-04',1492,'Galileo'],['2026-06-11','2026-05',1503,'Galileo'],['2026-08-11','2026-07',1432,'Galileo'],['2026-09-18','2026-08',1501,'Galileo']].map(r=>({d:r[0],c:r[1],a:r[2],w:r[3]})),
  /* registro competenze (Excel «2025/2026 COMPETENZE», per mese di incasso): dovuto e incassato */
  reg:[['2025-08',1500,1442],['2025-09',1500,1757],['2025-10',1500,2191],['2025-11',1500,2305],['2025-12',1500,2211],['2026-01',1500,2021],['2026-02',1500,998],['2026-03',1500,1002],
    ['2026-04',1500,1110],['2026-05',1500,1492],['2026-06',1500,1503],['2026-07',0,0,'giugno lavorato senza accredito formale'],['2026-08',1500,1432],['2026-09',1500,1501],['2026-10',1500,0],['2026-11',1500,0]]
    .map(r=>({m:r[0],dov:r[1],inc:r[2],n:r[3]||''})),
  nero:{'2026-06':'Giugno 2026 lavorato senza accredito formale (registro: dovuto 0)'},
  invciv:351.04,
  prot:{auto:155.36,bud:500,fissi:60,vita:440,cashW:100,atteso:1911.70,tr:1256.34},
  spesaMese:1701.54,spesaBP:1291.69,spesaTR:409.85,viveProt:655.36,risp:1192,
  entrate:35583.40,spesaTot:27074.28,margine:8509.12,mesi:21,
  rateTot:4935.01,
  cats:[['Prelievi contante (BancoPosta)',6750],['Altro, non categorizzato',5354.58],['Rateizzazioni PayPal/Klarna',4935.01],['Bar e ristorazione',2069.49],['A persone e regali',1555.61],
    ['Shopping online (netto resi)',1498.26],['Gestione auto',1194.11],['Carburante',1151.87],['Prelievo/Cashzone (TR)',800],['Abbonamenti digitali (netto)',708.10],['Altro, carta TR',647.99],
    ['Spesa e supermercato',285.46],['Gaming e intrattenimento',51.44],['Trasporti',43.89],['Tasse e commissioni TR',19.67],['Canone conto (netto)',8.80]],
  catsPer:'gen 2025 – set 2026, BancoPosta + Trade Republic'
};

/* Fonte di ogni numero: busta / estratto / report / manuale / AI */
const SRCL={busta:['busta','s-b','Dalla busta paga confermata'],bp:['estratto','s-e','Dagli estratti BancoPosta importati (quadrati con i totali della banca)'],
  rep:['report','s-r',REP_T],reg:['registro','s-r','Registro competenze Excel, '+REP_T],man:['manuale','s-m','Inserito a mano'],ai:['AI ⚠️','s-ai','Estratto automaticamente da Claude: da verificare'],
  calc:['calcolato','s-m','Calcolato dall\'app']};
const srcChip=(k,t)=>{const s=SRCL[k]||SRCL.calc;return `<span class="src ${s[1]}" title="${esc(t||s[2])}">${s[0]}</span>`};

/* =====================================================================
   20. DATI IMPORTATI: estratti, movimenti, buste paga (localStorage + App/*.json)
   ===================================================================== */
const IMP0={v:1,ts:0,stmts:[],movs:[],buste:[],ovr:{},ai:{}};
const CAT_OK=k=>Object.prototype.hasOwnProperty.call(BP.CATS,k);
function cleanImp(o){
  const r=clone(IMP0);if(!o||typeof o!=='object')return r;
  r.ts=num(o.ts);
  if(Array.isArray(o.stmts))r.stmts=o.stmts.filter(x=>x&&/^\d{4}-\d{2}-\d{2}_\d{4}-\d{2}-\d{2}$/.test(x.id)).slice(0,80).map(x=>({id:x.id,dal:String(x.dal).slice(0,10),al:String(x.al).slice(0,10),
    ini:r2(num(x.ini)),fin:r2(num(x.fin)),totE:r2(num(x.totE)),totU:r2(num(x.totU)),n:Math.max(0,num(x.n)|0),fname:String(x.fname||'').slice(0,120),t:num(x.t)}));
  if(Array.isArray(o.movs))r.movs=o.movs.filter(m=>m&&/^m[a-z0-9]+$/.test(m.id)&&/^\d{4}-\d{2}-\d{2}$/.test(m.dc)).slice(0,6000).map(m=>({id:m.id,dc:m.dc,dv:/^\d{4}-\d{2}-\d{2}$/.test(m.dv)?m.dv:m.dc,
    a:r2(num(m.a)),d:BP.clean(m.d),c:CAT_OK(m.c)?m.c:(num(m.a)>0?'altroIn':'altro'),st:String(m.st||'').slice(0,24)}));
  const keep=new Set(r.movs.map(m=>m.id));
  for(const f of ['ovr','ai'])if(o[f]&&typeof o[f]==='object')for(const k in o[f])if(keep.has(k)&&CAT_OK(o[f][k]))r[f][k]=o[f][k];
  if(Array.isArray(o.buste))r.buste=o.buste.map(cleanBusta).filter(Boolean).slice(0,120);
  return r;
}
const BFIELDS=[['lordo','Totale competenze (lordo)'],['tratt','Totale trattenute'],['netto','Netto del mese'],['inps','Contributi INPS'],['irpef','IRPEF'],['addiz','Addizionali'],
  ['giorni','Giorni retribuiti'],['ore','Ore lavorate'],['ferie','Ferie residue (ore)'],['perm','Permessi residui (ore)'],['mal','Malattia nel mese (giorni)']];
function cleanBusta(b){
  if(!b||typeof b!=='object')return null;
  const y=num(b.y)|0,m=num(b.m)|0;if(y<2020||y>2035||m<1||m>13)return null;
  const o={id:y+'-'+pad2(m),y,m,src:b.src==='ai'?'ai':'man',fname:String(b.fname||'').slice(0,120),t:num(b.t)||Date.now(),warn:Array.isArray(b.warn)?b.warn.map(w=>String(w).slice(0,160)).slice(0,8):[]};
  for(const [k] of BFIELDS){const v=b[k];o[k]=v==null||v===''||!Number.isFinite(+v)?null:r2(+v)}
  return o.netto==null?null:o;
}
let IMP=clone(IMP0);
try{IMP=cleanImp(JSON.parse(localStorage.getItem('fin3_imp')||'null'))}catch(e){}
try{const e=JSON.parse($('#state').textContent);if(e&&e.imp&&num(e.imp.ts)>IMP.ts)IMP=cleanImp(e.imp)}catch(e){}
let impT=null;
function persistImp(){
  IMP.ts=Date.now();MV=null;
  try{localStorage.setItem('fin3_imp',JSON.stringify(IMP))}catch(e){toast('Spazio del browser esaurito: dati importati non salvati qui','ko',5000)}
  if(A.ready){clearTimeout(impT);impT=setTimeout(saveImpFolder,800)}
}
async function saveImpFolder(){
  if(!A.ready)return;
  try{if(!A.folderAbs)await resolveFolder();await D.fs.mkdir(P('App'),{recursive:true});
    await D.fs.writeFile(P('App','movimenti.json'),JSON.stringify({v:1,ts:IMP.ts,nota:'Generato dall\'app Le mie finanze dagli estratti BancoPosta (descrizioni ripulite da IBAN e numeri carta).',stmts:IMP.stmts,movs:IMP.movs,ovr:IMP.ovr,ai:IMP.ai}),'utf8');
    await D.fs.writeFile(P('App','buste_paga.json'),JSON.stringify({v:1,ts:IMP.ts,nota:'Valori «ai» estratti automaticamente da Claude: ⚠️ da verificare con il cedolino.',buste:IMP.buste},null,1),'utf8');
  }catch(e){A.folderErr='salvataggio importati: '+(e&&e.message||e)}
}
async function loadImpFolder(){
  const rd=async n=>{try{const f=P('App',n);if(await D.fs.exists(f))return JSON.parse(await D.fs.readFile(f,'utf8'))}catch(e){}return null};
  const mj=await rd('movimenti.json'),bj=await rd('buste_paga.json');
  if(!mj&&!bj)return;
  const o=cleanImp({ts:Math.max(num(mj&&mj.ts),num(bj&&bj.ts)),stmts:mj&&mj.stmts,movs:mj&&mj.movs,ovr:mj&&mj.ovr,ai:mj&&mj.ai,buste:bj&&bj.buste});
  // unione: nessun dato locale viene perso
  mergeStmts(o.stmts,o.movs);for(const f of ['ovr','ai'])for(const k in o[f])if(!(k in IMP[f]))IMP[f][k]=o[f][k];
  o.buste.forEach(b=>{if(!IMP.buste.some(x=>x.id===b.id))IMP.buste.push(b)});
  MV=null;try{localStorage.setItem('fin3_imp',JSON.stringify(IMP))}catch(e){}
}
function mergeStmts(stmts,movs){
  let add=0;const have=new Set(IMP.movs.map(m=>m.id));
  stmts.forEach(s=>{if(!IMP.stmts.some(x=>x.id===s.id))IMP.stmts.push(s)});
  movs.forEach(m=>{if(!have.has(m.id)){IMP.movs.push(m);have.add(m.id);add++}});
  IMP.stmts.sort((a,b)=>a.dal<b.dal?-1:1);IMP.movs.sort((a,b)=>a.dc<b.dc?-1:a.dc>b.dc?1:0);
  return add;
}
/* movimenti con categoria effettiva (manuale > AI > regole) */
let MV=null;
function movs(){
  if(MV)return MV;
  MV=IMP.movs.map(m=>{const o=IMP.ovr[m.id],a=IMP.ai[m.id];return Object.assign({},m,{cat:o||a||m.c,how:o?'man':a?'ai':'reg'})});
  return MV;
}
const catKind=k=>(BP.CATS[k]||['','out'])[1];
const catL=k=>(BP.CATS[k]||['Altro'])[0];
const ym=s=>s.slice(0,7);
const ymLabel=(k,long)=>{const p=k.split('-').map(Number);if(p[1]===13)return 'Tredicesima '+p[0];const d=new Date(p[0],p[1]-1,1);return long?cap(fmtD(d,{month:'long',year:'numeric'})):cap(MESI[p[1]-1])+' '+String(p[0]).slice(2)};
const ymAdd=(k,n)=>{const p=k.split('-').map(Number);const d=new Date(p[0],p[1]-1+n,1);return d.getFullYear()+'-'+pad2(d.getMonth()+1)};
/* mesi interamente coperti dagli estratti importati */
function fullMonths(){
  const out=[];if(!IMP.stmts.length)return out;
  const rs=IMP.stmts.map(s=>[s.dal,s.al]).sort();
  const covered=d=>rs.some(([a,b])=>d>=a&&d<=b);
  let k=ym(rs[0][0]);const end=ym(rs[rs.length-1][1]);
  while(k<=end){const p=k.split('-').map(Number),first=k+'-01',last=k+'-'+pad2(new Date(p[0],p[1],0).getDate());
    // l'estratto parte dal saldo dell'ultimo giorno del mese precedente: conta dal giorno 1
    const prev=new Date(p[0],p[1]-1,0),prevIso=iso(prev);
    if((covered(first)||covered(prevIso))&&covered(last))out.push(k);k=ymAdd(k,1)}
  return out;
}
/* riepilogo mensile dai movimenti: entrate reali, spese, trasferimenti, per categoria */
function monthStats(){
  const M={};
  movs().forEach(m=>{const k=ym(m.dc),o=M[k]||(M[k]={k,inc:0,stip:0,pens:0,out:0,auto:0,cont:0,trOut:0,trIn:0,cats:{}}),kind=catKind(m.cat);
    if(kind==='tr'){if(m.a<0)o.trOut+=-m.a;else o.trIn+=m.a;return}
    if(m.cat==='rimb'){o.out-=m.a;o.cats.rimb=(o.cats.rimb||0)-m.a;return}  // rimborsi: riducono la spesa, non sono reddito
    if(m.a>0){o.inc+=m.a;if(m.cat==='stip')o.stip+=m.a;if(m.cat==='pens')o.pens+=m.a;return}
    const v=-m.a;o.out+=v;o.cats[m.cat]=(o.cats[m.cat]||0)+v;if(m.cat==='auto')o.auto+=v;if(m.cat==='cont')o.cont+=v});
  const full=new Set(fullMonths());
  return Object.values(M).filter(o=>full.has(o.k)).sort((a,b)=>a.k<b.k?-1:1).map(o=>{for(const f of ['inc','stip','pens','out','auto','cont','trOut','trIn'])o[f]=r2(o[f]);
    o.save=r2(o.inc-o.out);o.rate=o.inc>0?o.save/o.inc*100:null;return o});
}

/* =====================================================================
   21. CALCOLI: stipendio (B1), riconciliazione (B2), calendario (B3), protocollo (C2), impegni (C3), risparmio (C6, D1)
   ===================================================================== */
const MONTHS_IT=['GENNAIO','FEBBRAIO','MARZO','APRILE','MAGGIO','GIUGNO','LUGLIO','AGOSTO','SETTEMBRE','OTTOBRE','NOVEMBRE','DICEMBRE'];
function compFromDesc(d,date){
  const u=String(d).toUpperCase(),y0=+date.slice(0,4);
  if(/TREDICESIMA|13\s?MA\b/.test(u)){const m=u.match(/TREDICESIMA\s+(\d{4})/);return (m?m[1]:y0)+'-13'}
  for(let i=0;i<12;i++){const re=new RegExp(MONTHS_IT[i]+"\\s*'?\\s*(\\d{2,4})?'?");const m=u.match(re);if(m){let y=m[1]?+m[1]:null;if(y&&y<100)y+=2000;if(!y)y=(i+1>+date.slice(5,7))?y0-1:y0;return y+'-'+pad2(i+1)}}
  return ymAdd(ym(date),-1);
}
function stipList(){
  const out=D0.stip.map(r=>Object.assign({src:'rep'},r));
  movs().filter(m=>m.cat==='stip'&&m.a>0).forEach(m=>{
    const dd=x=>Math.abs(daysBetween(parseISO(x),parseISO(m.dc)));
    const ex=out.find(r=>Math.abs(r.a-m.a)<0.01&&dd(r.d)<=5);
    if(ex){if(ex.src==='rep')ex.src='bp';ex.ver=true;return}
    out.push({d:m.dc,c:compFromDesc(m.d,m.dc),a:m.a,w:/DA\.?\s?DIF/i.test(m.d)?'DA.DIF':'Galileo',src:'bp'})});
  return out.sort((a,b)=>a.d<b.d?-1:1);
}
const regFor=c=>{if(c.endsWith('-13'))return {dov:436,inc:null};const r=D0.reg.find(x=>x.m===ymAdd(c,1));return r||null};
const dovFor=c=>D0.nero[c]?0:c.endsWith('-13')?(c==='2025-13'?436:S.inc.dov):S.inc.dov;
/* competenze Galileo scadute (pagamento atteso entro il 15 del mese successivo) */
function salary(){
  const L=stipList(),t=today0(),out=[];
  const dueBy=c=>{const p=c.split('-').map(Number);return p[1]===13?new Date(p[0],11,31):new Date(p[0],p[1],15)};
  let k='2025-07';const lim=ym(todayISO());
  while(k<lim){
    const pays=L.filter(r=>r.c===k),inc=r2(pays.reduce((a,r)=>a+r.a,0)),due=t>dueBy(k);
    out.push({c:k,dov:dovFor(k),inc,pays,due,src:pays.length?(pays.some(p=>p.src==='bp')?'bp':'rep'):null});
    if(k.endsWith('-12')){const c13=k.slice(0,4)+'-13',p13=L.filter(r=>r.c===c13);if(p13.length||t>dueBy(c13))out.push({c:c13,dov:dovFor(c13),inc:r2(p13.reduce((a,r)=>a+r.a,0)),pays:p13,due:t>dueBy(c13),src:p13.length?(p13.some(p=>p.src==='bp')?'bp':'rep'):null,x13:true})}
    k=ymAdd(k,1);
  }
  const dueM=out.filter(r=>r.due&&!r.x13);
  const last6=dueM.slice(-6),paid=dueM.filter(r=>r.inc>0);
  const gap=r2(out.filter(r=>r.due).reduce((a,r)=>a+r.inc-r.dov,0));
  const days=L.filter(r=>r.w==='Galileo'&&!r.c.endsWith('-13')).slice(-6).map(r=>+r.d.slice(8,10));
  const avgDay=days.length?Math.round(days.reduce((a,b)=>a+b,0)/days.length):13;
  const lastPay=L.filter(r=>r.w==='Galileo').slice(-1)[0]||null;
  const missing=dueM.filter(r=>r.inc<=0&&!D0.nero[r.c]);
  return {rows:out,L,avg6:last6.length?r2(last6.reduce((a,r)=>a+r.inc,0)/last6.length):0,avgPaid:paid.length?r2(paid.slice(-6).reduce((a,r)=>a+r.inc,0)/Math.min(6,paid.length)):0,gap,avgDay,lastPay,missing};
}
/* B3: avviso se dopo il 15 non c'è l'accredito del mese precedente */
function salaryLate(){
  const t=today0();if(t.getDate()<=15)return null;
  const c=ymAdd(ym(todayISO()),-1);if(D0.nero[c])return null;
  const has=stipList().some(r=>r.c===c);
  return has?null:{c,since:new Date(t.getFullYear(),t.getMonth(),15)};
}
function dataEnd(){const a=IMP.stmts.map(s=>s.al).sort().pop()||'';const r=D0.stip[D0.stip.length-1].d;return a>r?a:r}
function incomeCal(sal){
  const t=today0(),ev=[];
  for(let i=0;i<3;i++){
    const d=new Date(t.getFullYear(),t.getMonth()+i,1);
    if(d>=t||i===0)ev.push({d,l:'Pensione INVCIV',a:D0.invciv,src:'rep',k:'pens',arr:false});
    const comp=ymAdd(d.getFullYear()+'-'+pad2(d.getMonth()+1),-1),sd=new Date(d.getFullYear(),d.getMonth(),Math.min(28,sal.avgDay));
    const got=sal.L.find(r=>r.c===comp);
    ev.push({d:got?parseISO(got.d):sd,l:'Stipendio Galileo, '+ymLabel(comp,true).toLowerCase(),a:got?got.a:(sal.avgPaid||S.inc.dov),src:got?got.src:'calc',k:'stip',arr:!!got,late:!got&&t>new Date(d.getFullYear(),d.getMonth(),15)&&!D0.nero[comp],est:!got});
    if(d.getMonth()===11){const c13=d.getFullYear()+'-13',g=sal.L.find(r=>r.c===c13);ev.push({d:g?parseISO(g.d):new Date(d.getFullYear(),11,23),l:'Tredicesima '+d.getFullYear(),a:g?g.a:null,src:g?g.src:'calc',k:'stip',arr:!!g,est:!g})}
  }
  return ev.filter(e=>e.d>=new Date(t.getFullYear(),t.getMonth(),1)).sort((a,b)=>a.d-b.d);
}
/* C2: semaforo del protocollo per mese */
function protocol(ms){
  const P=D0.prot;
  return ms.map(o=>{const life=r2(o.out-o.auto),target=Math.max(0,r2(o.stip+o.pens-P.auto-P.bud)),tr=r2(o.trOut-o.trIn),weeks=new Date(+o.k.slice(0,4),+o.k.slice(5,7),0).getDate()/7;
    const cashLim=r2(P.cashW*weeks),lv=life<=P.bud?'ok':life<=P.bud*1.2?'wa':'ko';
    return {k:o.k,inc:r2(o.stip+o.pens),life,auto:o.auto,tr,target,cont:o.cont,cashLim,lv,trLv:target<=0?'mu':tr>=target*.9?'ok':tr>=target*.6?'wa':'ko'}});
}
/* D1: risparmio mensile medio misurato */
function measuredSaving(){
  const ms=monthStats().slice(-12);
  if(ms.length>=3){const v=r2(ms.reduce((a,o)=>a+o.save,0)/ms.length);return {v,src:'bp',n:ms.length,note:`media di ${ms.length} mesi interi da estratti BancoPosta (entrate reali − spese, trasferimenti esclusi; non include la carta TR)`}}
  return {v:D0.risp,src:'rep',n:0,note:'risparmio netto verso Trade Republic, dic 2025 – set 2026 (al netto della spesa con carta TR)'};
}

/* =====================================================================
   22. PDF (pdf.js da cdnjs, caricato solo al primo import) e Claude (sample)
   ===================================================================== */
const PDFJS='https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/';
let pdfP=null;
function addScript(src){return new Promise((res,rej)=>{const s=document.createElement('script');s.src=src;s.crossOrigin='anonymous';s.referrerPolicy='no-referrer';s.onload=()=>res();s.onerror=()=>{s.remove();rej(new Error('pdf.js non raggiungibile (serve la rete per cdnjs.cloudflare.com)'))};document.head.appendChild(s)})}
function pdfLib(){
  if(window.pdfjsLib&&window.pdfjsWorker)return Promise.resolve(window.pdfjsLib);
  if(!pdfP)pdfP=(async()=>{
    if(!window.pdfjsLib)await addScript(PDFJS+'pdf.min.js');
    // il "worker" gira nella pagina: nessun Worker esterno né fetch, pdf.js usa window.pdfjsWorker
    if(!window.pdfjsWorker)await addScript(PDFJS+'pdf.worker.min.js');
    if(!window.pdfjsLib||!window.pdfjsWorker)throw new Error('pdf.js non disponibile');
    return window.pdfjsLib})().catch(e=>{pdfP=null;throw e});
  return pdfP;
}
async function openPdf(bytes){const L=await pdfLib();return L.getDocument({data:bytes,isEvalSupported:false,disableFontFace:true,disableAutoFetch:true,disableStream:true,verbosity:0}).promise}
function b64bytes(s){const b=atob(String(s).replace(/^data:[^,]*,/,''));const u=new Uint8Array(b.length);for(let i=0;i<b.length;i++)u[i]=b.charCodeAt(i);return u}
async function deskBytes(path){
  const r=await D.fs.readFile(path,'base64');
  if(r instanceof Uint8Array)return r;if(r instanceof ArrayBuffer)return new Uint8Array(r);if(r&&r.buffer instanceof ArrayBuffer)return new Uint8Array(r.buffer);
  return b64bytes(r);
}
const fileBytes=f=>f.arrayBuffer().then(b=>new Uint8Array(b));
let SMP=null;   // capability sample (null se non disponibile)
async function sampleLimits(){if(!SMP)return null;try{return await SMP.limits()}catch(e){return null}}
const SMP_ERR={not_granted:'Uso di Claude non consentito per questa pagina.',sampling_disabled:'Claude non è disponibile per questo account.',rate_limited:'Troppe richieste: riprova più tardi.',
  images_unavailable:'Questa vista non può inviare immagini a Claude.',image_rejected:'Immagine rifiutata (formato o dimensione).',invalid_json:'Risposta di Claude non leggibile: riprova o inserisci a mano.',
  refused:'Claude ha rifiutato la richiesta.',session_expired:'Sessione scaduta: accedi di nuovo a Claude.',cancelled:'Operazione annullata.'};
const smpMsg=e=>SMP_ERR[e&&e.code]||('Richiesta a Claude non riuscita'+(e&&e.code?' ('+e.code+')':''));

/* ---- A2: import estratto BancoPosta ---- */
async function importBP(bytes,fname){
  A.bpMsg={k:'info',t:'Lettura di «'+fname+'»…'};softRender();
  let r;
  try{const doc=await openPdf(bytes);r=BP.parse(await BP.pages(doc));try{doc.destroy()}catch(e){}}
  catch(e){A.bpMsg={k:'ko',t:'«'+fname+'»: '+(e&&e.message||e)};render();return}
  if(!r.ok){A.bpMsg={k:'ko',t:'«'+fname+'» non importato. '+r.err};render();return}
  const st={id:r.id,dal:r.dal,al:r.al,ini:r.saldoIni/100,fin:r.saldoFin/100,totE:r.totE/100,totU:r.totU/100,n:r.movs.length,fname,t:Date.now()};
  const dupSt=IMP.stmts.some(x=>x.id===st.id);
  const add=mergeStmts([st],r.movs.map(m=>Object.assign({st:st.id},m)));
  persistImp();
  A.bpMsg={k:'ok',t:`«${fname}»: ${r.movs.length} movimenti, quadratura riuscita (entrate ${eur2(st.totE)}, uscite ${eur2(st.totU)}, saldo ${eur2(st.ini)} → ${eur2(st.fin)}). ${add} nuovi${dupSt||add<r.movs.length?', '+(r.movs.length-add)+' già presenti (non duplicati)':''}.`};
  render();
}
/* ---- A1: buste paga con Claude (immagini) ---- */
const BUSTA_PROMPT=`Le immagini sono le pagine di una busta paga italiana (cedolino, CCNL Metalmeccanica industria). Estrai SOLO questi valori numerici e rispondi con un unico oggetto JSON, senza altro testo:
{"anno":2026,"mese":10,"tredicesima":false,"lordo":0,"tratt":0,"netto":0,"inps":0,"irpef":0,"addiz":0,"giorni":0,"ore":0,"ferie":0,"perm":0,"mal":0}
Regole: "mese" e "anno" = periodo di retribuzione (competenza) del cedolino; se è la tredicesima o una mensilità aggiuntiva usa "tredicesima":true e "mese":12.
"lordo" = totale competenze del mese; "tratt" = totale trattenute; "netto" = netto del mese / netto in busta (arrotondamenti inclusi come stampati).
"inps" = contributi previdenziali a carico del dipendente; "irpef" = IRPEF netta trattenuta; "addiz" = addizionali regionale+comunale trattenute nel mese.
"giorni" = giorni retribuiti, "ore" = ore ordinarie lavorate, "ferie" e "perm" = residui in ore (o null), "mal" = giorni di malattia nel mese (o 0).
Numeri con il punto come separatore decimale, senza simboli. Se un valore non è leggibile usa null. Non riportare nomi, codice fiscale, IBAN, indirizzi o altri dati personali.`;
async function renderPdfImages(bytes,maxN){
  const doc=await openPdf(bytes),blobs=[],n=Math.min(doc.numPages,maxN||2);
  for(let p=1;p<=n;p++){const pg=await doc.getPage(p),v0=pg.getViewport({scale:1}),sc=clamp(1600/Math.max(v0.width,v0.height),1,3),vp=pg.getViewport({scale:sc});
    const c=document.createElement('canvas');c.width=Math.ceil(vp.width);c.height=Math.ceil(vp.height);const ctx=c.getContext('2d');ctx.fillStyle='#fff';ctx.fillRect(0,0,c.width,c.height);
    await pg.render({canvasContext:ctx,viewport:vp}).promise;
    blobs.push(await new Promise((res,rej)=>c.toBlob(b=>b?res(b):rej(new Error('immagine non creata')),'image/jpeg',.86)));c.width=c.height=0}
  const pages=doc.numPages;try{doc.destroy()}catch(e){}
  return {blobs,pages};
}
const fnMonth=n=>{const u=String(n).toUpperCase();for(let i=0;i<12;i++)if(u.includes(MONTHS_IT[i]))return /XIII|TREDICES/.test(u)?13:i+1;const m=u.match(/^(\d{1,2})_/);return m?+m[1]:null};
function validateBusta(b,fname){
  const w=[];
  if(!(b.y>=2020&&b.y<=new Date().getFullYear()+1))w.push('Anno non plausibile');
  if(!(b.m>=1&&b.m<=13))w.push('Mese non plausibile');
  const fm=fname?fnMonth(fname):null;if(fm&&b.m&&fm!==b.m)w.push(`Il nome del file indica il mese ${fm}, la lettura dice ${b.m}`);
  if(b.netto==null)w.push('Netto mancante');
  if(b.lordo!=null&&b.tratt!=null&&b.netto!=null&&Math.abs(b.lordo-b.tratt-b.netto)>2)w.push(`Lordo − trattenute = ${eur2(b.lordo-b.tratt)}, diverso dal netto ${eur2(b.netto)}`);
  if(b.lordo!=null&&b.netto!=null&&b.netto>b.lordo+1)w.push('Netto maggiore del lordo');
  if(b.netto!=null&&(b.netto<0||b.netto>10000))w.push('Netto fuori scala');
  if(IMP.buste.some(x=>x.id===b.y+'-'+pad2(b.m)))w.push('Esiste già una busta per questo mese: verrà sostituita');
  return w;
}
async function importBusta(bytes,fname){
  A.bst={st:'busy',fname,msg:'Preparo le immagini delle pagine…'};render();
  try{
    if(!SMP){A.bst={st:'review',fname,src:'man',b:{y:new Date().getFullYear(),m:fnMonth(fname)||new Date().getMonth()+1},warn:['Claude non disponibile qui: inserisci i valori a mano leggendo la busta.']};render();return}
    const lim=await sampleLimits();
    if(!lim||!lim.images){A.bst={st:'review',fname,src:'man',b:{y:new Date().getFullYear(),m:fnMonth(fname)||new Date().getMonth()+1},warn:['Questa vista non può inviare immagini a Claude: inserisci i valori a mano.']};render();return}
    const {blobs,pages}=await renderPdfImages(bytes,Math.min(2,lim.images.maxCount||1));
    A.bst={st:'busy',fname,msg:`Claude sta leggendo ${blobs.length} ${blobs.length===1?'pagina':'pagine'} su ${pages}… (può servire un minuto)`};render();
    const ctl=new AbortController();A.bstCtl=ctl;
    let j;
    if(typeof SMP.json==='function')j=await SMP.json(BUSTA_PROMPT,{images:blobs,signal:ctl.signal,cache:false});
    else{const r=await SMP(BUSTA_PROMPT,{images:blobs,signal:ctl.signal,cache:false});const mm=String(r&&r.text||'').match(/\{[\s\S]*\}/);if(!mm)throw {code:'invalid_json'};try{j=JSON.parse(mm[0])}catch(x){throw {code:'invalid_json'}}}
    const g=k=>{const v=j&&j[k];if(v==null||v==='')return null;const n=typeof v==='number'?v:parseIt(String(v));return Number.isFinite(n)?r2(n):null};
    const b={y:g('anno')|0,m:j&&j.tredicesima===true?13:(g('mese')|0)};for(const [k] of BFIELDS)b[k]=g(k);
    A.bst={st:'review',fname,src:'ai',b,warn:validateBusta(b,fname)};
  }catch(e){A.bst={st:'error',fname,msg:e&&e.code?smpMsg(e):'Lettura non riuscita: '+(e&&e.message||e)}}
  A.bstCtl=null;render();const f=$('#bf-netto');if(f)f.focus();
}

/* ---- A4: Claude per i movimenti non categorizzati (solo su clic) ---- */
async function aiCategorize(btn){
  if(!SMP)return;
  const list=movs().filter(m=>m.how==='reg'&&(m.cat==='altro'||m.cat==='altroIn')).slice(-120);
  if(!list.length){toast('Nessun movimento da categorizzare','info');return}
  const keys=Object.keys(BP.CATS).filter(k=>k!=='trasf'&&k!=='stip'&&k!=='pens');
  const prompt=`Classifica questi movimenti di un conto corrente italiano. Categorie ammesse (chiave: descrizione): ${keys.map(k=>k+': '+catL(k)).join('; ')}.
Le entrate (importo positivo) possono essere solo: dapers, rimb, borsa, altroIn. Le uscite (importo negativo) solo le altre. Se non sei ragionevolmente sicuro usa "altro" (uscite) o "altroIn" (entrate).
Rispondi solo con un array JSON di oggetti {"id":"...","c":"chiave"}, un oggetto per movimento.
Movimenti (id | importo € | descrizione):
${list.map(m=>m.id+' | '+F.n2.format(m.a)+' | '+m.d.slice(0,90)).join('\n')}`;
  btn.disabled=true;A.aiMsg='Claude sta classificando '+list.length+' movimenti…';render();
  try{
    const arr=await SMP.json(prompt,{modelTier:'quick'});let n=0;const ids=new Map(list.map(m=>[m.id,m]));
    (Array.isArray(arr)?arr:[]).forEach(x=>{const m=x&&ids.get(String(x.id));const c=x&&String(x.c);if(!m||!CAT_OK(c)||catKind(c)==='tr')return;
      if((m.a>0)!==(catKind(c)==='in'))return;if(c==='altro'||c==='altroIn')return;IMP.ai[m.id]=c;n++});
    persistImp();A.aiMsg=n?`${n} suggerimenti di Claude applicati, marcati AI ⚠️: controllali e confermali.`:'Claude non ha trovato categorie più precise.';
  }catch(e){A.aiMsg=smpMsg(e)}
  render();
}
