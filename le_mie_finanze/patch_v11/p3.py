from lib import Doc
d=Doc()
d.rep("""    if(!A.route){applyView(parseRoute(r.base),{});A.route=r.base}   // aperto da URL: sotto c'è la vista di base
    ovCloseAll();""","""    if(!A.route){applyView(parseRoute(r.base),{});A.route=r.base}   // aperto da URL: sotto c'è la vista di base
    if(A.ovOpen&&location.hash==='#'+A.ovRoute)ctx=Object.assign({},ctx,{replace:true});   // da un pannello a un altro: niente voce in più nella cronologia
    ovCloseAll();""")
d.rep("""  ovCloseAll();
  applyView(r,ctx);A.route=r.h;""","""  if(A.ovOpen&&location.hash==='#'+A.ovRoute)ctx=Object.assign({},ctx,{replace:true});
  ovCloseAll();
  applyView(r,ctx);A.route=r.h;""")
# ---------------- PANORAMICA ----------------
d.fn('vHome',r'''function vHome(v){
  const T=totals(),prev=prevSnap(),tr=triggerState(),np=nextPac(),pr=projectAll(),now=new Date(),nAl=Alert.count(),G=goalStatus(T,pr);
  let delta;
  if(prev){const d=T.tot-prev.t,p=prev.t?d/prev.t*100:0;
    delta=`<span class="${d>0.004?'ok':d<-0.004?'ko':''}"><b>${sgn(d,eur2)}</b> (${sgn(p,x=>F.n1.format(x)+'%')})</span> rispetto al ${esc(fmtD(parseISO(prev.d),{day:'numeric',month:'long'}))}`}
  else delta='Primo rilevamento oggi. Da domani vedrai la variazione.';
  // header viola: avatar (menu), tema (scorciatoia di Impostazioni › Aspetto), campanella (Avvisi)
  let h=`<div class="phd home"><div class="phd-top"><button class="avatar" id="avatar" data-route="menu" aria-haspopup="dialog" aria-label="Menu: documenti, fonti, avvisi, chiedi ai tuoi dati, impostazioni" title="Menu">F</button>
     <div class="hi"><b>Ciao Francesco</b><span>${esc(cap(now.toLocaleDateString('it-IT',{weekday:'long',day:'numeric',month:'long'})))}</span></div>
     <button class="hbtn" id="thm" data-act="theme" aria-label="Tema">${ico('auto',22)}</button>
     <button class="hbtn" id="bell" data-route="avvisi" aria-label="${nAl?'Avvisi: '+nAl+' aperti':'Avvisi: nessuno aperto'}" title="Avvisi">${ico('bell',22)}${nAl?'<span class="hdot"></span>':''}</button></div>
    <section class="bal" aria-labelledby="h-tot"><div class="bal-l" id="h-tot">Patrimonio disponibile</div>
     <div class="bal-v num" aria-label="${esc(eur2(T.tot))}">${bigMoney(T.tot)}</div><div class="bal-d">${delta}</div>${HSTAT}</section></div>`;
  // azioni rapide: scorciatoie registrate verso il proprietario
  h+=`<nav class="qa" aria-label="Azioni rapide">${SHORTCUTS.map(s=>`<button id="qa-${s.id}" ${s.route?`data-route="${s.route()}"`:''} ${s.then?`data-then="${s.then}"`:''} ${s.act?`data-act="${s.act}"`:''}>${ico(s.icon,30)}<span>${s.label}</span></button>`).join('')}</nav>`;
  // griglia: i quattro conti + ETF + tutte le voci → Fonti (proprietario dei valori) e Mercati
  const thr=S.cashTarget,eme=T.eme,eMiss=Math.max(0,thr-eme),invN=S.assets.filter(a=>a.cat==='inv').length;
  const tile=(r,icon,c,l,val,sub,cls,aria)=>`<button class="tile" data-route="${r}" style="--c:${c}" aria-label="${esc(aria)}"><span class="tb">${ico(icon,28)}</span><span class="tl">${l}</span>${val?`<span class="tv">${val}</span>`:''}${sub?`<span class="ts ${cls||''}">${sub}</span>`:''}</button>`;
  const ddT=k=>{const dd=effDD(k);return dd==null?'—':sgn(dd,x=>F.n1.format(x)+'%')};
  h+=`<div class="sec" style="margin-top:4px"><h2>I tuoi conti</h2><button class="lnk" data-route="fonti-voci">Voci e fonti</button></div>
  <div class="tiles">
   ${tile('fonti-categoria-eme','tShield','var(--c-eme)','Emergenza',eurS(eme),eMiss>0?'−'+eurS(eMiss)+' alla soglia':'Soglia ok',eMiss>0?'wa':'ok',`Fondo di emergenza ${eurS(eme)}. ${eMiss>0?'Mancano '+eurS(eMiss)+' per la soglia di '+eur0(thr):'Soglia di '+eur0(thr)+' raggiunta'}. Apri le voci in Fonti.`)}
   ${tile('fonti-categoria-sal','tWallet','var(--c-sal)','Saldo',eurS(T.sal),'Pianificazione in arrivo','',`Saldo ${eurS(T.sal)}. Pianificazione in arrivo: la destinazione si decide dopo gli investimenti.`)}
   ${tile('fonti-categoria-inv','tInv','var(--c-inv)','Investimenti',eurS(T.inv),'In programmazione','ok',`Investimenti ${eurS(T.inv)}, ${invN} ${invN===1?'voce':'voci'}. In programmazione ora: PAC su tre ETF dal 16 dicembre.`)}
   ${tile('fonti-categoria-cre','tCred','var(--c-cre)','Crediti',eurS(T.cre),S.goalCre?'Nell\'obiettivo':'Tenuti a parte','',`Crediti ${eurS(T.cre)}: somme prestate, ${S.goalCre?'contano':'non contano'} per l'obiettivo.`)}
   ${ETF_KEYS.map(k=>{const dd=effDD(k);return tile('mercati-'+k,EICO[k],ECOL[k],esc(S.etfs[k].short),ddT(k),'peso '+S.etfs[k].w+'%',dd!=null&&dd<=-15?'ko':'',`${S.etfs[k].name}: ${dd==null?'drawdown non disponibile':'a '+ddT(k)+' dal massimo a 52 settimane'}, peso target ${S.etfs[k].w}%. Apri Mercati.`)}).join('')}
   ${tile('fonti-voci','tGrid','var(--pri)','Tutte le voci',visibleAssets().length+' voci','','','Tutte le voci del patrimonio: apri Fonti dei dati')}
  </div>`;
  h+=`<div style="margin-top:26px">${chgBox()}${relBox(false)}${todoBox()}</div>`;
  // strada verso l'obiettivo
  h+=`<section class="card" style="margin-top:18px" aria-labelledby="rd-h"><div class="ch"><div><h2 id="rd-h">La strada verso ${eur0(S.goal)}</h2><p>${esc(pct(goalPct(T)))} del percorso, traguardi al 25, 50 e 75%</p></div><span class="chip ac">${pr.base.hit>=0?esc(cap(fmtD(pr.base.date,{month:'short',year:'numeric'}))):'—'}</span></div>
    <div class="road" id="road"></div>${roadNotes(T,pr)}</section>`;
  h+=goalsHtml(T,pr,G);
  // card scure/viola: prossimo versamento e regola del 15 (sola lettura, rimandano al PAC)
  const d15=next15();
  h+=`<div class="sec"><h2>In programma</h2><button class="lnk" data-route="pac">Vedi il PAC</button></div>
  <div class="promos">
   <section class="promo" aria-labelledby="pm1">${DECO}<h3 class="pt" id="pm1">Prossimo versamento PAC</h3><div class="ps">Trade Republic, il 16 del mese</div>${nextPacHtml(np,tr)}</section>
   <section class="promo pur" aria-labelledby="pm2"><h3 class="pt" id="pm2">${tr.active?'Trigger attivo su '+esc(S.etfs[tr.top.k].short):'Regola del giorno 15'}</h3>
    <div class="ps">Prossimo controllo: ${esc(fmtD(d15,{weekday:'long',day:'numeric',month:'long'}))}</div>
    <div class="pr3">${ETF_KEYS.map(k=>{const dd=effDD(k);return `<div><span>${esc(S.etfs[k].short)}</span><b class="${dd!=null&&dd<=-15?'ko':''}">${dd==null?'—':sgn(dd,x=>F.n1.format(x)+'%')}</b></div>`}).join('')}
     <div><span>Budget extra residuo</span><b>${eur2(tr.res)}</b></div></div>
    <button class="btn wh sm" data-route="pac-trigger">${tr.active?'Vedi il trigger':'Regola del 15'}</button></section>
  </div>`;
  h+=`<div class="sec"><h2>Statistiche</h2></div>
  <div class="duo" style="margin-bottom:18px">${statCard('dark','down','Investito',eurS(T.inv),'ETF e azioni')}${statCard('pur','up','Liquidità',eurS(T.liq),'Emergenza + saldo')}</div>`;
  const items=CAT_KEYS.map(k=>({k,l:CATS[k].l,v:T[k],c:CATS[k].c})).filter(x=>x.v>0);
  h+=`<div class="grid g-21">
   <section class="card"><div class="ch"><div><h2>Andamento del patrimonio</h2><p>${A.hist.length?'Dallo storico nella cartella Finanza e da questo dispositivo.':'Un punto al giorno, salvato quando apri l\'app.'}</p></div>
    <div class="legend"><span><i style="background:var(--pri)"></i>Totale</span><span><i style="background:var(--s1)"></i>Investimenti</span></div></div>
    <div class="chart" id="ch-hist" style="height:230px"></div></section>
   <section class="card"><div class="ch"><div><h2>Ripartizione</h2><p>Per categoria</p></div></div>
    <div class="donut-w">${donut(items,150,20)}<div class="dleg list">${items.map(it=>`<button class="li" data-route="fonti-categoria-${it.k}"><span class="cd" style="background:${it.c}"></span><span class="ln"><b>${esc(it.l)}</b><span class="mu xs">${pct(it.v/T.tot*100)}</span></span><span class="lv">${eurS(it.v)}</span></button>`).join('')}</div></div></section></div>`;
  v.innerHTML=h;
  A.mounts.push(()=>drawRoad($('#road'),T,pr),()=>histChart($('#ch-hist')),()=>{const d=$('.donut');if(!d)return;$$('.sg',d).forEach(s=>{const it=items[+s.dataset.i];
    s.addEventListener('pointermove',e=>tipShow(tipRows(esc(it.l),[['Valore',eur2(it.v),it.c],['Quota',pct(it.v/T.tot*100)]]),e.clientX,e.clientY));s.addEventListener('pointerleave',tipHide)})});
}
/* azioni rapide della Panoramica: ognuna chiama una route o un'API pubblica, mai una logica locale */
const SHORTCUTS=[
  {id:'imp',label:'Importa',icon:'up',route:()=>'documenti-importa'},
  {id:'rata',label:'Segna rata',icon:'qRata',route:()=>{const np=nextPac();return np?'pac-rata-'+np.i:'pac-calendario'}},
  {id:'val',label:'Aggiorna valori',icon:'qPrice',route:()=>A.ready?'mercati':'fonti-aggiorna',then:'qavalues'},
  {id:'rep',label:'Report',icon:'file',route:()=>'report-completo'}
];''')
d.fn('goalsHtml',r'''/* Obiettivi in Panoramica: solo disegno, i numeri vengono da goalStatus() (lo stesso del report) */
function goalsHtml(T,pr,G){
  G=G||goalStatus(T,pr);const b=G.b,gp=goalPct(T);
  const stChip=(ok,txt)=>`<span class="chip ${ok?'ok':'wa'}">${ok?ico('check',12):ico('alert',12)} ${txt}</span>`;
  const bar=(p,col,lbl,mk)=>`<div class="bar lg" role="progressbar" aria-label="${esc(lbl)}" aria-valuemin="0" aria-valuemax="100" aria-valuenow="${p.toFixed(0)}"><i style="width:${clamp(p,0,100)}%;background:${col}"></i>${mk!=null?`<span class="mk" style="left:${clamp(mk,0,100)}%" title="Dove dovresti essere oggi secondo il calendario"></span>`:''}</div>`;
  return `<div class="sec"><h2>Obiettivi</h2><button class="lnk" data-route="obiettivi">Apri Obiettivi</button><p>Due per il 2027, uno finale senza scadenza.</p></div>
  <div class="goals">
   <section class="card gy" aria-label="Obiettivi entro il 31 dicembre 2027">
    <div class="gi"><div class="gl-h"><h3>Fondo di emergenza</h3><span class="mu sm">entro il 31/12/2027</span></div>
     <div class="gl-v"><b>${eurS(G.eme)}</b><span class="mu">su ${eur0(G.thr)}</span></div>
     ${bar(G.thr>0?G.eme/G.thr*100:100,'var(--c-eme)','Fondo di emergenza',G.thr>0&&G.eMiss>0?G.eExp/G.thr*100:null)}
     <div class="gl-f"><span>${G.eMiss>0?'Mancano '+eurS(G.eMiss)+', circa '+eur0(G.eMiss/G.mLeft)+' al mese':'Soglia raggiunta'}</span>${stChip(G.eOk,G.eSt)}</div></div>
    <div class="gi"><div class="gl-h"><h3>${eur0(PAC_TARGET)} investiti nel PAC</h3><span class="mu sm">entro il 31/12/2027</span></div>
     <div class="gl-v"><b>${eur2(G.ps.vers)}</b><span class="mu">versati</span></div>
     ${bar(G.ps.vers/PAC_TARGET*100,'var(--s1)','PAC verso '+eur0(PAC_TARGET),G.due/PAC_TARGET*100)}
     <div class="gl-f"><span>Mancano ${eur2(G.pMiss)}. Da calendario oggi ${eur0(G.due)}</span>${stChip(G.pOk,G.pSt)}</div></div>
   </section>
   <section class="card fin" aria-labelledby="g3"><div class="gl-h"><h3 id="g3">${eur0(S.goal)} di patrimonio</h3><span class="chip ac">prima è, meglio è</span></div>
    <div><div class="fd">${b.hit>=0?esc(cap(fmtD(b.date,{month:'long',year:'numeric'}))):'Non stimabile'}</div><div class="mu" style="margin-top:4px">${b.hit>=0?'Data stimata, a '+esc(ageStr(b.date))+'. Con '+eur0(S.saving)+' al mese e il '+F.n1.format(S.ret)+'% annuo.':'Con questi parametri l\'obiettivo non si raggiunge.'}</div></div>
    ${bar(gp,'var(--pri)','Obiettivo finale')}
    <div class="gl-f"><span>Mancano ${eur0(G.gMiss)} (${pct(gp)} fatto)</span>${stChip(G.fOk,G.fSt)}</div>
    ${G.adv.length?`<div class="well" style="margin-top:4px"><b class="sm">Cosa la anticipa</b><ul>${G.adv.map(a=>`<li>${esc(a.l)}: <b>${a.n} ${a.n===1?'mese':'mesi'} prima</b></li>`).join('')}</ul></div>`:''}
    <button class="btn sm ghost" data-route="obiettivi-simulatore" style="align-self:flex-start;padding-left:0">Prova il simulatore</button></section>
  </div>`;
}''')
# Goal.status unico (sostituisce la logica copiata in goalsHtml e rpGoalsCalc)
d.fn('rpGoalsCalc',r'''/* v11: stato degli obiettivi, una sola funzione per Panoramica, Obiettivi e report */
function goalStatus(T,pr){
  T=T||totals();pr=pr||projectAll();
  const t=today0(),ps=pacStats(),thr=S.cashTarget,eme=T.eme,eMiss=Math.max(0,thr-eme),es=S.emeStart,s0=parseISO(es.d);
  const fr=clamp((t-s0)/(YEAR_END-s0),0,1),eExp=es.v+(thr-es.v)*fr,mLeft=Math.max(1,monthsTo(YEAR_END));
  const due=S.pre+PLAN.reduce((a,r)=>a+(parseISO(r.d)<=t?rowTot(r):0),0),pMiss=Math.max(0,PAC_TARGET-ps.vers),lateN=PLAN.filter((r,i)=>parseISO(r.d)<t&&!S.done[i]).length;
  const b=pr.base,gMiss=Math.max(0,S.goal-T.base),adv=[];
  if(b.hit>=0){const tryS=(fn,l)=>{const keep={saving:S.saving,ret:S.ret,car:S.car};fn();const r=simulate(S.ret,600);Object.assign(S,keep);if(r.hit>=0&&r.hit<b.hit)adv.push({l,n:b.hit-r.hit})};
    tryS(()=>{S.saving+=100},'Risparmiare 100 € in più al mese');tryS(()=>{S.ret+=1},'Un punto di rendimento in più');
    if(carIdx()>0)tryS(()=>{S.car-=5000},`Un'auto da ${eur0(Math.max(0,S.car-5000))} invece di ${eur0(S.car)}`)}
  const eOk=eMiss<=0||eme+0.5>=eExp,pOk=pMiss<=0||(ps.vers+0.5>=due&&!lateN),fOk=gMiss<=0||(b.hit>=0&&b.by35);
  return {ps,thr,eme,eMiss,eExp,mLeft,due,pMiss,lateN,b,gMiss,adv,eOk,pOk,fOk,
    eSt:eMiss<=0?'Raggiunto':eme+0.5>=eExp?'In linea':'In ritardo',
    pSt:pMiss<=0?'Raggiunto':ps.vers+0.5>=due&&!lateN?'In linea':lateN?`In ritardo, ${lateN} ${lateN===1?'rata da segnare':'rate da segnare'}`:'In ritardo',
    fSt:gMiss<=0?'Raggiunto':b.hit<0?'Non raggiunto con questi parametri':b.by35?'Prima dei 35 anni':'Dopo i 35 anni'};
}''')
d.rep("function rpSecObj(x){\n  const g=rpGoalsCalc(x.T,x.pr),b=g.b;","function rpSecObj(x){\n  const g=goalStatus(x.T,x.pr),b=g.b;")
d.rep("...(g.adv.length?[{k:'h3',t:'Cosa anticipa la data'},{k:'ul',items:g.adv}]:[])];","...(g.adv.length?[{k:'h3',t:'Cosa anticipa la data'},{k:'ul',items:g.adv.map(a=>`${a.l}: ${a.n} ${a.n===1?'mese':'mesi'} prima`)}]:[])];")
d.delfn('lateBanner')
d.save()
