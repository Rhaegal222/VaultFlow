from lib import Doc
import re
d=Doc()
# ---------- FONTI ----------
d.rep('''<button class="btn sm" data-goto="fonti" id="rel-open">${ico('shield',15)} Fonti</button>''','''<button class="btn sm" data-route="fonti" id="rel-open">${ico('shield',15)} Fonti</button>''')
d.rep('''Per una busta o un estratto usa <button class="lnk" data-goto="cash">l'importazione in Entrate e spese</button>.''','''Per una busta o un estratto usa <button class="lnk" data-route="documenti-importa-busta">l'importazione in Documenti</button>.''')
d.rep('''${a.src==='tr'||a.src==='bp'||a.src==='etf'?'<button class="btn sm" data-goto="cash">Importa estratto</button>':''}''','''${a.src==='tr'||a.src==='bp'||a.src==='etf'?`<button class="btn sm" data-route="documenti-importa-${a.src==='bp'?'bp':'tr'}">Importa estratto</button>`:''}''')
d.rep('''Il valore viene dal <button class="lnk" data-goto="tools" data-g="patr">registro crediti</button>.''','''Il valore viene dal <button class="lnk" data-route="fonti-crediti">registro crediti</button>.''')
d.rep('''Per un estratto più recente usa <button class="lnk" data-goto="cash">l'importazione in Entrate e spese</button>.''','''Per un estratto più recente usa <button class="lnk" data-route="documenti-importa-${a.src==='bp'?'bp':'tr'}">l'importazione in Documenti</button>.''')
d.rep('''return `<section class="card chg" aria-labelledby="chg-h" role="status">''','''return `<section class="card chg" id="fonti-cambiamenti" tabindex="-1" aria-labelledby="chg-h" role="status">''')
d.rep('''E altri ${more} mesi di stipendio con fonte aggiornata (vedi Fonti).''','''E altri ${more} mesi di stipendio con fonte aggiornata (vedi «Stipendio per mese»).''')
d.rep("  fvback:()=>{A.fv=null;render();window.scrollTo(0,0)},","  fvback:()=>go('fonti-voci'),")
d.rep("  fvoce:b=>openSourceDetail(b.dataset.id),","  fvoce:b=>go(voceRoute(b.dataset.id)),")
d.fn('vFonti',r'''function vFonti(v){
  let h=pageHead('Fonti dei dati','Da dove viene ogni numero, a che data si riferisce e quanto è affidabile. Qui si aggiornano valori, quote, crediti e interessi.');
  if(A.fv)h+=voceDetail(A.fv);
  h+=chgBox();
  const RT=regTodo(),upd=visibleAssets().filter(a=>a.src!=='cred');
  h+=`<section class="card" id="fonti-aggiorna" tabindex="-1"><div class="ch"><div><h2>Aggiorna un valore</h2><p>Scegli la voce: il valore diventa un'osservazione «Confermata» con la data che indichi</p></div></div>
    <div class="exs">${upd.map(a=>`<button class="chip" data-route="${voceRoute(a.id,true)}">${esc(a.n)}</button>`).join('')}<button class="chip" data-route="fonti-crediti">Registro crediti</button></div></section>`;
  h+=`<div class="grid g-21">${relBox(true)}<section class="card"><div class="ch"><div><h2>Soglia di freschezza</h2><p>Oltre questa età un valore è «da aggiornare»</p></div></div>
    <label class="fl"><span>Giorni</span><input class="in r" id="f-fresh" data-act="ffresh" type="number" min="7" max="365" value="${esc(S.fresh)}" inputmode="numeric"></label>
    <div class="note">Il fondo di emergenza inserito a mano chiede conferma ogni ${Math.min(30,S.fresh)} giorni: nessun documento lo può verificare.</div></section></div>`;
  if(RT.length)h+=`<section class="card" id="fonti-sistemare" tabindex="-1"><div class="ch"><div><h2>Da sistemare</h2><p>Discrepanze, voci da aggiornare e crediti da attribuire (anche in Avvisi)</p></div><span class="chip wa">${RT.length}</span></div>
    <div class="list">${RT.map(x=>`<div class="li"><span class="av" style="--c:${x.k==='disc'?'var(--wa)':'var(--mu)'}">${ico(x.k==='stale'?'clock':'alert',18)}</span><span class="ln"><b class="wrap">${esc(x.t)}</b><span class="mu xs">${esc(x.b)}</span></span>
      <button class="btn sm" data-route="${x.route}">Apri</button></div>`).join('')}</div></section>`;
  const fc_=A.fcat&&CATS[A.fcat]?A.fcat:'',list=S.assets.filter(a=>!fc_||a.cat===fc_);
  h+=`<section class="card" id="fonti-voci" tabindex="-1"><div class="ch"><div><h2>Voci del patrimonio${fc_?': '+esc(CATS[fc_].l):''}</h2><p>Valore in uso, fonte, data e livello. Tocca una voce per lo storico e per aggiornarla.</p></div>
    <div class="pill" role="group" aria-label="Filtra per categoria"><button data-route="fonti-voci" aria-pressed="${!fc_}">Tutte</button>${CAT_KEYS.map(k=>`<button data-route="fonti-categoria-${k}" aria-pressed="${fc_===k}">${esc(CATS[k].s||CATS[k].l)}</button>`).join('')}</div></div>
   <div class="list">${list.map(a=>{const c=vc(a.id);return `<div class="li fl-r"><span class="av" style="--c:${CATS[a.cat].c}">${ico(CATS[a.cat].i,20)}</span>
     <span class="ln"><button class="lnk fl-n" data-route="${voceRoute(a.id)}">${esc(a.n)}</button><span class="mu xs">${esc(LINKS[a.src]?LINKS[a.src][0]:'')} · ${c.list.length} ${c.list.length===1?'osservazione':'osservazioni'}${c.hidden?' · nascosta (0 €)':''}${c.disc&&!c.disc.ack?' · <span class="wa">discrepanza</span>':''}</span><span class="li-fc">${fc(c.cur,{voce:a.id,stale:c.stale})}</span></span>
     <span class="lv">${eur2(c.v)}</span></div>`}).join('')||'<div class="empty" style="padding:12px"><span>Nessuna voce in questa categoria.</span></div>'}</div>
   <p class="xs mu" style="margin-top:10px">${sumLine()}</p></section>`;
  h+=voceEdit();
  h+=credBox();
  h+=d4Box();
  const ks=[];let k=ymAdd(ymNow(),-1);for(let i=0;i<12;i++){ks.push(k);k=ymAdd(k,-1)}
  h+=`<section class="card" id="fonti-stipendi" tabindex="-1"><div class="ch"><div><h2>Stipendio per mese</h2><p>Stessa regola: busta confermata (A) &gt; accredito su estratto (A) &gt; report (B) &gt; registro (B) &gt; manuale (B)</p></div></div>
   <div class="list">${ks.map(c=>{const io=incObs(c);return `<div class="li"><span class="ln"><button class="lnk fl-n" data-route="${voceRoute('inc:'+c)}">${esc(ymLabel(c,true))}</button>${io.rec?`<span class="xs wa">busta e accredito diversi di ${sgn(io.rec.diff,eur2)}</span>`:''}<span class="li-fc">${fc(io.cur,{voce:'inc:'+c})}</span></span><span class="lv">${io.v!=null?eur2(io.v):'—'}</span></div>`}).join('')}</div>
   <div class="note">${ico('file',13)} Buste ed estratti si importano in <button class="lnk" data-route="documenti-importa">Documenti</button>; la riconciliazione è in <button class="lnk" data-route="cash-riconciliazione">Entrate e spese</button>.</div></section>`;
  h+=`<section class="card" id="fonti-regola" tabindex="-1"><div class="ch"><div><h2>Come si sceglie il valore</h2><p>Regola unica per tutte le voci, e legenda dei livelli usata anche nei report</p></div></div>
   <ol class="rules"><li>Vince l'osservazione con la <b>data di riferimento più recente</b>; a parità di data, il livello più alto (A &gt; B &gt; C).</li>
    <li>Un saldo verificato viene <b>portato avanti</b> con i movimenti importati dopo l'estratto, e resta A.</li>
    <li>Se un valore verificato più vecchio e uno più recente non coincidono compare una <b>discrepanza</b>: puoi confermare il recente o usare il verificato. Il totale non cambia senza una tua azione.</li>
    <li>Stipendio del mese: «Certo» se busta confermata e accredito sull'estratto coincidono, poi busta (A), accredito (A), report (B), registro (B), manuale (B), busta AI da confermare (C).</li>
    <li>Oltre ${S.fresh} giorni la voce è <b>da aggiornare</b>. Nessuna osservazione viene cancellata: lo storico resta qui.</li></ol>
   ${lvLegend()}</section>`;
  v.innerHTML=h;
}
/* legenda unica dei livelli (Fonti e report) */
function lvLegend(){return `<div class="lvl-l">${Object.keys(LV).map(k=>`<div>${fc({lv:k,src:'calcolo',lab:{S:'busta + estratto',A:'estratto, busta',B:'manuale, report',C:'prezzo web, AI'}[k]})}<span class="xs mu">${esc(LV[k].d)}</span></div>`).join('')}<div>${fc({lv:'B',src:'manuale'},{stale:true})}<span class="xs mu">Qualsiasi livello più vecchio della soglia di freschezza</span></div></div>`}
/* anagrafica delle voci (nome, categoria, ETF, eliminazione): il valore si cambia solo con «Aggiorna valore» */
function voceEdit(){
  return `<section class="card" id="fonti-gestione" tabindex="-1"><div class="ch"><div><h2>Gestisci le voci</h2><p>Nome, categoria e collegamento a un ETF. Il valore viene dal registro: usa «Aggiorna valore».</p></div><button class="btn sm" id="addasset" data-act="addasset">${ico('plus',15)} Aggiungi voce</button></div>
   <div class="ae ae-hd"><span></span><span>Nome</span><span>Categoria</span><span>Collegata a ETF</span><span style="text-align:right">Valore</span><span></span></div>
   ${S.assets.map(a=>`<div class="ae" data-id="${esc(a.id)}"><span class="cd" style="background:${CATS[a.cat].c}"></span>
     <input class="in an" id="an-${esc(a.id)}" data-bind="assets.${esc(a.id)}.n" value="${esc(a.n)}" aria-label="Nome voce" maxlength="80">
     <select class="in acat" id="ac-${esc(a.id)}" data-bind="assets.${esc(a.id)}.cat" data-rr="1" aria-label="Categoria di ${esc(a.n)}">${CAT_KEYS.map(k=>`<option value="${k}" ${a.cat===k?'selected':''}>${CATS[k].l}</option>`).join('')}</select>
     <select class="in aetf" id="ae-${esc(a.id)}" data-bind="assets.${esc(a.id)}.etf" data-rr="1" aria-label="ETF collegato a ${esc(a.n)}"><option value="">Nessuno</option>${ETF_KEYS.map(k=>`<option value="${k}" ${a.etf===k?'selected':''}>${esc(S.etfs[k].short)}</option>`).join('')}</select>
     <span class="aval"><b>${eur2(a.v)}</b></span>
     <span class="adel">${A.del===a.id?'':`<button class="ib" id="del-${esc(a.id)}" data-act="delasset" data-id="${esc(a.id)}" aria-label="Elimina ${esc(a.n)}" title="Elimina">${ico('trash',17)}</button>`}</span>
     <span class="asrc">${voceChip(a.id)}<button class="lnk xs" data-route="${voceRoute(a.id,a.src!=='cred')}">${a.src==='cred'?'Fonte e storico ›':'Aggiorna valore ›'}</button></span>
     ${A.del===a.id?`<div class="conf" role="alert">${ico('alert',16)}<span style="flex:1">Eliminare «${esc(a.n)}» (${eur2(a.v)})?</span><button class="btn sm danger" id="delok" data-act="delok" data-id="${esc(a.id)}">Elimina</button><button class="btn sm" data-act="delno">Annulla</button></div>`:''}
    </div>`).join('')}
   ${S.assets.length?'':`<div class="empty">${ico('wallet',20)}<b>Nessuna voce</b>Aggiungi la prima voce del patrimonio.</div>`}
   <div class="note">Categorie: <b>Fondo di emergenza</b> (soglia in <button class="lnk" data-route="obiettivi-emergenza">Obiettivi</button>), <b>Saldo</b>, <b>Investimenti</b>, <b>Crediti</b>. Il collegamento a estratti, quote o registro crediti si sceglie nella scheda della voce.</div></section>`;
}''')
d.rep("function vFonti(v){","function sumLine(){const T=totals();return `Totale <b>${eur2(T.tot)}</b>. ${CAT_KEYS.map(k=>CATS[k].s+' '+eurS(T[k])).join(', ')}.`}\nfunction vFonti(v){")
d.delfn('sumLine')  # quella vecchia (prima occorrenza)
ids_cred='<section class="card" id="fonti-crediti" tabindex="-1">'
a,b=d.span('credBox');blk=d.t[a:b].replace('<section class="card">',ids_cred,1);d.t=d.t[:a]+blk+d.t[b:]
a,b=d.span('d4Box');blk=d.t[a:b].replace('<section class="card">','<section class="card" id="fonti-interessi" tabindex="-1">',1);d.t=d.t[:a]+blk+d.t[b:]
d.rep('''Collegala dalla scheda fonti della voce.</span></div>`}''','''Collegala dalla <button class="lnk" data-route="fonti-gestione">scheda della voce</button>.</span></div>`}''')
d.rep("addasset:()=>{const id='v'+Date.now().toString(36);S.assets.push({id,n:'Nuova voce',cat:'inv',etf:'',src:'man'});bindAssets();persist();render();const el=$('#an-'+id);if(el){el.focus();el.select()}},",
      "addasset:()=>{const id='v'+Date.now().toString(36);S.assets.push({id,n:'Nuova voce',cat:'inv',etf:'',src:'man'});bindAssets();persist();if(A.tab!=='fonti')go('fonti-voci');render();const el=$('#an-'+id);if(el){el.focus();el.select()}},")
