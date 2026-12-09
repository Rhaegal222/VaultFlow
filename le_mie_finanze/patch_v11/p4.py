from lib import Doc
d=Doc()
def ids(name,sec_id):
    a,b=d.span(name);blk=d.t[a:b]
    n=blk.count('<section class="card"')
    if n==0: raise SystemExit('no section in '+name)
    blk=blk.replace('<section class="card"',f'<section class="card" id="{sec_id}" tabindex="-1"')
    d.t=d.t[:a]+blk+d.t[b:]
# ---------------- ENTRATE E SPESE ----------------
d.fn('vCash',r'''function vCash(v){
  const sal=salary(),ms=monthStats(),mv=movs(),hasM=mv.length>0,ds=measuredSaving(),end=lastAl();
  const pl=hasM?BP.plans(mv,m=>m.cat,end):[],plOn=pl.filter(p=>p.st==='in corso');
  let h=pageHead('Entrate e spese','Stipendio, spese, protocollo, giorno di paga e ferie. Ogni numero indica livello, fonte e data.');
  h+=Alert.banner('cash');
  const last6=ms.slice(-6),spAvg=last6.length?r2(last6.reduce((a,o)=>a+o.out,0)/last6.length):D0.spesaMese;
  const incM=r2((sal.avgPaid||0)+D0.invciv);
  h+=`<section class="stt" aria-label="Entrate medie"><div class="stt-l">Entrate medie al mese ${srcChip(sal.L.some(r=>r.src==='bp')?'bp':'rep')}</div><div class="stt-v num">${bigMoney(incM)}</div>
   <div class="mu sm">Stipendio medio degli ultimi mesi pagati ${eur2(sal.avgPaid)} + pensione INVCIV ${eur2(D0.invciv)}</div></section>
   <div class="duo" style="margin-bottom:10px">${statCard('dark','down','Spesa media',eur2(spAvg),last6.length?`${last6.length} mesi, estratti ${accL()}`:'BancoPosta + carta TR, report')}${statCard('pur','up','Risparmio medio',eur2(ds.v),ds.src==='bp'?`${ds.n} mesi, misurato dagli estratti`:'verso Trade Republic, report')}</div>
   <p class="xs mu" style="margin:0 0 18px;text-align:center">Risparmio misurato ${eur2(ds.v)}/mese · <button class="lnk xs" id="go-sav" data-route="obiettivi-risparmio">Confronta con il simulatore ›</button></p>`;
  /* B1 stipendio */
  const rows=sal.rows.filter(r=>r.due),lastP=sal.lastPay;
  h+=`<section class="card" id="cash-stipendio" tabindex="-1" style="margin-bottom:18px"><div class="ch"><div><h2>Stipendio Galileo</h2><p>Netto accreditato per mese di competenza contro il dovuto</p></div>
    <div class="legend"><span><i class="sq" style="background:var(--s1)"></i>Dovuto</span><span><i class="sq" style="background:var(--pri)"></i>Incassato</span></div></div>
   <div class="kpis">
    <div><span class="mu xs">Ultimo accredito</span><b>${lastP?eur2(lastP.a):'—'}</b><span class="xs mu">${lastP?esc(fmtD(parseISO(lastP.d),{day:'numeric',month:'short',year:'numeric'}))+' · '+esc(ymLabel(lastP.c,true).toLowerCase()):''} ${lastP?srcChip(lastP.src):''}</span></div>
    <div><span class="mu xs">Media ultimi 6 mesi</span><b>${eur2(sal.avg6)}</b><span class="xs mu">mesi non pagati inclusi; solo pagati ${eur2(sal.avgPaid)}</span></div>
    <div><span class="mu xs">Scostamento cumulato</span><b class="${sal.gap<-0.5?'ko':sal.gap>0.5?'ok':''}">${sgn(sal.gap,eur2)}</b><span class="xs mu">incassato − dovuto da luglio 2025 ${srcChip('reg')}</span></div>
   </div>
   <div class="chart" id="ch-sal" style="height:230px;margin-top:8px"></div>
   ${sal.missing.length?`<div class="note ko" style="color:var(--kotx)">${ico('alert',13)} Senza accredito registrato: ${sal.missing.map(r=>esc(ymLabel(r.c,true).toLowerCase())).join(', ')}.</div>`:''}
   <div class="inl"><label class="fl" style="max-width:220px"><span>Dovuto mensile (€)</span><input class="in r" id="inc-dov" data-bind="inc.dov" data-type="eur" data-rr="1" inputmode="decimal" value="${esc(F.n2.format(S.inc.dov))}"></label>
    <p class="note" style="margin:0">${esc(D0.nero['2026-06'])}: dovuto 0 come nel registro. Tredicesima 2025 dovuta 436 €. Fonte accrediti: ${srcChip('rep')} e, se importati, ${srcChip('bp')}.</p></div></section>`;
  /* B3 calendario + E4 giorno di paga */
  const ev=incomeCal(sal);
  h+=`<div class="grid g-2">
   <section class="card" id="cash-calendario" tabindex="-1"><div class="ch"><div><h2>Calendario entrate</h2><p>Stipendio di solito intorno al giorno ${sal.avgDay}, INVCIV il 1° del mese</p></div></div>
    <div class="list">${ev.map(e=>`<div class="li"><span class="av" style="--c:${e.k==='pens'?'var(--ok)':'var(--pri)'}">${ico(e.k==='pens'?'shield':'wallet',20)}</span>
     <span class="ln"><b class="wrap">${esc(e.l)}</b><span class="mu xs">${esc(cap(fmtD(e.d,{weekday:'short',day:'numeric',month:'long'})))}${e.est?' (stimata)':''}</span></span>
     <span class="lv">${e.a!=null?eur2(e.a):'—'}<span class="lv-s">${e.arr?`<span class="chip sm ok">${ico('check',11)} arrivato</span>`:e.late?`<span class="chip sm ko">in ritardo</span>`:`<span class="chip sm">atteso</span>`} ${srcChip(e.src,e.src==='calc'?'Importo stimato dalla media degli ultimi mesi pagati':'')}</span></span></div>`).join('')}</div>
    <div class="note">La tredicesima arriva a dicembre (2025: 23 dicembre). Se dopo il 15 manca lo stipendio del mese precedente compare un avviso.</div></section>
   ${payBox()}</div>`;
  h+=recBox();
  h+=covBox();
  h+=`<div class="grid g-2">${c1Box(ms,mv)}${c2Box(ms)}</div>`;
  h+=`<div class="grid g-2">${c3Box(pl,plOn,mv)}${c6Box(ms)}</div>`;
  h+=`<div class="grid g-2">${subsBox()}${cashBox()}</div>`;
  h+=leaveBox();
  if(hasM)h+=mvBox();
  v.innerHTML=h;
  A.mounts.push(()=>salChart($('#ch-sal'),rows),()=>rateChart($('#ch-rate'),ms));
}
/* copertura dei documenti: sola lettura, l'importazione è in Documenti */
function docCoverage(){const bs=bpStmts(),ts=trStmts(),bu=IMP.buste.filter(b=>b.conf).map(b=>b.id).sort();
  return {bp:bs.length?bs.map(s=>s.al).sort().pop():null,tr:ts.length?ts.map(s=>s.al).sort().pop():null,bu:bu.length?bu[bu.length-1]:null,nbp:bs.length,ntr:ts.length,nbu:bu.length}}
function covBox(){const c=docCoverage();
  return `<section class="card" id="cash-documenti" tabindex="-1" style="margin-bottom:18px"><div class="ch"><div><h2>Documenti che alimentano questa pagina</h2><p>Estratti e buste si importano in Documenti: qui i numeri si aggiornano da soli.</p></div><button class="btn sm pri" id="cov-imp" data-route="documenti-importa">${ico('up',15)} Importa</button></div>
   <div class="kpis"><div><span class="mu xs">Estratti BancoPosta</span><b>${c.bp?'fino al '+esc(fmtDay(c.bp)):'nessuno'}</b><span class="xs mu">${c.nbp} importati${c.bp?'':' · si usano i report'}</span></div>
    <div><span class="mu xs">Estratto Trade Republic</span><b>${c.tr?'fino al '+esc(fmtDay(c.tr)):'nessuno'}</b><span class="xs mu">${c.ntr} importati</span></div>
    <div><span class="mu xs">Buste paga confermate</span><b>${c.bu?esc(ymLabel(c.bu,true)):'nessuna'}</b><span class="xs mu">${c.nbu} confermate · <button class="lnk xs" data-route="cash-riconciliazione">riconciliazione</button></span></div></div></section>`}''')
