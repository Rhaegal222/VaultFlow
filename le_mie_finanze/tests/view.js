/* =====================================================================
   23. VISTA: ENTRATE E SPESE
   ===================================================================== */
const dot=lv=>`<span class="sem ${lv}" aria-hidden="true"></span>`;
const lvTxt={ok:'nel budget',wa:'oltre il budget fino al 20%',ko:'oltre il budget di più del 20%',mu:'n.d.'};
function vCash(v){
  const sal=salary(),late=salaryLate(),ms=monthStats(),mv=movs(),hasM=mv.length>0,ds=measuredSaving(),end=IMP.stmts.length?IMP.stmts[IMP.stmts.length-1].al:'';
  const pl=hasM?BP.plans(mv,m=>m.cat,end):[],plOn=pl.filter(p=>p.st==='in corso'),plNew=pl.filter(p=>end&&daysBetween(parseISO(p.first),parseISO(end))<=30&&p.st!=='conclusa');
  let h=pageHead('Entrate e spese','Stipendio, spese e protocollo del mese. Ogni numero indica la sua fonte: busta, estratto, report, manuale o AI ⚠️.');
  const last6=ms.slice(-6),spAvg=last6.length?r2(last6.reduce((a,o)=>a+o.out,0)/last6.length):D0.spesaMese;
  const incM=r2((sal.avgPaid||0)+D0.invciv);
  h+=`<section class="stt" aria-label="Entrate medie"><div class="stt-l">Entrate medie al mese ${srcChip(sal.L.some(r=>r.src==='bp')?'bp':'rep')}</div><div class="stt-v num">${bigMoney(incM)}</div>
   <div class="mu sm">Stipendio medio degli ultimi mesi pagati ${eur2(sal.avgPaid)} + pensione INVCIV ${eur2(D0.invciv)}</div></section>
   <div class="duo" style="margin-bottom:18px">${statCard('dark','down','Spesa media',eur2(spAvg),last6.length?`${last6.length} mesi, estratti BancoPosta`:'BancoPosta + carta TR, report')}${statCard('pur','up','Risparmio medio',eur2(ds.v),ds.src==='bp'?'misurato dagli estratti':'verso Trade Republic, report')}</div>`;
  if(late)h+=`<div class="banner" role="alert"><div class="bi">${ico('clock',22)}</div><div class="bx"><h3>Stipendio non ancora arrivato</h3>
    <p>Nessun accredito registrato per la competenza di ${esc(ymLabel(late.c,true).toLowerCase())} dopo il 15 ${esc(MESI[today0().getMonth()])}. Ultimo dato disponibile: ${esc(fmtD(parseISO(dataEnd())))}. Se è arrivato, importa l'estratto aggiornato.</p></div></div>`;
  if(plNew.length)h+=`<div class="banner" role="alert"><div class="bi">${ico('alert',22)}</div><div class="bx"><h3>Nuova rateizzazione rilevata</h3>
    <p>${plNew.map(p=>esc(p.prov)+' da '+eur2(p.rata)+' dal '+esc(fmtD(parseISO(p.first),{day:'numeric',month:'short'}))).join(', ')}. Obiettivo del protocollo: zero impegni finanziari.</p></div></div>`;
  /* B1 stipendio */
  const rows=sal.rows.filter(r=>r.due),lastP=sal.lastPay;
  h+=`<section class="card" style="margin-bottom:18px"><div class="ch"><div><h2>Stipendio Galileo</h2><p>Netto accreditato per mese di competenza contro il dovuto</p></div>
    <div class="legend"><span><i class="sq" style="background:var(--s1)"></i>Dovuto</span><span><i class="sq" style="background:var(--pri)"></i>Incassato</span></div></div>
   <div class="kpis">
    <div><span class="mu xs">Ultimo accredito</span><b>${lastP?eur2(lastP.a):'—'}</b><span class="xs mu">${lastP?esc(fmtD(parseISO(lastP.d),{day:'numeric',month:'short',year:'numeric'}))+' · '+esc(ymLabel(lastP.c,true).toLowerCase()):''} ${lastP?srcChip(lastP.src):''}</span></div>
    <div><span class="mu xs">Media ultimi 6 mesi</span><b>${eur2(sal.avg6)}</b><span class="xs mu">mesi non pagati inclusi; solo pagati ${eur2(sal.avgPaid)}</span></div>
    <div><span class="mu xs">Scostamento cumulato</span><b class="${sal.gap<-0.5?'ko':sal.gap>0.5?'ok':''}">${sgn(sal.gap,eur2)}</b><span class="xs mu">incassato − dovuto da luglio 2025 ${srcChip('reg')}</span></div>
   </div>
   <div class="chart" id="ch-sal" style="height:230px;margin-top:8px"></div>
   ${sal.missing.length?`<div class="note ko" style="color:var(--kotx)">${ico('alert',13)} Senza accredito registrato: ${sal.missing.map(r=>esc(ymLabel(r.c,true).toLowerCase())).join(', ')}.</div>`:''}
   <div class="inl"><label class="fl" style="max-width:220px"><span>Dovuto mensile (€)</span><input class="in r" id="inc-dov" data-bind="inc.dov" data-type="eur" data-rr="1" inputmode="decimal" value="${esc(F.n2.format(S.inc.dov))}"></label>
    <p class="note" style="margin:0;flex:1">${esc(D0.nero['2026-06'])}: dovuto 0 come nel registro. Tredicesima 2025 dovuta 436 €. Fonte accrediti: ${srcChip('rep')} e, se importati, ${srcChip('bp')}.</p></div></section>`;
  /* B3 calendario + D1 */
  const ev=incomeCal(sal);
  h+=`<div class="grid g-2">
   <section class="card"><div class="ch"><div><h2>Calendario entrate</h2><p>Stipendio di solito intorno al giorno ${sal.avgDay}, INVCIV il 1° del mese</p></div></div>
    <div class="list">${ev.map(e=>`<div class="li"><span class="av" style="--c:${e.k==='pens'?'var(--ok)':'var(--pri)'}">${ico(e.k==='pens'?'shield':'wallet',20)}</span>
     <span class="ln"><b>${esc(e.l)}</b><span class="mu xs">${esc(cap(fmtD(e.d,{weekday:'short',day:'numeric',month:'long'})))}${e.est?' (stimata)':''}</span></span>
     <span class="lv">${e.a!=null?eur2(e.a):'—'}<span class="lv-s">${e.arr?`<span class="chip sm ok">${ico('check',11)} arrivato</span>`:e.late?`<span class="chip sm ko">in ritardo</span>`:`<span class="chip sm">atteso</span>`} ${srcChip(e.src,e.src==='calc'?'Importo stimato dalla media degli ultimi mesi pagati':'')}</span></span></div>`).join('')}</div>
    <div class="note">La tredicesima arriva a dicembre (2025: 23 dicembre). Avviso automatico se dopo il 15 manca lo stipendio del mese precedente.</div></section>
   <section class="card"><div class="ch"><div><h2>Proiezione con dati reali</h2><p>Risparmio misurato contro il valore del simulatore</p></div></div>${d1Box(ds)}</section></div>`;
  /* B2 riconciliazione */
  const bmap=new Map(IMP.buste.map(b=>[b.id,b]));
  const rec=sal.rows.slice().reverse().slice(0,14).map(r=>{const b=bmap.get(r.c.endsWith('-13')?r.c:r.c),rg=regFor(r.c),acc=r.pays.length?r.inc:null;
    let st;
    if(D0.nero[r.c])st=`<span class="chip sm wa">senza accredito formale</span>`;
    else if(!r.due)st='<span class="chip sm">in attesa</span>';
    else if(acc==null)st='<span class="chip sm ko">non pagato</span>';
    else if(b&&Math.abs(b.netto-acc)<=1)st=`<span class="chip sm ok">${ico('check',11)} coincide</span>`;
    else if(b)st=`<span class="chip sm wa">diverso ${sgn(acc-b.netto,eur2)}</span>`;
    else st='<span class="chip sm">busta da importare</span>';
    return `<tr><td><b>${esc(ymLabel(r.c,true))}</b></td><td class="r">${b?eur2(b.netto)+' '+srcChip(b.src==='ai'?'ai':'man',b.src==='ai'?'Busta letta da Claude e confermata da te: ⚠️ da verificare':'Busta inserita a mano'):'<span class="mu">—</span>'}</td>
     <td class="r">${acc!=null?eur2(acc)+' '+srcChip(r.src):'<span class="mu">—</span>'}</td><td class="r hide-s">${rg&&rg.inc!=null?eur2(rg.inc)+' '+srcChip('reg'):'<span class="mu">—</span>'}</td><td class="r">${st}</td></tr>`}).join('');
  h+=`<section class="card" style="margin-bottom:18px"><div class="ch"><div><h2>Busta ↔ accredito ↔ registro</h2><p>Netto in busta, bonifico sull'estratto e registro competenze messi a confronto</p></div></div>
   <div class="tw"><table class="tbl"><thead><tr><th>Competenza</th><th class="r">Busta (netto)</th><th class="r">Accredito</th><th class="r hide-s">Registro</th><th class="r">Stato</th></tr></thead><tbody>${rec}</tbody></table></div>
   <div class="note">Il registro Excel è per mese di incasso: qui è riportato sul mese di competenza (incasso del mese successivo).</div></section>`;
  /* Documenti: A2 estratti + A1 buste */
  h+=`<div class="sec"><h2>Documenti</h2><p>I PDF restano sul dispositivo: si legge il testo (estratti) o le immagini (buste, con Claude solo su clic).</p></div>
  <div class="grid g-2">${bpBox()}${bustaBox()}</div>`;
  /* C1 spese per categoria + C2 protocollo */
  h+=`<div class="grid g-2">${c1Box(ms,mv)}${c2Box(ms)}</div>`;
  /* C3 impegni + C6 tasso di risparmio */
  h+=`<div class="grid g-2">${c3Box(pl,plOn,mv)}${c6Box(ms)}</div>`;
  /* A4 movimenti */
  if(hasM)h+=mvBox();
  v.innerHTML=h;
  A.mounts.push(()=>salChart($('#ch-sal'),rows),()=>rateChart($('#ch-rate'),ms));
}
function d1Box(ds){
  const man=S.saving,diff=r2(ds.v-man);
  const keep=S.saving;S.saving=ds.v;const r=simulate(S.ret,600);S.saving=keep;const b=simulate(S.ret,600);
  const dTxt=x=>x.hit>=0?cap(fmtD(addM(x.hit),{month:'long',year:'numeric'})):'non raggiunto';
  const dm=r.hit>=0&&b.hit>=0?r.hit-b.hit:null;
  return `<div class="kv"><span>Misurato ${srcChip(ds.src)}</span><b>${eur2(ds.v)}/mese</b></div>
   <div class="kv"><span>Nel simulatore ${srcChip('man')}</span><b>${eur2(man)}/mese</b></div>
   <div class="kv"><span>Differenza</span><b class="${diff<-0.5?'ko':diff>0.5?'ok':''}">${sgn(diff,eur2)}/mese</b></div>
   <div class="kv"><span>Obiettivo ${eur0(S.goal)}</span><b>${esc(dTxt(r))}${dm?` <span class="chip sm ${dm>0?'wa':'ok'}">${dm>0?'+':'−'}${Math.abs(dm)} mesi</span>`:''}</b></div>
   <div class="note" style="margin-top:6px">${esc(cap(ds.note))}. Con il valore del simulatore: ${esc(dTxt(b))}.</div>
   <div class="btns"><button class="btn sm pri" data-act="usemeas">${ico('check',15)} Usa il valore misurato</button><button class="btn sm" data-goto="goal">Apri il simulatore</button></div>`;
}
function bpBox(){
  const docs=A.docs&&A.docs.bp,have=new Set(IMP.stmts.map(s=>s.fname));
  return `<section class="card"><div class="ch"><div><h2>Estratti BancoPosta</h2><p>Importati solo se quadrano con i totali stampati dalla banca</p></div>
    <label class="btn sm pri fbtn">${ico('up',15)} Scegli PDF<input type="file" class="sr" accept="application/pdf,.pdf" multiple data-act="bpfile" aria-label="Scegli uno o più estratti conto BancoPosta in PDF"></label></div>
   ${A.bpMsg?`<div class="msg ${A.bpMsg.k}" role="status">${A.bpMsg.k==='info'?ico('refresh',15,'spin'):ico(A.bpMsg.k==='ok'?'check':'alert',15)}<span>${esc(A.bpMsg.t)}</span></div>`:''}
   ${docs&&docs.length?`<div class="eh" style="margin-top:4px">${ico('folder',14)} Nella cartella Finanza</div><div class="files">${docs.map((f,i)=>`<div class="file">${ico('file',16)}<span class="fn" title="${esc(f.n)}">${esc(f.n)}</span>${have.has(f.n)?`<span class="chip sm ok">${ico('check',11)} importato</span>`:`<button class="btn sm" data-act="bpdesk" data-i="${i}">Importa</button>`}</div>`).join('')}</div>`:''}
   ${IMP.stmts.length?`<div class="list" style="margin-top:6px">${IMP.stmts.slice().reverse().map(s=>`<div class="li"><span class="av" style="--c:var(--ok)">${ico('check',18)}</span>
     <span class="ln"><b>${esc(fmtD(parseISO(s.dal),{day:'numeric',month:'short',year:'2-digit'}))} – ${esc(fmtD(parseISO(s.al),{day:'numeric',month:'short',year:'2-digit'}))}</b><span class="mu xs">${s.n} movimenti · saldo ${eur2(s.ini)} → ${eur2(s.fin)} · quadrato</span></span>
     ${A.delSt===s.id?`<span class="btns" style="margin:0"><button class="btn sm danger" id="delst-ok" data-act="delstok" data-id="${esc(s.id)}">Rimuovi</button><button class="btn sm" data-act="delstno">Annulla</button></span>`:`<button class="ib" data-act="delst" data-id="${esc(s.id)}" aria-label="Rimuovi l'estratto ${esc(s.dal)} – ${esc(s.al)}" title="Rimuovi">${ico('trash',16)}</button>`}</div>`).join('')}</div>`
   :`<div class="empty" style="margin-top:6px"><div class="ei">${ico('file',20)}</div><b>Nessun estratto importato</b><span>Intanto i grafici usano i dati aggregati dei report (${esc(REP_T)}).</span></div>`}
   <div class="note">Movimenti deduplicati tra estratti sovrapposti. Dalle descrizioni vengono tolti IBAN, codici fiscali, numeri di carta e codici operazione.</div></section>`;
}
function bustaBox(){
  const docs=A.docs&&A.docs.bu,have=new Set(IMP.buste.map(b=>b.fname)),B=A.bst;
  let body='';
  if(B&&B.st==='busy')body=`<div class="msg info" role="status">${ico('refresh',15,'spin')}<span>${esc(B.msg)}</span></div>${A.bstCtl?'<div class="btns"><button class="btn sm" data-act="bustastop">Interrompi</button></div>':''}`;
  else if(B&&B.st==='error')body=`<div class="msg ko" role="alert">${ico('alert',15)}<span>${esc(B.fname)}: ${esc(B.msg)}</span></div><div class="btns"><button class="btn sm" data-act="buman">Inserisci a mano</button><button class="btn sm ghost" data-act="bustano">Chiudi</button></div>`;
  else if(B&&B.st==='review'){const b=B.b||{};
    body=`<div class="rev" role="group" aria-label="Controlla i valori della busta">
     <div class="rev-h">${B.src==='ai'?srcChip('ai'):srcChip('man')}<b>${B.src==='ai'?'Valori letti da Claude: controllali con il PDF':'Inserimento manuale'}</b>${B.fname?`<span class="mu xs">${esc(B.fname)}</span>`:''}</div>
     ${(B.warn||[]).length?`<ul class="warn">${B.warn.map(w=>`<li>⚠️ ${esc(w)}</li>`).join('')}</ul>`:B.src==='ai'?`<div class="msg ok">${ico('check',15)}<span>Controlli superati: lordo − trattenute ≈ netto, mese e anno plausibili.</span></div>`:''}
     <div class="eg bf">
      <label class="fl"><span>Anno</span><input class="in r" id="bf-y" inputmode="numeric" value="${esc(b.y||'')}"></label>
      <label class="fl"><span>Mese</span><select class="in" id="bf-m">${MESI.map((m,i)=>`<option value="${i+1}" ${b.m===i+1?'selected':''}>${cap(m)}</option>`).join('')}<option value="13" ${b.m===13?'selected':''}>Tredicesima</option></select></label>
      ${BFIELDS.map(([k,l])=>`<label class="fl"><span>${l}${k==='netto'?' *':''}</span><input class="in r" id="bf-${k}" inputmode="decimal" value="${b[k]!=null?esc(fmtIn(b[k])):''}"></label>`).join('')}
     </div>
     <div class="btns"><button class="btn pri sm" data-act="bustaok">${ico('check',15)} Conferma e salva</button><button class="btn sm" data-act="bustano">Annulla</button></div>
     <div class="note" style="margin-top:6px">Si salva solo dopo la tua conferma. I valori letti da Claude restano marcati AI ⚠️.</div></div>`}
  return `<section class="card"><div class="ch"><div><h2>Buste paga</h2><p>${SMP?'Claude legge le pagine come immagini, su tuo clic':'Inserimento manuale di netto e lordo'}</p></div>
    <span class="btns" style="margin:0">${SMP?`<label class="btn sm pri fbtn">${ico('up',15)} Leggi PDF<input type="file" class="sr" accept="application/pdf,.pdf" data-act="bufile" aria-label="Scegli una busta paga in PDF da far leggere a Claude"></label>`:''}<button class="btn sm" data-act="buman">${ico('plus',15)} A mano</button></span></div>
   ${body}
   ${docs&&docs.length&&SMP?`<div class="eh" style="margin-top:8px">${ico('folder',14)} Nella cartella Finanza</div><div class="files">${docs.map((f,i)=>`<div class="file">${ico('file',16)}<span class="fn" title="${esc(f.n)}">${esc(f.n)}</span>${have.has(f.n)?`<span class="chip sm ok">${ico('check',11)} salvata</span>`:`<button class="btn sm" data-act="budesk" data-i="${i}" ${B&&B.st==='busy'?'disabled':''}>Leggi</button>`}</div>`).join('')}</div>`:''}
   ${IMP.buste.length?`<div class="list" style="margin-top:6px">${IMP.buste.slice().sort((a,b)=>a.id<b.id?1:-1).slice(0,8).map(b=>`<div class="li"><span class="ln"><b>${esc(ymLabel(b.id,true))}</b><span class="mu xs">${b.lordo!=null?'lordo '+eur2(b.lordo)+' · ':''}${b.warn.length?'⚠️ '+esc(b.warn[0]):'controlli ok'}</span></span><span class="lv">${eur2(b.netto)} ${srcChip(b.src==='ai'?'ai':'man')}</span>
     <button class="ib" data-act="delbu" data-id="${esc(b.id)}" aria-label="Elimina la busta di ${esc(ymLabel(b.id,true))}" title="Elimina">${ico('trash',16)}</button></div>`).join('')}</div>`
   :!B?`<div class="empty" style="margin-top:6px"><div class="ei">${ico('file',20)}</div><b>Nessuna busta salvata</b><span>Esempio: ottobre 2026, lordo 1.438,66 €, netto 1.318,00 €.</span></div>`:''}
  </section>`;
}
function c1Box(ms,mv){
  if(!mv.length){
    const mx=D0.cats[0][1];
    return `<section class="card"><div class="ch"><div><h2>Spese per categoria</h2><p>${esc(D0.catsPer)}</p></div>${srcChip('rep')}</div>
     <div class="kpis two"><div><span class="mu xs">Spesa reale media</span><b>${eur2(D0.spesaMese)}/mese</b><span class="xs mu">BancoPosta ${eur2(D0.spesaBP)} + carta TR ${eur2(D0.spesaTR)}</span></div>
      <div><span class="mu xs">Spesa netta del periodo</span><b>${eur2(D0.spesaTot)}</b><span class="xs mu">${D0.mesi} mesi</span></div></div>
     <div class="hb">${D0.cats.map(([l,v])=>`<div class="hb-r"><span class="hb-l">${esc(l)}</span><span class="hb-b"><i style="width:${(v/mx*100).toFixed(1)}%"></i></span><b>${eur0(v)}</b></div>`).join('')}</div>
     <div class="note">Importa gli estratti per vedere mese per mese, i principali esercenti e il confronto con la media.</div></section>`;
  }
  const keys=ms.map(o=>o.k),sel=keys.includes(A.c1m)?A.c1m:'';
  const outK=Object.keys(BP.CATS).filter(k=>catKind(k)==='out');
  const avg={};outK.forEach(k=>{avg[k]=ms.length?ms.reduce((a,o)=>a+(o.cats[k]||0),0)/ms.length:0});
  const cur=sel?ms.find(o=>o.k===sel).cats:avg;
  const list=outK.map(k=>({k,v:cur[k]||0,a:avg[k]})).filter(x=>x.v>0.004||x.a>0.004).sort((a,b)=>b.v-a.v);
  const mx=Math.max(1,...list.map(x=>Math.max(x.v,x.a)));
  const tot=list.reduce((a,x)=>a+x.v,0),rimb=sel?(ms.find(o=>o.k===sel).cats.rimb||0):(ms.length?ms.reduce((a,o)=>a+(o.cats.rimb||0),0)/ms.length:0);
  // principali esercenti
  const mm=new Map();mv.filter(m=>m.a<0&&catKind(m.cat)==='out'&&(sel?ym(m.dc)===sel:keys.includes(ym(m.dc)))).forEach(m=>{const n=merchant(m.d);const o=mm.get(n)||{n,v:0,c:0};o.v+=-m.a;o.c++;mm.set(n,o)});
  const top=[...mm.values()].sort((a,b)=>b.v-a.v).slice(0,6);
  return `<section class="card"><div class="ch"><div><h2>Spese per categoria</h2><p>${sel?esc(ymLabel(sel,true)):'Media mensile su '+ms.length+' mesi interi'}, trasferimenti esclusi</p></div>
    <select class="in sel" id="c1m" data-act="c1m" aria-label="Mese da mostrare"><option value="">Media mensile</option>${keys.slice().reverse().map(k=>`<option value="${k}" ${k===sel?'selected':''}>${esc(ymLabel(k,true))}</option>`).join('')}</select></div>
   <div class="kpis two"><div><span class="mu xs">${sel?'Spesa del mese':'Spesa media'} ${srcChip('bp')}</span><b>${eur2(tot-rimb)}</b><span class="xs mu">${rimb>0?'al netto di '+eur2(rimb)+' di rimborsi':'solo BancoPosta'}</span></div>
    <div><span class="mu xs">Riferimento ${srcChip('rep')}</span><b>${eur2(D0.spesaMese)}</b><span class="xs mu">media BancoPosta + TR</span></div></div>
   <div class="hb">${list.map(x=>{const d=x.v-x.a;return `<div class="hb-r"><span class="hb-l">${esc(catL(x.k))}</span><span class="hb-b"><i style="width:${(x.v/mx*100).toFixed(1)}%"></i>${sel?`<span class="mk" style="left:${(x.a/mx*100).toFixed(1)}%" title="Media ${esc(eur2(x.a))}"></span>`:''}</span><b>${eur0(x.v)}${sel&&Math.abs(d)>=5?`<span class="xs ${d>0?'ko':'ok'}"> ${sgn(d,eur0)}</span>`:''}</b></div>`}).join('')}</div>
   ${sel?'<div class="note" style="margin-top:6px">La tacca indica la media mensile della categoria.</div>':''}
   ${top.length?`<div class="eh" style="margin-top:16px">Principali esercenti</div><div class="list">${top.map(t=>`<div class="li" style="padding:8px 0"><span class="ln"><b>${esc(t.n)}</b><span class="mu xs">${t.c} ${t.c===1?'movimento':'movimenti'}</span></span><span class="lv">${eur2(t.v)}</span></div>`).join('')}</div>`:''}</section>`;
}
function merchant(d){
  let s=String(d).replace(/^PAGAMENTO\s+(POS|SERVIZI|PAGA CON)\s*/i,'').replace(/^PRELIEVO\s+\S+\s*/i,'Prelievo ').replace(/^(BONIFICO SEPA( ISTANTANEO)?|P2P)\s*/i,'');
  s=s.replace(/PAYPAL\s*\*/i,'PayPal ').split(/\s+/).slice(0,3).join(' ');
  return s||'Altro';
}
function c2Box(ms){
  const P=D0.prot,rows=protocol(ms).slice(-6).reverse();
  const params=`<div class="pp"><span>Riserva auto <b>${eur2(P.auto)}</b></span><span>Budget <b>${eur0(P.bud)}</b> (${P.fissi} fissi + ${P.vita} vita)</span><span>Contante fino a <b>${eur0(P.cashW)}/settimana</b></span><span>Residuo verso TR, atteso <b>${eur2(P.tr)}</b></span></div>`;
  if(!rows.length)return `<section class="card"><div class="ch"><div><h2>Semaforo del protocollo</h2><p>Parametri del Protocollo finanziario ${srcChip('rep')}</p></div></div>${params}
    <div class="sem-row"><span>${dot('ko')}</span><span class="ln"><b>Spesa reale ${eur2(D0.spesaMese)}/mese</b><span class="mu xs">contro spese vive del protocollo ${eur2(D0.viveProt)}/mese (auto ${eur2(P.auto)} + budget ${eur0(P.bud)}) ${srcChip('rep')}</span></span></div>
    <div class="note">Con gli estratti importati il semaforo diventa mensile: verde entro il budget, giallo fino al 20% oltre, rosso oltre.</div></section>`;
  return `<section class="card"><div class="ch"><div><h2>Semaforo del protocollo</h2><p>Ultimi ${rows.length} mesi interi ${srcChip('bp')}</p></div></div>${params}
   <div class="tw"><table class="tbl sem-t"><thead><tr><th></th><th>Mese</th><th class="r">Vita quotidiana</th><th class="r hide-s">Auto</th><th class="r">Verso TR</th><th class="r hide-s">Contante</th></tr></thead><tbody>
   ${rows.map(r=>`<tr><td>${dot(r.lv)}<span class="sr">${lvTxt[r.lv]}</span></td><td><b>${esc(ymLabel(r.k))}</b></td><td class="r">${eur0(r.life)} <span class="mu xs">/ ${eur0(P.bud)}</span></td><td class="r hide-s">${eur0(r.auto)}</td>
     <td class="r ${r.trLv}">${eur0(r.tr)}${r.target>0?` <span class="mu xs">/ ${eur0(r.target)}</span>`:''}</td><td class="r hide-s ${r.cont>r.cashLim?'wa':''}">${eur0(r.cont)} <span class="mu xs">/ ${eur0(r.cashLim)}</span></td></tr>`).join('')}</tbody></table></div>
   <div class="note">Vita quotidiana = spese escluse gestione auto e trasferimenti propri. Verso TR = bonifici netti a te stesso e salvadanaio, contro stipendio + INVCIV − riserva − budget.</div></section>`;
}
function c3Box(pl,plOn,mv){
  const paid=r2(mv.filter(m=>m.cat==='rate'&&m.a<0).reduce((a,m)=>a-m.a,0)),res=r2(plOn.reduce((a,p)=>a+p.resid,0));
  const chip=!mv.length?`<span class="chip wa">${ico('alert',12)} da verificare</span>`:plOn.length?`<span class="chip wa">${ico('alert',12)} ${plOn.length} in corso</span>`:`<span class="chip ok">${ico('check',12)} zero impegni</span>`;
  return `<section class="card"><div class="ch"><div><h2>Impegni finanziari</h2><p>Rateizzazioni PayPal «Paga in 3 rate» e Klarna. Obiettivo: zero impegni.</p></div>${chip}</div>
   <div class="kpis two"><div><span class="mu xs">Pagato in rate ${srcChip(mv.length?'bp':'rep')}</span><b>${eur2(mv.length?paid:D0.rateTot)}</b><span class="xs mu">${mv.length?'negli estratti importati':'gen 2025 – set 2026, BP + TR'}</span></div>
    <div><span class="mu xs">Residuo stimato</span><b>${mv.length?eur2(res):'—'}</b><span class="xs mu">${mv.length?'rate in corso ancora da pagare':'serve un estratto recente'}</span></div></div>
   ${plOn.length?`<div class="list">${plOn.map(p=>`<div class="li"><span class="av" style="--c:var(--wa)">${ico('clock',18)}</span><span class="ln"><b>${esc(p.prov)} · ${eur2(p.rata)} × 3</b><span class="mu xs">${p.n} di 3 pagate, dal ${esc(fmtD(parseISO(p.first),{day:'numeric',month:'short',year:'numeric'}))} · prossima verso il ${esc(fmtD(parseISO(p.next),{day:'numeric',month:'short'}))}</span></span><span class="lv">${eur2(p.resid)}</span></div>`).join('')}</div>`
   :mv.length?`<div class="empty" style="padding:16px"><span>Nessuna rateizzazione aperta alla fine dell'ultimo estratto (${esc(fmtD(parseISO(IMP.stmts[IMP.stmts.length-1].al)))}).</span></div>`:''}
   ${mv.length?`<div class="note">Rilevate ${pl.length} serie di rate: ${pl.filter(p=>p.st==='conclusa').length} concluse, ${pl.filter(p=>p.st==='non verificabile').length} non verificabili (iniziate prima o pagate fuori da BancoPosta). Stima: tre rate uguali a circa 30 giorni.</div>`:''}</section>`;
}
function c6Box(ms){
  const rs=ms.filter(o=>o.rate!=null),avg=rs.length?rs.reduce((a,o)=>a+o.rate,0)/rs.length:null,rep=D0.margine/D0.entrate*100;
  return `<section class="card"><div class="ch"><div><h2>Tasso di risparmio</h2><p>Risparmiato su entrate reali, mese per mese</p></div></div>
   <div class="kpis two"><div><span class="mu xs">Media ${srcChip(rs.length?'bp':'rep')}</span><b>${pct(rs.length?avg:rep)}</b><span class="xs mu">${rs.length?rs.length+' mesi, solo BancoPosta':'margine '+eur0(D0.margine)+' su '+eur0(D0.entrate)}</span></div>
    <div><span class="mu xs">Riferimento ${srcChip('rep')}</span><b>${pct(rep)}</b><span class="xs mu">${D0.mesi} mesi, BancoPosta + TR</span></div></div>
   ${rs.length>=2?'<div class="chart" id="ch-rate" style="height:200px"></div>':'<div class="empty" style="padding:16px"><span>Il grafico mensile compare con almeno due mesi interi di estratti importati.</span></div>'}
   <div class="note">Entrate reali: stipendio, INVCIV e altre entrate; esclusi i rientri da salvadanaio e da Trade Republic (stessa liquidità, non reddito). I rimborsi riducono la spesa.</div></section>`;
}
function mvBox(){
  const mv=movs(),nAi=mv.filter(m=>m.how==='ai').length,nAltro=mv.filter(m=>m.how==='reg'&&(m.cat==='altro'||m.cat==='altroIn')).length;
  const months=[...new Set(mv.map(m=>ym(m.dc)))].sort().reverse();
  return `<section class="card" style="margin-top:18px"><div class="ch"><div><h2>Movimenti</h2><p>${mv.length} movimenti, categorie da regole; puoi cambiarle a mano</p></div>
    ${SMP&&nAltro?`<button class="btn sm" data-act="aicat">${ico('bolt',15)} Chiedi a Claude (${nAltro} non categorizzati)</button>`:''}</div>
   ${A.aiMsg?`<div class="msg info" role="status">${ico('info',15)}<span>${esc(A.aiMsg)}</span></div>`:''}
   ${nAi?`<div class="msg wa">${ico('alert',15)}<span>${nAi} categorie suggerite da Claude (AI ⚠️).</span><button class="btn sm" data-act="aiok">Conferma tutte</button><button class="btn sm ghost" data-act="aino">Scarta</button></div>`:''}
   <div class="mvf"><label class="search" style="margin:0">${ico('search',20)}<input type="search" id="mv-q" data-filter="mv" value="${esc(A.mvQ||'')}" placeholder="Cerca nei movimenti" aria-label="Cerca nei movimenti" autocomplete="off"></label>
    <select class="in" id="mv-c" data-act="mvc" aria-label="Filtra per categoria"><option value="">Tutte le categorie</option><option value="_ai" ${A.mvC==='_ai'?'selected':''}>Suggerite da AI ⚠️</option>${Object.keys(BP.CATS).map(k=>`<option value="${k}" ${A.mvC===k?'selected':''}>${esc(catL(k))}</option>`).join('')}</select>
    <select class="in" id="mv-m" data-act="mvm" aria-label="Filtra per mese"><option value="">Tutti i mesi</option>${months.map(k=>`<option value="${k}" ${A.mvM===k?'selected':''}>${esc(ymLabel(k,true))}</option>`).join('')}</select></div>
   <div id="mv-list">${mvListHtml()}</div>
   <div class="note">Trasferimenti propri (bonifici a/da Francesco Vecchio, salvadanaio, Trade Republic): né entrate né spese. GALILEO e INVCIV/INPS: entrate.</div></section>`;
}
function mvListHtml(){
  const q=(A.mvQ||'').toLowerCase().trim();
  const L=movs().filter(m=>(!q||m.d.toLowerCase().includes(q))&&(!A.mvC||(A.mvC==='_ai'?m.how==='ai':m.cat===A.mvC))&&(!A.mvM||ym(m.dc)===A.mvM)).slice().reverse();
  const opts=k=>Object.keys(BP.CATS).map(c=>`<option value="${c}" ${c===k?'selected':''}>${esc(catL(c))}</option>`).join('');
  const shown=L.slice(0,150);
  return shown.length?`<div class="mvl">${shown.map(m=>`<div class="mv ${catKind(m.cat)}"><span class="mv-d">${esc(fmtD(parseISO(m.dc),{day:'2-digit',month:'short',year:'2-digit'}))}</span>
    <span class="mv-t" title="${esc(m.d)}">${esc(m.d)}</span>
    <span class="mv-c"><select class="in" data-act="mcat" data-id="${esc(m.id)}" aria-label="Categoria del movimento del ${esc(m.dc)} di ${esc(eur2(m.a))}">${opts(m.cat)}</select>${m.how==='ai'?srcChip('ai'):m.how==='man'?srcChip('man','Categoria scelta da te'):''}</span>
    <b class="mv-a ${m.a>0?'ok':''}">${sgn(m.a,eur2)}</b></div>`).join('')}</div>${L.length>150?`<div class="note">Mostrati 150 di ${L.length}: usa i filtri per restringere.</div>`:''}`
   :'<div class="empty" style="padding:16px"><span>Nessun movimento con questi filtri.</span></div>';
}
function salChart(host,rows){
  if(!host)return;if(rows.length<2){host.innerHTML='';return}
  const lab=rows.map(r=>r.c.endsWith('-13')?'13ª':cap(MESI[+r.c.slice(5,7)-1])),sub=rows.map((r,i)=>i===0||r.c.slice(5,7)==='01'?r.c.slice(0,4):'');
  barChart(host,{h:230,a:rows.map(r=>r.dov),b:rows.map(r=>r.inc),lab,sub,aria:`Stipendio Galileo per mese di competenza: incassato contro dovuto, ${rows.length} mesi. Scostamento cumulato ${eur2(salary().gap)}.`,
    tip:i=>{const r=rows[i];return tipRows(esc(ymLabel(r.c,true)),[['Dovuto',eur2(r.dov),'var(--s1)'],['Incassato',r.inc>0?eur2(r.inc):(D0.nero[r.c]?'senza accredito formale':'non pagato'),'var(--pri)'],
      ...(r.pays[0]?[['Accreditato il',esc(fmtD(parseISO(r.pays[0].d),{day:'numeric',month:'short',year:'numeric'}))]]:[]),['Fonte',r.src==='bp'?'estratto':r.src==='rep'?'report':'—']])}});
}
function rateChart(host,ms){
  if(!host)return;const rs=ms.filter(o=>o.rate!=null);if(rs.length<2){host.innerHTML='';return}
  const avg=rs.reduce((a,o)=>a+o.rate,0)/rs.length,xs=rs.map((o,i)=>i);
  lineChart(host,{h:200,xs,zero:true,series:[{ys:rs.map(o=>clamp(o.rate,-100,100)),c:'var(--pri)',w:2.4,area:true}],hl:[{y:avg,c:'var(--goldtx)',label:'media '+pct(avg),left:true},{y:0,c:'var(--mu)',dash:'2 3'}],
    xticks:xs.length<=8?xs:xs.filter((x,i)=>i%2===0),fmtX:i=>ymLabel(rs[i].k),fmtY:v=>F.n0.format(v)+'%',lpad:46,
    aria:`Tasso di risparmio mensile da estratti BancoPosta, media ${pct(avg)}.`,
    tip:i=>{const o=rs[i];return tipRows(esc(ymLabel(o.k,true)),[['Tasso',pct(o.rate),'var(--pri)'],['Entrate reali',eur2(o.inc)],['Spese',eur2(o.out)],['Risparmiato',sgn(o.save,eur2)]])}});
}
/* banner in Panoramica: stipendio non arrivato */
function lateBanner(){
  const l=salaryLate();if(!l)return '';
  return `<div class="banner info" role="status"><div class="bi">${ico('clock',22)}</div><div class="bx"><h3>Stipendio non ancora arrivato</h3><p>Nessun accredito registrato per ${esc(ymLabel(l.c,true).toLowerCase())}. Ultimo dato: ${esc(fmtD(parseISO(dataEnd())))}.</p></div>
   <button class="btn sm" data-goto="cash">Entrate e spese</button></div>`;
}
/* lettura dei valori della busta dal modulo di revisione */
function bustaFromForm(){
  const g=id=>{const el=$('#bf-'+id);if(!el)return null;const t=el.value.trim();if(!t)return null;const n=parseIt(t,true);return Number.isFinite(n)?r2(n):NaN};
  const b={y:g('y')|0,m:+($('#bf-m')||{}).value||0};let bad=false;
  for(const [k] of BFIELDS){const v=g(k);if(Number.isNaN(v)){bad=true;const el=$('#bf-'+k);el.classList.add('bad');el.setAttribute('aria-invalid','true')}b[k]=Number.isNaN(v)?null:v}
  return bad?null:b;
}