d.rep("cradd:()=>{const id='c'+Date.now().toString(36);","cradd:()=>{if(A.tab!=='fonti')go('fonti-crediti');const id='c'+Date.now().toString(36);")
# onBind: la riga riepilogo è in Fonti; il valore di una voce non si scrive più da un campo libero
d.rep("    if(parts[2]==='v'){if(a.src!=='cred')addObservation(a.id,v,todayISO(),{n:'aggiornato in Impostazioni'});return}   // v10: un nuovo valore è un'osservazione B datata oggi\n","")
d.rep("  if(parts[0]==='etfs'&&parts[2]==='qty'){const isin=S.etfs[parts[1]].isin;if(isISIN(isin))addObservation('q:'+isin,v,todayISO(),{k:'qty',n:'quote inserite a mano'});return}\n","")
d.rep("  if(t==='qty'&&A.ready)applyQuotes();\n","")
d.rep("  const sum=$('#set-sum');if(sum)sum.innerHTML=sumLine();\n","")

# ---------- DOCUMENTI (hub) ----------
d.fn('docKind',r'''function docKind(rel){const u=rel.toUpperCase();if(/BANCOPOSTA/.test(u))return 'bp';if(/TRADE REPUBLIC/.test(u))return 'tr';
  if(/BUSTE PAGA/.test(u)&&!/(^|[^A-Z])CU([^A-Z]|$)|CONTRATT|ASSUNZION|DETRAZION|TFR/.test(u.split(/[\\/]/).pop()))return 'busta';return 'altro'}
/* v11 · DOCUMENTI: un solo criterio «già importato». Registro App/importati.json (percorso completo, dimensione, data);
   per i PDF importati prima del registro conta il contenuto già salvato (busta: datore + anno + mese; estratto: file d'origine). */
function docStatus(f){
  const r=REG.files[f.p];
  if(r)return r.size===f.size&&r.mt===f.mt?'registrato':'modificato';
  if(f.kind==='busta'){const per=f.per||docPeriod(f.rel);return per&&per.y&&per.m&&IMP.buste.some(b=>b.id===per.y+'-'+pad2(per.m)&&(b.w||'Galileo')===per.w&&b.conf)?'importato-prima':'nuovo'}
  if(f.kind==='bp'||f.kind==='tr')return IMP.stmts.some(s=>s.fname===f.n)?'importato-prima':'nuovo';
  return 'nuovo';
}
const docFile=rel=>(A.scan&&A.scan.all||[]).find(x=>x.rel===rel)||null;
/* riconoscimento del tipo: un solo punto (percorso della cartella ufficiale, poi testo del PDF, poi nome) */
async function docDetect(bytes,name,rel){
  const pk=docKind(rel||name);if(pk!=='altro')return pk;
  try{const doc=await openPdf(bytes);const pg=await BP.pages(doc);try{doc.destroy()}catch(e){}
    if(TR.isTR(pg))return 'tr';if(BP.parse(pg).ok)return 'bp'}catch(e){}
  if(fnMonth(name)||/busta|cedolino|paga/i.test(name))return 'busta';
  return 'altro';
}
/* Doc.import: unico ingresso per file dal dispositivo e PDF della cartella; segna sempre il registro */
async function docImport(src,hint){
  const isF=typeof File!=='undefined'&&src instanceof File,name=isF?src.name:src.n,rel=isF?src.name:src.rel;
  const it=isF?{n:name,rel:name,p:'file:'+name+'|'+src.size,size:src.size,mt:src.lastModified||0}:src;
  let bytes;try{bytes=isF?await fileBytes(src):await deskBytes(src.p)}catch(e){A.docMsg={k:'ko',t:name+': '+(e&&e.message||e)};render();return false}
  let kind=hint&&hint!=='auto'?hint:(it.kind&&it.kind!=='altro'?it.kind:null);
  if(!kind){A.docMsg={k:'info',t:'Riconosco «'+name+'»…'};softRender();kind=await docDetect(bytes.slice(0),name,rel)}
  it.kind=kind;A.docMsg=null;
  if(kind==='altro'){A.docMsg={k:'wa',t:`«${name}»: tipo non riconosciuto (non è un estratto BancoPosta o Trade Republic quadrato). Se è una busta paga scegli «Busta paga» e riprova.`};render();return false}
  if(kind==='busta'){A.pendBu=it;if(A.tab!=='docs')go('documenti-importa');await importBusta(bytes,name,rel);return null}
  const ok=kind==='tr'?await importTR(bytes,name):await importBP(bytes,name);
  if(ok){regMark(it,'importato');if(A.scan)A.scan.items=A.scan.items.filter(x=>x.p!==it.p)}
  return ok;
}''')
a,b=d.span('scanDocs');blk=d.t[a:b]
blk=blk.replace("A.scanning=true;if(A.tab==='tools')softRender();","A.scanning=true;if(A.tab==='docs')softRender();")
blk=blk.replace("""    const impN=new Set([...IMP.stmts.map(s=>s.fname),...IMP.buste.map(b=>b.fname)].filter(Boolean));let boot=0;
""","    let boot=0;\n")
blk=blk.replace("""      const r=REG.files[f.p];
      if(r&&r.size===f.size&&r.mt===f.mt)continue;
      const per=f.kind==='busta'?docPeriod(f.rel):null;
      const already=f.kind==='busta'?!!(per&&per.y&&per.m&&IMP.buste.some(b=>b.id===per.y+'-'+pad2(per.m)&&(b.w||'Galileo')===per.w&&b.conf)):impN.has(f.n);   // busta: chiave datore+anno+mese, mai il solo nome
      if(!r&&already&&f.kind!=='altro'){REG.files[f.p]={n:f.n,rel:f.rel,size:f.size,mt:f.mt,kind:f.kind,t:Date.now(),res:'già importato'};boot++;continue}
      if(per&&per.y&&per.m)f.per=per;
      f.st=r?'modificato':'nuovo';items.push(f)}""","""      if(f.kind==='busta'){const per=docPeriod(f.rel);if(per&&per.y&&per.m)f.per=per}
      const st=docStatus(f);
      if(st==='registrato')continue;
      if(st==='importato-prima'){REG.files[f.p]={n:f.n,rel:f.rel,size:f.size,mt:f.mt,kind:f.kind,t:Date.now(),res:'già importato'};boot++;continue}
      f.st=st;items.push(f)}""")