d.delfn('d1Box','bpBox','bustaBox','leaveMini','trBox')
ids('c1Box','cash-spese');ids('c2Box','cash-protocollo');ids('c3Box','cash-rate');ids('c6Box','cash-risparmio')
ids('subsBox','cash-abbonamenti');ids('cashBox','cash-contante');ids('leaveBox','cash-ferie');ids('payBox','cash-paga')
d.rep('<section class="card" style="margin-top:18px"><div class="ch"><div><h2>Movimenti</h2>','<section class="card" id="cash-movimenti" tabindex="-1" style="margin-top:18px"><div class="ch"><div><h2>Movimenti</h2>')
d.rep('<section class="card" style="margin-bottom:18px" id="rec-card">','<section class="card" style="margin-bottom:18px" id="cash-riconciliazione" tabindex="-1">')
d.rep("Importa gli estratti BancoPosta e Trade Republic in Entrate e spese per riconoscere gli addebiti ricorrenti.","Importa gli estratti BancoPosta e Trade Republic in <button class=\"lnk\" data-route=\"documenti-importa\">Documenti</button> per riconoscere gli addebiti ricorrenti.")
d.rep("Nessuna busta con ferie o permessi: i campi si compilano leggendo la busta (Entrate e spese) o qui sotto.","Nessuna busta con ferie o permessi: i campi si compilano leggendo la busta (<button class=\"lnk\" data-route=\"documenti-importa-busta\">Documenti</button>) o qui sotto.")
# riconciliazione: collegamenti verso Documenti (proprietario dell'importazione)
d.rep('''<button class="lnk" data-act="godocs">Importala in Documenti</button>''','''<button class="lnk" data-route="documenti-importa-busta">Importala in Documenti</button>''')
d.rep('''<button class="lnk" data-act="godocs">Importa l'estratto</button>''','''<button class="lnk" data-route="documenti-importa-bp">Importa l'estratto</button>''')
d.rep('''<button class="btn sm" data-act="godocs">Vai a Documenti</button>''','''<button class="btn sm" data-route="documenti-importa-bp">Importa in Documenti</button>''')
d.rep("  godocs:()=>{if(A.tab!=='cash')go('cash');const d=$('#docs-sec');if(d)d.scrollIntoView({block:'start'})}\n","")
d.rep("docP=b&&A.docs&&A.docs.bu&&A.docs.bu.find(f=>f.rel===b.rel);","docP=b&&docFile(b.rel);")
d.rep("bopen:async b=>{const r=reconRow(b.dataset.p),f=r.b&&A.docs&&A.docs.bu&&A.docs.bu.find(x=>x.rel===r.b.rel);","bopen:async b=>{const r=reconRow(b.dataset.p),f=r.b&&docFile(r.b.rel);")
# ---------------- INVESTIMENTI (Mercati + PAC) ----------------
d.rep("function vMkt(v){",r'''function vInv(v){
  const seg=A.invSeg==='pac'?'pac':'mkt';(seg==='pac'?vPac:vMkt)(v);
  const pill=`<div class="tg seg-inv"><div class="pill" role="group" aria-label="Investimenti"><button id="seg-mkt" data-route="mercati" aria-pressed="${seg==='mkt'}">${ico('mkt',15)} Mercati</button><button id="seg-pac" data-route="pac" aria-pressed="${seg==='pac'}">${ico('pac',15)} Piano di accumulo</button></div></div>`;
  const hd=v.querySelector(':scope>.phd');if(hd)hd.insertAdjacentHTML('afterend',pill+Alert.banner('inv'));
}
function vMkt(v){''')
d.rep("let h=pageHead('Mercati e trigger','Prezzi, massimi a 52 settimane e regola del giorno 15',act);","let h=pageHead('Investimenti','Mercati: prezzi, massimi a 52 settimane e drawdown dei tre ETF del PAC',act);")
d.rep('''${A.mode==='off'?`<button class="btn" id="cf-open-mkt" data-act="cfgopen" aria-haspopup="dialog">Configura automazioni</button>`:''}</div>`;''','''<button class="btn" id="cf-open-mkt" data-route="impostazioni-permessi" aria-haspopup="dialog">${A.mode==='off'?'Configura automazioni':'Come attivarle'}</button></div>`;''')
d.rep('''  h+=`<div class="grid g-2"><section class="card" id="trig-box">${trigBox(tr)}</section><section class="card">${budgetBox(tr)}</section></div>`;
  v.innerHTML=h;
  A.mounts.push(()=>ETF_KEYS.forEach(k=>sparkChart(k)));''','''  h+=`<section class="card" style="margin-top:18px"><div class="ch" style="margin:0"><div><h2>Regola del giorno 15</h2><p>${tr.active?'Trigger attivo su '+esc(S.etfs[tr.top.k].short)+': +'+eur0(tr.amount)+' al versamento del 16.':'Nessun trigger. Budget extra residuo '+eur2(tr.res)+'.'} La regola e la registrazione dell'extra sono nel piano di accumulo.</p></div><button class="btn sm" id="mkt-trig" data-route="pac-trigger">Apri nel PAC</button></div></section>`;
  v.innerHTML=h;
  A.mounts.push(()=>ETF_KEYS.forEach(k=>sparkChart(k)));''')
d.rep('''  return `<section class="card etf" style="--ec:${ECOL[k]}" aria-labelledby="etf-${k}">''','''  const qa=S.assets.find(a=>a.etf===k)||S.assets.find(a=>a.isin&&a.isin===e.isin),q=qtyOf(k);
  return `<section class="card etf" id="mercati-${k}" tabindex="-1" style="--ec:${ECOL[k]}" aria-labelledby="etf-${k}">''')
d.rep('''   <div class="etf-st">${status}</div>''','''   <div class="etf-st">${dd!=null&&dd<=-15?`<button class="chip-b" data-route="pac-trigger" aria-label="Regola del 15 nel PAC">${status}</button>`:status}</div>''')
d.rep('''     <label class="fl"><span>Quote possedute</span><input class="in r" id="mq-${k}" inputmode="decimal" data-bind="etfs.${k}.qty" data-type="qty" value="${qtyOf(k).v?esc(String(qtyOf(k).v).replace('.',',')):''}" placeholder="0"></label>
   </div>''','''     <div class="fl"><span>Quote possedute</span><div class="ro"><b>${qn?esc(String(qn).replace('.',',')):'—'}</b>${q.cur?fc(q.cur,{sm:true}):''}</div></div>
   </div>
   <button class="lnk xs" id="mq-${k}" data-route="${qa?voceRoute(qa.id):'fonti-voci'}">Quote e valore in Fonti ›</button>''')