blk=blk.replace("A.scan={t:Date.now(),items,total:found.length,err:''};","A.scan={t:Date.now(),items,all:found,total:found.length,err:''};")
blk=blk.replace("A.scan={t:Date.now(),items:[],total:0,err:String(e&&e.message||e)}","A.scan={t:Date.now(),items:[],all:[],total:0,err:String(e&&e.message||e)}")
assert 'docStatus(f)' in blk
d.t=d.t[:a]+blk+d.t[b:]
d.delfn('importScanItem','listDocs','e1Md','e1Save','e1Free','reportMd')
d.rep("  await listDocs();\n","")
d.fn('scanBox',r'''function scanBox(){
  const sc=A.scan,its=sc?sc.items:[],imp=its.filter(x=>x.kind!=='altro'),oth=its.filter(x=>x.kind==='altro');
  const head=`<div class="ch"><div><h2>Nuovi documenti nella cartella</h2><p>${A.mode==='on'?(sc?`${sc.total} PDF controllati ${esc(fmtDT(sc.t))}`:'Controllo all\'apertura dell\'app'):'«Buste Paga e Contratti» e «Conti e Investimenti», nell\'app desktop'}</p></div>`;
  if(A.mode!=='on')return `<section class="card" id="documenti-nuovi" tabindex="-1">${head}<span class="chip">${ico('pc',13)} app desktop</span></div>
    <div class="empty"><div class="ei">${ico('folder',20)}</div><b>Disponibile nell'app desktop</b><span>All'apertura l'app confronta i PDF della cartella Finanza con il registro <code>App/importati.json</code>. Qui nel browser scegli i PDF in «Importa un documento».</span>
    <button class="btn sm" data-route="impostazioni-installazione" style="margin-top:8px">Come installarla</button></div></section>`;
  const row=(x,i)=>`<div class="file">${ico('file',16)}<span class="fn" title="${esc(x.rel)}"><b>${esc(x.n)}</b><span class="xs mu" style="display:block">${esc(KIND_L[x.kind])}${x.per&&x.per.y?' · '+esc(perLabel(x.per.y,x.per.m)):''} · ${esc(x.st)}${x.mt?' · '+esc(fmtD(new Date(x.mt),{day:'numeric',month:'short',year:'numeric'})):''}</span></span>
     ${x.kind==='altro'?`<button class="btn sm ghost" data-act="scanign" data-i="${i}">Segna come visto</button>`:`<button class="btn sm" data-act="scanimp" data-i="${i}" ${A.scanBusy?'disabled':''}>${x.kind==='busta'?(SMP?'Leggi':'Inserisci'):'Importa'}</button><button class="ib" data-act="scanign" data-i="${i}" aria-label="Ignora ${esc(x.n)}" title="Ignora">${ico('x',15)}</button>`}</div>`;
  return `<section class="card" id="documenti-nuovi" tabindex="-1">${head}<button class="btn sm" data-act="scan" ${A.scanning?'disabled':''}>${ico('refresh',15,A.scanning?'spin':'')} Controlla ora</button></div>
   ${A.scanMsg?`<div class="msg ${A.scanMsg.k}" role="status">${ico(A.scanMsg.k==='ok'?'check':A.scanMsg.k==='info'?'info':'alert',15)}<span>${esc(A.scanMsg.t)}</span></div>`:''}
   ${sc&&sc.err?`<div class="msg ko">${ico('alert',15)}<span>${esc(sc.err)}</span></div>`:''}
   ${imp.length?`<div class="msg info">${ico('info',15)}<span><b>${imp.length} ${imp.length===1?'nuovo documento':'nuovi documenti'} da importare.</b> Gli estratti si importano solo se quadrano; le buste si aprono per la revisione qui sopra.</span>${imp.some(x=>x.kind!=='busta')?`<button class="btn sm pri" data-act="scanall" ${A.scanBusy?'disabled':''}>Importa tutti gli estratti</button>`:''}</div>
     <div class="files">${its.map((x,i)=>x.kind!=='altro'?row(x,i):'').join('')}</div>`
    :sc?`<div class="empty" style="padding:16px"><div class="ei">${ico('check',20)}</div><b>Nessun nuovo documento</b><span>Tutti i PDF sono già nel registro.</span></div>`:'<span class="sk" style="width:100%;height:70px"></span>'}
   ${oth.length?`<div class="eh" style="margin-top:14px">Altri PDF nuovi <span class="mu xs">(non importabili in automatico)</span></div><div class="files">${its.map((x,i)=>x.kind==='altro'?row(x,i):'').join('')}</div>`:''}
   <div class="note">Il registro <code>App/importati.json</code> tiene percorso, dimensione e data di modifica: un PDF sostituito risulta «modificato». I PDF non vengono mai toccati.</div></section>`;
}
function bustaReview(B){
  if(!B)return '';
  if(B.st==='busy')return `<div class="msg info" role="status">${ico('refresh',15,'spin')}<span>${esc(B.msg)}</span></div>${A.bstCtl?'<div class="btns"><button class="btn sm" data-act="bustastop">Interrompi</button></div>':''}`;
  if(B.st==='error')return `<div class="msg ko" role="alert">${ico('alert',15)}<span>${esc(B.fname)}: ${esc(B.msg)}</span></div><div class="btns"><button class="btn sm" data-act="buman">Inserisci a mano</button><button class="btn sm ghost" data-act="bustano">Chiudi</button></div>`;
  const b=B.b||{};
  return `<div class="rev" role="group" aria-label="Controlla i valori della busta">
     <div class="rev-h">${B.src==='ai'?srcChip('ai'):srcChip('man')}<b>${B.src==='ai'?'Valori letti da Claude: controllali con il PDF':'Busta paga: inserimento manuale'}</b>${B.fname?`<span class="mu xs">${esc(B.fname)}</span>`:''}</div>
     ${B.block?`<div class="msg ko" role="alert">${ico('alert',15)}<span><b>Busta non importabile.</b> ${esc(B.block)}. Controlla anno e mese oppure sposta il file nella cartella giusta.</span></div>`:''}
     ${B.per&&B.per.y?`<div class="note">${ico('folder',13)} Periodo dal percorso: ${esc(perLabel(B.per.y,B.per.m))} (${B.per.src==='nome'?'dal nome del file':'anno dalla cartella, mese dal nome'}) · datore ${esc(B.per.w)}</div>`:''}
     ${(B.warn||[]).length?`<ul class="warn">${B.warn.map(w=>`<li>⚠️ ${esc(w)}</li>`).join('')}</ul>`:B.src==='ai'?`<div class="msg ok">${ico('check',15)}<span>Controlli superati: lordo − trattenute ≈ netto, mese e anno plausibili.</span></div>`:''}
     <div class="eg bf">
      <label class="fl"><span>Anno</span><input class="in r" id="bf-y" inputmode="numeric" value="${esc(b.y||'')}"></label>
      <label class="fl"><span>Mese</span><select class="in" id="bf-m">${MESI.map((m,i)=>`<option value="${i+1}" ${b.m===i+1?'selected':''}>${cap(m)}</option>`).join('')}<option value="13" ${b.m===13?'selected':''}>Tredicesima</option></select></label>
      ${BFIELDS.map(([k,l])=>`<label class="fl"><span>${l}${k==='netto'?' *':''}</span><input class="in r" id="bf-${k}" inputmode="decimal" value="${b[k]!=null?esc(fmtIn(b[k])):''}"></label>`).join('')}
     </div>
     <div class="btns"><button class="btn pri sm" data-act="bustaok">${ico('check',15)} Conferma e salva</button><button class="btn sm" data-act="bustano">Annulla</button></div>
     <div class="note" style="margin-top:6px">Si salva solo dopo la tua conferma: una busta letta da Claude e confermata diventa «Verificata»; se l'accredito sull'estratto coincide, lo stipendio del mese è «Certo».</div></div>`;
}
const DOC_K=[['auto','Automatico'],['bp','Estratto BancoPosta'],['tr','Estratto Trade Republic'],['busta','Busta paga']];
function importBox(){
  const k=DOC_K.some(x=>x[0]===A.docKind)?A.docKind:'auto',msg=m=>m?`<div class="msg ${m.k}" role="status">${m.k==='info'?ico('refresh',15,'spin'):ico(m.k==='ok'?'check':'alert',15)}<span>${esc(m.t)}</span></div>`:'';
  return `<section class="card" id="documenti-importa" tabindex="-1"><div class="ch"><div><h2>Importa un documento</h2><p>Un solo ingresso per estratti e buste: il tipo si riconosce dal percorso, dal testo del PDF o dal nome. I PDF restano sul dispositivo.</p></div></div>
   <div class="pill doc-k" role="group" aria-label="Tipo di documento">${DOC_K.map(([v,l])=>`<button id="dk-${v}" data-act="dockind" data-v="${v}" aria-pressed="${v===k}">${l}</button>`).join('')}</div>
   <div class="btns"><label class="btn pri fbtn">${ico('up',16)} Scegli PDF<input type="file" class="sr" id="doc-file" accept="application/pdf,.pdf" multiple data-act="docfile" aria-label="Scegli uno o più PDF da importare (${esc(DOC_K.find(x=>x[0]===k)[1])})"></label><button class="btn" id="buman" data-act="buman">${ico('plus',15)} Busta a mano</button></div>
   ${msg(A.docMsg)}${msg(A.bpMsg)}${msg(A.trMsg)}${bustaReview(A.bst)}
   <div class="note">Estratti BancoPosta e Trade Republic: importati solo se quadrano con i totali stampati; movimenti deduplicati, IBAN e codici tolti dalle descrizioni. Buste: ${SMP?'Claude legge le pagine come immagini, solo su tuo clic, poi confermi tu':'inserimento manuale (Claude non è disponibile in questa vista)'}. Dopo l'importazione: <button class="lnk" data-route="fonti-cambiamenti">cosa è cambiato</button>.</div></section>`;
}
function archiveBox(){
  const bs=IMP.stmts.slice().sort((a,b)=>a.al<b.al?1:-1),bu=IMP.buste.slice().sort((a,b)=>a.id<b.id?1:-1),R=Object.values(REG.files),nIgn=R.filter(r=>r.res==='ignorato'||r.res==='visto').length,nImp=R.filter(r=>/importato/.test(r.res)).length;
  const rng=s=>esc(fmtD(parseISO(s.dal),{day:'numeric',month:'short',year:'2-digit'}))+' – '+esc(fmtD(parseISO(s.al),{day:'numeric',month:'short',year:'2-digit'}));
  return `<section class="card" id="documenti-archivio" tabindex="-1"><div class="ch"><div><h2>Archivio</h2><p>Estratti e buste importati. Rimuoverli toglie i dati dall'app, il PDF resta dov'è.</p></div><span class="chip">${nImp} nel registro · ${nIgn} ignorati</span></div>
   <div class="eh">${ico('file',14)} Estratti conto (${bs.length})</div>
   ${bs.length?`<div class="list">${bs.map(s=>`<div class="li"><span class="av" style="--c:var(--ok)">${ico('check',18)}</span>
     <span class="ln"><b>${s.acc==='tr'?'Trade Republic':'BancoPosta'} · ${rng(s)}</b><span class="mu xs">${s.n} movimenti · saldo ${eur2(s.ini)} → ${eur2(s.fin)} · quadrato${s.fname?' · '+esc(s.fname):''}</span></span>
     ${A.delSt===s.id?`<span class="btns" style="margin:0"><button class="btn sm danger" id="delst-ok" data-act="delstok" data-id="${esc(s.id)}">Rimuovi</button><button class="btn sm" data-act="delstno">Annulla</button></span>`:`<button class="ib" data-act="delst" data-id="${esc(s.id)}" aria-label="Rimuovi l'estratto ${esc(s.dal)} – ${esc(s.al)}" title="Rimuovi">${ico('trash',16)}</button>`}</div>`).join('')}</div>`
    :`<div class="empty" style="padding:12px"><span>Nessun estratto importato: i grafici usano i dati aggregati dei report (${esc(REP_T)}).</span></div>`}
   <div class="eh" style="margin-top:14px">${ico('file',14)} Buste paga salvate (${bu.length})</div>
   ${bu.length?`<div class="list">${bu.slice(0,24).map(b=>`<div class="li"><span class="ln"><b>${esc(ymLabel(b.id,true))}</b><span class="mu xs">${b.lordo!=null?'lordo '+eur2(b.lordo)+' · ':''}${b.warn.length?'⚠️ '+esc(b.warn[0]):'controlli ok'}</span></span><span class="lv">${eur2(b.netto)} ${fc(incObs(b.id).list.find(o=>/^busta\|/.test(o.id)),{sm:true})}</span>
     <button class="ib" data-act="delbu" data-id="${esc(b.id)}" aria-label="Elimina la busta di ${esc(ymLabel(b.id,true))}" title="Elimina">${ico('trash',16)}</button></div>`).join('')}</div>${bu.length>24?`<div class="note">E altre ${bu.length-24} buste.</div>`:''}`
    :`<div class="empty" style="padding:12px"><span>Nessuna busta salvata. Le 17 buste lette da Claude si confermano nella <button class="lnk" data-route="cash-riconciliazione">riconciliazione stipendi</button>.</span></div>`}</section>`;
}
function reportBox(){
  const ms=e1Months();
  return `<section class="card" id="documenti-report" tabindex="-1"><div class="ch"><div><h2>Report</h2><p>Un solo motore, tre modalità, la stessa legenda delle fonti</p></div></div>
   <div class="list">
    <div class="li"><span class="av" style="--c:var(--pri)">${ico('cal',18)}</span><span class="ln"><b>Report mensile</b><span class="mu xs">Entrate, spese, patrimonio, obiettivi, fondo auto, crediti, interessi, giorno di paga</span></span>
     <select class="in sel" id="rp-mk" aria-label="Mese del report mensile">${ms.map(k=>`<option value="${k}">${esc(ymLabel(k,true))}</option>`).join('')}</select><button class="btn sm" id="rp-mensile" data-act="rpmensile">Apri</button></div>
    <div class="li"><span class="av" style="--c:var(--pri)">${ico('file',18)}</span><span class="ln"><b>Report completo</b><span class="mu xs">Tutte le sezioni, periodo a scelta: PDF, HTML, Markdown, CSV o pacchetto .zip</span></span><button class="btn sm pri" id="rp-completo" data-route="report-completo" aria-haspopup="dialog">Apri</button></div>
    <div class="li"><span class="av" style="--c:var(--pri)">${ico('refresh',18)}</span><span class="ln"><b>Stato app finanze.md</b><span class="mu xs">Scritto in automatico in Report e Analisi a ogni salvataggio${A.ready?(A.synced?' · ultimo '+esc(fmtDT(A.synced)):''):' (app desktop)'}</span></span><button class="btn sm" id="rp-stato" data-route="report-stato" aria-haspopup="dialog">Anteprima</button></div>
   </div></section>`;
}
function filesBox(){
  if(A.mode!=='on')return `<section class="card" id="documenti-file" tabindex="-1"><div class="ch"><div><h2>Cartella Finanza</h2><p>Report e Analisi, piano PAC</p></div><span class="chip">${ico('pc',13)} app desktop</span></div>
    <div class="empty" style="padding:14px"><span>Nell'app desktop qui trovi i file di «Report e Analisi», «Apri cartella» e «Apri il piano PAC».</span><button class="btn sm" data-route="impostazioni-cartella" style="margin-top:8px">Configura la cartella</button></div></section>`;
  const rep=A.reports;
  return `<section class="card" id="documenti-file" tabindex="-1"><div class="ch"><div><h2>Cartella Finanza</h2><p id="sync-st">${syncText()}</p></div></div>
   <div class="btns" style="margin-top:0"><button class="btn sm" data-act="openfolder">${ico('folder',15)} Apri cartella</button><button class="btn sm" data-act="openplan">${ico('file',15)} Apri il piano PAC</button><button class="btn sm" data-act="reload">${ico('refresh',15)} Ricarica</button></div>
   <div class="eh" style="margin-top:14px">${ico('folder',15)} Report e Analisi <span class="mu xs">(sola lettura)</span></div>
   ${rep==null?'<span class="sk" style="width:100%;height:80px"></span>':rep.length?`<div class="files">${rep.map((f,i)=>`<div class="file">${ico('file',16)}<span class="fn" title="${esc(f.n)}">${esc(f.n)}</span>${f.n==='Stato app finanze.md'?'<span class="chip sm ac">dall\'app</span>':''}<span class="xs mu">${f.mt?esc(fmtD(new Date(f.mt),{day:'numeric',month:'short'})):''}</span><button class="btn sm ghost" data-act="openfile" data-i="${i}" aria-label="Apri ${esc(f.n)}">${ico('ext',14)}</button></div>`).join('')}</div>`
   :`<div class="empty" style="padding:16px"><span>${A.repErr?'Cartella non leggibile: '+esc(A.repErr):'Nessun file in Report e Analisi.'}</span></div>`}
   <div class="note">I valori dei report dell'app sono marcati «⚠️ da verificare». I file dell'utente non vengono mai modificati. Percorso e permessi: <button class="lnk" data-route="impostazioni-cartella">Impostazioni</button>.</div></section>`;
}
function dataBox(){
  const P=S.exportPriv;
  return `<section class="card" id="documenti-dati" tabindex="-1"><div class="ch"><div><h2>Salvataggio e dati</h2><p>Sempre salvato nel browser${A.ready?' e nella cartella Finanza':''}</p></div></div>
    <div class="eh">${ico('shield',14)} Privacy di ogni export <span class="mu xs">(salvataggio nell'app e report)</span></div>
    <div class="chk"><label><span class="ck"><input type="checkbox" id="priv-movs" data-act="priv" data-f="movs" ${P.movs?'checked':''}><span class="ckb">${ico('check',14)}</span></span><span class="ct2"><b>Includi i movimenti</b><span>Estratti e movimenti nella versione salvata nell'app e l'elenco movimenti nel report</span></span></label>
     <label><span class="ck"><input type="checkbox" id="priv-buste" data-act="priv" data-f="buste" ${P.buste?'checked':''}><span class="ckb">${ico('check',14)}</span></span><span class="ct2"><b>Includi il dettaglio delle buste paga</b><span>Lordo, trattenute, IRPEF, ferie: per default esclusi ovunque</span></span></label></div>
    <div class="list">
     <div class="li"><span class="ln"><b>Salva nell'app</b><span class="mu xs">${ART?'Registra una nuova versione dell\'artefatto con i dati attuali, per ritrovarli su altri dispositivi.':'Disponibile quando la pagina è aperta come artefatto in Claude.'}</span></span><button class="btn pri sm" data-act="publish" ${ART?'':'disabled'}>${ico('save',15)} Salva nell'app</button></div>
     <div class="li"><span class="ln"><b>Esporta</b><span class="mu xs">Copia lo stato completo in formato JSON negli appunti.</span></span><button class="btn sm" data-act="copy">${ico('copy',15)} Copia JSON</button></div>
     <div class="li"><span class="ln"><b>Ripristina valori iniziali</b><span class="mu xs">Voci, PAC e parametri tornano ai dati di partenza. Storico e cartella restano.</span></span>${A.resetAsk?'':`<button class="btn sm danger" id="rs" data-act="reset">${ico('undo',15)} Ripristina</button>`}</div>
    </div>
    ${A.resetAsk?`<div class="conf" role="alert" style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;padding:12px;border-radius:12px;background:var(--kobg);margin-top:8px">${ico('alert',16)}<span style="flex:1">Confermi il ripristino? Le modifiche attuali andranno perse.</span><button class="btn sm danger" id="rsok" data-act="resetok">Ripristina</button><button class="btn sm" data-act="resetno">Annulla</button></div>`:''}
    <div id="copybox"></div>
    <details class="imp"><summary>${ico('up',15)} Importa da JSON</summary><div style="margin-top:10px"><textarea class="in" id="imp-t" aria-label="JSON da importare" placeholder="Incolla qui un JSON esportato"></textarea>
     <div class="btns"><button class="btn sm" data-act="import">Importa</button><span class="xs mu" id="imp-m" role="status"></span></div></div></details></section>`;
}
function chgLink(){const c=A.chg;if(!c)return '';const same=Math.abs(c.tot1-c.tot0)<0.005,n=c.items.length+c.inc.length;
  return `<div class="msg ok chg-l" role="status">${ico('check',15)}<span><b>Importazione completata</b> (${esc(c.docs.join(', ')||'documenti')}): ${n} ${n===1?'valore aggiornato':'valori aggiornati'}, totale ${same?'invariato':esc(eur2(c.tot0))+' → '+esc(eur2(c.tot1))}.</span><button class="btn sm" data-route="fonti-cambiamenti">Cosa è cambiato</button></div>`}
function vDocs(v){
  let h=pageHead('Documenti','Tutto ciò che entra da un file o esce come file: importazione, nuovi PDF, archivio, report, cartella ed export.');
  h+=chgLink()+Alert.banner('docs');
  h+=importBox()+scanBox()+archiveBox();
  h+=`<div class="grid g-2">${reportBox()}${filesBox()}</div>`;
  h+=dataBox();
  v.innerHTML=h;
}
function vChat(v){
  v.innerHTML=pageHead('Chiedi ai tuoi dati','Domande in linguaggio naturale: Claude legge solo i dati aggregati dell\'app tramite funzioni.')+askBox();
  A.mounts.push(paintChat);
}''')
d.delfn('e1Box','vTools','TOOLS_G','ntfBox','vSet','deskBox','cfLink')
# Panoramica: «Cosa è cambiato» in forma di collegamento (il riquadro completo è in Fonti)
d.rep("  h+=`<div style=\"margin-top:26px\">${chgBox()}${relBox(false)}${todoBox()}</div>`;","  h+=`<div style=\"margin-top:26px\">${chgLink()}${relBox(false)}${todoBox()}</div>`;")
# ACT: rimozioni e nuove azioni
for name in ['toolsg','trdesk','e1copy','e1save','e1ok','e1no','bpdesk','budesk']:
    d.sub(r"^  "+name+r":.*\n(?:    .*\n)*",'',1)