d.rep("let h=pageHead('Piano di accumulo','Tredici rate il 16 di ogni mese su Trade Republic, da dicembre 2026 a dicembre 2027.',act);","let h=pageHead('Investimenti','Piano di accumulo: tredici rate il 16 di ogni mese su Trade Republic, da dicembre 2026 a dicembre 2027.',act);")
d.rep('''  h+=`<section class="card" style="margin-bottom:16px"><div class="ch"><div><h2>Calendario delle rate</h2>''','''  h+=`<section class="card" id="pac-calendario" tabindex="-1" style="margin-bottom:16px"><div class="ch"><div><h2>Calendario delle rate</h2>''')
d.rep('''    ${rows}</div></section>`;
  // checklist + residuo''','''    ${rows}</div></section>`;
  h+=`<div class="grid g-2"><section class="card" id="pac-trigger" tabindex="-1">${trigBox(tr)}</section><section class="card" id="pac-budget" tabindex="-1">${budgetBox(tr)}</section></div>`;
  // checklist + residuo''')
d.rep('''   <section class="card"><div class="ch"><div><h2>Checklist operativa</h2>''','''   <section class="card" id="pac-checklist" tabindex="-1"><div class="ch"><div><h2>Checklist operativa</h2>''')
d.rep("  {id:'c7',t:'Imposta le rate finali: 333 / 467 / 200 €',s:'Entro il 15 dicembre 2027'},\n  {id:'c8',t:'Porta il fondo di emergenza a 10.000 €',s:'Riserva separata dal saldo e dagli investimenti'}\n","  {id:'c7',t:'Imposta le rate finali: 333 / 467 / 200 €',s:'Entro il 15 dicembre 2027'}\n")
d.rep("{id:'c3',t:'Ogni 15 del mese controlla il drawdown',s:'Scheda Mercati: soglia −15% dal massimo a 52 settimane'}","{id:'c3',t:'Ogni 15 del mese controlla il drawdown',s:'Investimenti › Mercati: soglia −15% dal massimo a 52 settimane'}")
d.rep('''   <div class="xs mu">${Math.floor(res/200)} attivazioni da 200 € disponibili${res%200>0.004?' + '+eur2(res%200):''}</div>''','''   <div class="xs mu">${Math.floor(res/200)} attivazioni da 200 € disponibili${res%200>0.004?' + '+eur2(res%200):''}</div>
   <label class="fl" style="max-width:220px;margin-top:10px"><span>Budget opportunistico (€)</span><input class="in r" id="p-bud" data-bind="budget" data-type="eur" data-rr="1" inputmode="decimal" value="${esc(F.n2.format(S.budget))}"></label>''')