d.sub(r"^  center:.*\n    go\('mkt'\).*\n",'',1)
d.sub(r"^  gorata:.*\n",'',1)
d.sub(r"^  showkey:.*\n",'',1)
d.sub(r"^  install:async\(\)=>.*\n",'',1)
d.sub(r"^  activate:\(\)=>activate\(\),\n",'',1)
d.sub(r"^  manage:async\(\)=>.*\n",'',1)
d.rep("  scanimp:async b=>{const it=A.scan&&A.scan.items[+b.dataset.i];if(!it)return;A.scanBusy=true;render();\n    try{const ok=await importScanItem(it);if(ok)A.scan.items=A.scan.items.filter(x=>x!==it)}finally{A.scanBusy=false}render()},",
      "  scanimp:async b=>{const it=A.scan&&A.scan.items[+b.dataset.i];if(!it)return;A.scanBusy=true;render();\n    try{await docImport(it)}finally{A.scanBusy=false}render()},")
d.rep("for(const it of A.scan.items.filter(x=>x.kind==='bp'||x.kind==='tr')){const r=await importScanItem(it);if(r){ok++;A.scan.items=A.scan.items.filter(x=>x!==it)}else ko++}",
      "for(const it of A.scan.items.filter(x=>x.kind==='bp'||x.kind==='tr')){const r=await docImport(it);if(r)ok++;else ko++}")