d.rep('''  if(k&&A.tab==='mkt'){const dd=$('#dd-'+k);if(dd)dd.innerHTML=ddBlock(k);const tb=$('#trig-box');if(tb)tb.innerHTML=trigBox(triggerState())}''','''  if(k&&A.tab==='inv'){const dd=$('#dd-'+k);if(dd)dd.innerHTML=ddBlock(k)}''')
# ---------------- OBIETTIVI ----------------
d.fn('vGoal',r'''function vGoal(v){
  const T=totals(),pr=projectAll(),G=goalStatus(T,pr);
  let h=pageHead('Obiettivi','Fondo di emergenza e PAC entro il 2027, '+eur0(S.goal)+' di patrimonio senza scadenza, fondo auto e simulatore');
  h+=Alert.banner('goal');
  const stChip=(ok,txt)=>`<span class="chip ${ok?'ok':'wa'}">${ok?ico('check',12):ico('alert',12)} ${esc(txt)}</span>`;
  const bar=(p,col,lbl,mk)=>`<div class="bar lg" style="margin:10px 0" role="progressbar" aria-label="${esc(lbl)}" aria-valuemin="0" aria-valuemax="100" aria-valuenow="${p.toFixed(0)}"><i style="width:${clamp(p,0,100)}%;background:${col}"></i>${mk!=null?`<span class="mk" style="left:${clamp(mk,0,100)}%" title="Dove dovresti essere oggi"></span>`:''}</div>`;
  h+=`<div class="grid g-2">
   <section class="card" id="obiettivi-emergenza" tabindex="-1"><div class="ch"><div><h2>Fondo di emergenza</h2><p>Entro il 31/12/2027 · riserva separata dal saldo e dagli investimenti</p></div>${stChip(G.eOk,G.eSt)}</div>
    <div class="gl-v"><b class="num" style="font-size:28px">${eur2(G.eme)}</b><span class="mu"> su ${eur0(G.thr)}</span></div>
    ${bar(G.thr>0?G.eme/G.thr*100:100,'var(--c-eme)','Fondo di emergenza',G.thr>0&&G.eMiss>0?G.eExp/G.thr*100:null)}
    <p class="sm">${G.eMiss>0?'Mancano '+eur2(G.eMiss)+', circa '+eur0(G.eMiss/G.mLeft)+' al mese fino a fine 2027.':'Soglia raggiunta.'}</p>
    <label class="fl" style="max-width:240px;margin-top:10px"><span>Soglia del fondo (€)</span><input class="in r" id="p-thr" data-bind="cashTarget" data-type="eur" data-rr="1" inputmode="decimal" value="${esc(F.n2.format(S.cashTarget))}"></label>
    <div class="note">Il valore viene dalle voci «Fondo di emergenza» in <button class="lnk" data-route="fonti-categoria-eme">Fonti dei dati</button>.</div></section>
   <section class="card" id="obiettivi-pac" tabindex="-1"><div class="ch"><div><h2>${eur0(PAC_TARGET)} investiti nel PAC</h2><p>Entro il 31/12/2027 · rate + pregresso + extra</p></div>${stChip(G.pOk,G.pSt)}</div>
    <div class="gl-v"><b class="num" style="font-size:28px">${eur2(G.ps.vers)}</b><span class="mu"> versati</span></div>
    ${bar(G.ps.vers/PAC_TARGET*100,'var(--s1)','PAC verso '+eur0(PAC_TARGET),G.due/PAC_TARGET*100)}
    <p class="sm">Mancano ${eur2(G.pMiss)}. Da calendario oggi ${eur0(G.due)}.</p>
    <div class="btns"><button class="btn sm" id="go-pac" data-route="pac">Apri il piano di accumulo</button></div></section></div>`;
  const slider=s=>`<div class="sl"><div class="sl-h"><label for="sl-${s.k}">${s.l}</label><output id="o-${s.k}" for="sl-${s.k}">${s.f(S[s.k])}</output></div>
   <input type="range" id="sl-${s.k}" data-sl="${s.k}" min="${s.min}" max="${s.max}" step="${s.st}" value="${S[s.k]}" style="--p:${slP(S[s.k],s)}"><div class="sl-s"><span>${s.fm(s.min)}</span><span>${s.fm(s.max)}</span></div></div>`;
  const cf=carFund();
  h+=`<div class="grid g-12">
   <section class="card" id="obiettivi-simulatore" tabindex="-1"><div class="ch"><div><h2>Simulatore</h2><p>Le modifiche si salvano da sole</p></div></div>
    ${slider(SL[0])}${slider(SL[1])}${slider(SL[2])}
    <label class="sw" style="margin:4px 0 12px"><input type="checkbox" id="p-cre" data-bind="goalCre" data-type="bool" data-rr="1" ${S.goalCre?'checked':''}><span>Conta i crediti nell'obiettivo</span></label>
    <div class="well"><b class="sm">Auto</b> <span class="sm">${cf.on?eur0(S.car)+' in contanti a '+esc(fmtD(cf.due,{month:'long',year:'numeric'})):'esclusa dalla proiezione'}</span> · <button class="lnk sm" data-route="obiettivi-auto">Modifica ›</button></div>
    <div class="note">Rendimento costante, interesse composto mensile, nessuna tassa né inflazione. Scenari: pessimista e ottimista a −2 e +2 punti dal rendimento base. È una stima, non una previsione.</div></section>
   <section class="card" id="obiettivi-finale" tabindex="-1"><div class="ch"><div><h2>${eur0(S.goal)} di patrimonio</h2><p id="proj-sub"></p></div>${stChip(G.fOk,G.fSt)}
    <div class="legend"><span><i style="background:var(--pri)"></i>Base</span><span><i style="background:var(--ok)"></i>Ottimista</span><span><i style="background:var(--ko)"></i>Pessimista</span></div></div>
    <div class="chart" id="ch-proj" style="height:420px"></div></section></div>
   <div class="grid g-3" id="goal-res"></div>
   <div class="grid g-2">${carBox()}${savePanel()}</div>`;
  v.innerHTML=h;
  A.mounts.push(paintGoal);
}
/* D1: risparmio misurato contro simulatore — un solo pannello (prima d1Box in Entrate e d1Mini qui) */
function savePanel(){
  const ds=measuredSaving(),man=S.saving,diff=r2(ds.v-man);
  const keep=S.saving;S.saving=ds.v;const r=simulate(S.ret,600);S.saving=keep;const b=simulate(S.ret,600);
  const dTxt=x=>x.hit>=0?cap(fmtD(addM(x.hit),{month:'long',year:'numeric'})):'non raggiunto';
  const dm=r.hit>=0&&b.hit>=0?r.hit-b.hit:null;
  return `<section class="card" id="obiettivi-risparmio" tabindex="-1"><div class="ch"><div><h2>Risparmio misurato</h2><p>Dagli estratti contro il valore del simulatore</p></div></div>
   <div class="kv"><span>Misurato ${srcChip(ds.src)}</span><b>${eur2(ds.v)}/mese</b></div>
   <div class="kv"><span>Nel simulatore ${srcChip('man')}</span><b>${eur2(man)}/mese</b></div>
   <div class="kv"><span>Differenza</span><b class="${diff<-0.5?'ko':diff>0.5?'ok':''}">${sgn(diff,eur2)}/mese</b></div>
   <div class="kv"><span>Obiettivo ${eur0(S.goal)} col misurato</span><b>${esc(dTxt(r))}${dm?` <span class="chip sm ${dm>0?'wa':'ok'}">${dm>0?'+':'−'}${Math.abs(dm)} mesi</span>`:''}</b></div>
   <div class="note" style="margin-top:6px">${esc(cap(ds.note))}. Con il valore del simulatore: ${esc(dTxt(b))}.</div>
   <div class="btns"><button class="btn sm pri" id="usemeas" data-act="usemeas">${ico('check',15)} Usa il valore misurato</button><button class="btn sm" data-route="cash-risparmio">Dettaglio in Entrate e spese</button></div></section>`;
}''')
d.delfn('d1Mini')
d.rep("    if(k==='goal'){const h1=$('.phd h1');if(h1)h1.textContent='Obiettivo '+eur0(S.goal)}}","}")
d.rep("  if(k==='carOn'){S.carOn=el.checked;const c=$('#sl-car');if(c)c.disabled=!S.carOn}\n  else{","  {")
d.rep("    if(el.dataset.sl==='carOn'){onSlider(el);return}\n","")
# fondo auto: un solo pannello, carFund rispetta carOn
d.fn('carFund',r'''function carFund(){
  const on=S.carOn!==false,ids=new Set(S.carIds||[]),A2=S.assets.filter(a=>a.cat!=='eme'&&ids.has(a.id));
  const cov=r2(A2.reduce((a,x)=>a+num(x.v),0)),goal=num(S.car),miss=on?Math.max(0,r2(goal-cov)):0;
  const p=String(S.carDate).split('-').map(Number),due=new Date(p[0],(p[1]||11)-1,1),months=Math.max(0,monthsTo(due));
  return {on,goal,cov,miss,months,perM:on?(months>0?r2(miss/months):miss):0,due,items:A2,pct:goal>0?Math.min(100,cov/goal*100):0,res:D0.prot.auto};
}''')
a,b=d.span('carBox');blk=d.t[a:b]
blk=blk.replace('<section class="card"><div class="ch"><div><h2>Fondo auto</h2><p>Auto in contanti, senza toccare il fondo di emergenza</p></div><span class="chip ${c.miss<=0?\'ok\':\'\'}">${pct(c.pct,0)}</span></div>',
 '<section class="card" id="obiettivi-auto" tabindex="-1"><div class="ch"><div><h2>Fondo auto</h2><p>Auto in contanti, senza toccare il fondo di emergenza</p></div><span class="chip ${!c.on?\'\':c.miss<=0?\'ok\':\'\'}">${c.on?pct(c.pct,0):\'esclusa\'}</span></div>\n   <label class="sw" style="margin-bottom:12px"><input type="checkbox" id="car-on" data-bind="carOn" data-type="bool" data-rr="1" ${c.on?\'checked\':\'\'}><span>Acquisto auto incluso (proiezione e fondo)</span></label>\n   ${c.on?\'\':`<div class="msg info">${ico(\'info\',15)}<span>Auto esclusa: la proiezione non la sottrae e il fondo auto non chiede accantonamenti.</span></div>`}')
blk=blk.replace("Importo e data sono gli stessi usati dal simulatore (Obiettivo).","Importo, data e inclusione sono gli stessi usati dal simulatore.")
d.t=d.t[:a]+blk+d.t[b:]
d.rep('''function rpSecCar(){
  const c=carFund();
  return [''','''function rpSecCar(){
  const c=carFund();
  if(!c.on)return [{k:'p',t:'Auto esclusa dal simulatore: il fondo auto non è conteggiato.'},{k:'kv',rows:[['Obiettivo (non attivo)',eur0(c.goal),'man','entro '+fmtD(c.due,{month:'long',year:'numeric'})]]}];
  return [''')
d.save()