d.rep("${ko?', '+ko+' non importati (vedi il messaggio in Entrate e spese)':''}","${ko?', '+ko+' non importati (vedi il messaggio in «Importa un documento»)':''}")
d.rep("  buman:()=>{","  dockind:b=>{if(!DOC_K.some(x=>x[0]===b.dataset.v))return;A.docKind=b.dataset.v;render();const n=$('#dk-'+A.docKind);if(n)n.focus()},\n  rpmensile:b=>{const s=$('#rp-mk');go('report-mensile-'+(s&&/^\\d{4}-\\d{2}$/.test(s.value)?s.value:e1Months()[0]),{back:b.id})},\n  mddfocus:()=>{const el=$('#mdd-n');if(el){el.scrollIntoView({block:'center'});el.focus()}toast('Nel browser i prezzi non si scaricano: inserisci qui il drawdown a mano','info',4200)},\n  qavalues:()=>{if(A.ready)return refreshMarket(true)},\n  buman:()=>{if(A.tab!=='docs')go('documenti-importa');")
d.rep("""    else if(act==='trfile'){const f=el.files&&el.files[0];el.value='';if(f)fileBytes(f).then(b=>importTR(b,f.name)).catch(x=>toast('Import non riuscito: '+(x&&x.message||x),'ko',5000))}
    else if(act==='bpfile'){const fs=Array.from(el.files||[]);el.value='';(async()=>{for(const f of fs)await importBP(await fileBytes(f),f.name)})().catch(x=>toast('Import non riuscito: '+(x&&x.message||x),'ko',5000))}
    else if(act==='bufile'){const f=el.files&&el.files[0];el.value='';if(f)fileBytes(f).then(b=>importBusta(b,f.name)).catch(x=>toast('Lettura non riuscita: '+(x&&x.message||x),'ko',5000))}
""","""    else if(act==='docfile'){const fs=Array.from(el.files||[]),k=A.docKind||'auto';el.value='';(async()=>{for(const f of fs)await docImport(f,k)})().catch(x=>toast('Import non riuscito: '+(x&&x.message||x),'ko',5000))}
""")
d.rep("    else if(act==='e1k'){A.e1k=el.value;A.e1Ask=null;render()}\n","")
d.rep("    else if(act==='pubex'){A.pubIncl=!el.checked;if(A.pubIncl)toast('Buste paga e movimenti verranno inclusi nella versione salvata nell\\'app','info',4200)}\n",
      "    else if(act==='priv'){const f=el.dataset.f;if(f!=='movs'&&f!=='buste')return;S.exportPriv[f]=el.checked;persist();if(A.rp.open)rpPaint();toast(el.checked?(f==='movs'?'Movimenti inclusi negli export':'Dettaglio buste incluso negli export'):'Escluso dagli export','info')}\n")
d.rep("const st=exportState();if(A.pubIncl)st.imp=IMP;   // per impostazione predefinita buste e movimenti restano fuori",
      "const st=exportState(),pv=S.exportPriv;   // privacy unica (S.exportPriv): per impostazione predefinita buste e movimenti restano fuori\n      if(pv.movs||pv.buste)st.imp=Object.assign({},IMP,{stmts:pv.movs?IMP.stmts:[],movs:pv.movs?IMP.movs:[],ovr:pv.movs?IMP.ovr:{},ai:pv.movs?IMP.ai:{},buste:pv.buste?IMP.buste:[]});")
d.rep("  bustano:()=>{A.bst=null;render()},","  bustano:()=>{A.bst=null;A.pendBu=null;render()},")
d.rep("  reload:async()=>{A.reports=null;render();await loadFolder();render();toast('Cartella ricaricata','info')}","  reload:async()=>{A.reports=null;render();await loadFolder();render();toast('Cartella ricaricata','info')},\n  delstno:()=>{A.delSt=null;render()}")
d.sub(r"^  delstno:\(\)=>\{A\.delSt=null;render\(\)\},\n",'',1)
d.save()
