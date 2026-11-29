import re
P='/home/claude/finanze/index.html'
s=open(P).read()
core=open('/home/claude/pdftest/core.js').read()
mod=open('/home/claude/pdftest/mod.js').read()
view=open('/home/claude/pdftest/view.js').read()
def rep(old,new,cnt=1):
    global s
    n=s.count(old)
    assert n==cnt,(n,old[:80])
    s=s.replace(old,new)

# 1 manifest
rep('{"permissions":["full-access","notifications","menu-bar"]}','{"permissions":["full-access","notifications","menu-bar"],"capabilities":{"sample":{"images":true}}}')

# 2 CSS nav + new section
rep('width:min(100%,480px);height:calc(78px + env(safe-area-inset-bottom));\n  padding:0 18px env(safe-area-inset-bottom);display:grid;grid-template-columns:1fr 1fr 92px 1fr 1fr;',
    'width:min(100%,520px);height:calc(78px + env(safe-area-inset-bottom));\n  padding:0 8px env(safe-area-inset-bottom);display:grid;grid-template-columns:repeat(3,minmax(0,1fr)) 84px repeat(3,minmax(0,1fr));')
rep('.nb .ic{width:27px;height:27px}','.nb .ic{width:26px;height:26px}')
rep('.fab{justify-self:center;margin-top:-46px;width:70px;height:70px;','.fab{justify-self:center;margin-top:-46px;width:66px;height:66px;')
css='''
/* =====================================================================
   14. ENTRATE E SPESE: fonti, KPI, barre categorie, semaforo, movimenti
   ===================================================================== */
.src{display:inline-flex;align-items:center;padding:0 7px;border-radius:99px;font-size:10.5px;font-weight:600;line-height:17px;white-space:nowrap;vertical-align:1px;background:var(--well);color:var(--tx2);border:1px solid transparent;cursor:help}
.src.s-e{background:var(--okbg);color:var(--oktx)}
.src.s-b{background:var(--acbg);color:var(--actx)}
.src.s-r{background:transparent;color:var(--tx2);border-color:var(--line2)}
.src.s-m{background:transparent;color:var(--tx2);border:1px dashed var(--line2)}
.src.s-ai{background:var(--wabg);color:var(--watx)}
.stt-l .src{margin-left:6px}
.kpis{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px;margin-bottom:6px}
.kpis.two{grid-template-columns:repeat(2,minmax(0,1fr));margin-bottom:16px}
.kpis>div{display:flex;flex-direction:column;gap:3px;padding:12px 14px;border-radius:16px;background:var(--well);min-width:0}
.kpis b{font-size:19px;font-weight:700;letter-spacing:-.01em;font-variant-numeric:tabular-nums}
.inl{display:flex;gap:16px;align-items:flex-end;flex-wrap:wrap;margin-top:14px;padding-top:14px;border-top:1px solid var(--line)}
.lv-s{display:flex;gap:4px;justify-content:flex-end;align-items:center;margin-top:4px;font-weight:400}
.tw{overflow-x:auto;margin:0 -4px;padding:0 4px}
.tbl td .src{margin-left:4px}
.hb{display:flex;flex-direction:column;gap:11px}
.hb-r{display:grid;grid-template-columns:minmax(0,1.15fr) minmax(0,1fr) auto;gap:12px;align-items:center;font-size:13.5px}
.hb-l{overflow:hidden;text-overflow:ellipsis;white-space:nowrap;color:var(--tx2)}
.hb-b{position:relative;height:8px;border-radius:99px;background:var(--track)}
.hb-b i{position:absolute;left:0;top:0;bottom:0;border-radius:99px;background:var(--pri)}
.hb-b .mk{position:absolute;top:-4px;bottom:-4px;width:3px;border-radius:2px;background:var(--tx);transform:translateX(-1px)}
.hb-r b{font-variant-numeric:tabular-nums;text-align:right;white-space:nowrap;min-width:60px}
.sem{display:inline-block;width:12px;height:12px;border-radius:50%;background:var(--mu2);vertical-align:-1px;flex:none}
.sem.ok{background:var(--ok)} .sem.wa{background:var(--wa)} .sem.ko{background:var(--ko)}
.sem-row{display:flex;gap:12px;align-items:flex-start;padding:12px 0}
.sem-row>span:first-child{padding-top:4px}
.sem-row .ln{display:flex;flex-direction:column;gap:3px}
.sem-t td{padding:10px 6px}
.pp{display:flex;flex-wrap:wrap;gap:6px 8px;margin-bottom:12px}
.pp span{font-size:12.5px;color:var(--tx2);background:var(--well);border-radius:10px;padding:5px 10px}
.pp b{color:var(--tx);font-weight:600}
.msg{display:flex;gap:10px;align-items:center;flex-wrap:wrap;padding:10px 14px;border-radius:14px;font-size:13.5px;margin:4px 0 10px;background:var(--acbg);color:var(--tx)}
.msg>span{flex:1;min-width:180px}
.msg.info .ic{color:var(--pri)}
.msg.ok{background:var(--okbg)} .msg.ok .ic{color:var(--oktx)}
.msg.ko{background:var(--kobg)} .msg.ko .ic{color:var(--kotx)}
.msg.wa{background:var(--wabg)} .msg.wa .ic{color:var(--watx)}
.fbtn{position:relative;cursor:pointer}
.fbtn:focus-within{outline:2px solid var(--tx);outline-offset:2px}
.rev{border:1px solid var(--line2);border-radius:18px;padding:16px;margin:6px 0 4px}
.rev-h{display:flex;gap:8px;align-items:center;flex-wrap:wrap;margin-bottom:12px}
.warn{margin:0 0 12px;padding:10px 14px;list-style:none;border-radius:12px;background:var(--wabg);color:var(--watx);font-size:13px;display:flex;flex-direction:column;gap:4px}
.eg.bf{grid-template-columns:repeat(3,minmax(0,1fr))}
.mvf{display:grid;grid-template-columns:minmax(0,1.6fr) minmax(0,1fr) minmax(0,1fr);gap:10px;margin-bottom:8px}
.mvl{display:flex;flex-direction:column}
.mv{display:grid;grid-template-columns:76px minmax(0,1fr) 232px 100px;gap:12px;align-items:center;padding:7px 0;border-bottom:1px solid var(--line);font-size:13.5px}
.mv:last-child{border-bottom:0}
.mv-d{color:var(--mu);font-size:12.5px;font-variant-numeric:tabular-nums}
.mv-t{overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.mv-c{display:flex;gap:6px;align-items:center;min-width:0}
.mv-c select{min-height:36px;padding:5px 30px 5px 10px;font-size:13px;flex:1;min-width:0}
.mv-a{text-align:right;font-variant-numeric:tabular-nums;white-space:nowrap}
.mv.tr .mv-t,.mv.tr .mv-a{color:var(--mu)}
.sel{width:auto;min-height:38px;font-size:13.5px}
@media (max-width:640px){
  .kpis{grid-template-columns:1fr 1fr} .kpis>div:nth-child(3){grid-column:1/-1}
  .eg.bf{grid-template-columns:1fr 1fr}
  .mvf{grid-template-columns:1fr 1fr} .mvf .search{grid-column:1/-1}
  .mv{grid-template-columns:minmax(0,1fr) auto;grid-template-areas:"t a" "d c";row-gap:4px}
  .mv-d{grid-area:d} .mv-t{grid-area:t} .mv-a{grid-area:a} .mv-c{grid-area:c;justify-self:end;width:min(100%,230px)}
  .hide-s{display:none}
  .hb-r{grid-template-columns:minmax(0,1fr) 64px auto;gap:10px}
  .bnav{padding:0 4px env(safe-area-inset-bottom);grid-template-columns:repeat(3,minmax(0,1fr)) 76px repeat(3,minmax(0,1fr))}
  .fab{width:62px;height:62px}
}
'''
rep('''
/* =====================================================================
   12. RICEVUTA, TOOLTIP, TOAST, MOVIMENTO''',css+'''
/* =====================================================================
   12. RICEVUTA, TOOLTIP, TOAST, MOVIMENTO''')

# 3 icons
rep("  fab:'<path d=","""  nCash:'<rect class="f" x="3.5" y="7" width="17" height="13" rx="3.5"/><path d="M6 7l8.6-3.1a1.6 1.6 0 0 1 2.1 1.5V7"/><path class="i" d="M15.5 13.5h2"/>',
  nGoal:'<circle class="f" cx="12" cy="12" r="8.5"/><circle class="i" cx="12" cy="12" r="4.6"/><circle class="i" cx="12" cy="12" r="1"/>',
  fab:'<path d=""")

# 4 DEF + migrate
rep("folder:'~/OneDrive/Finanza',notified:'',reminded:'',snaps:[],ts:0,theme:'auto'\n};","folder:'~/OneDrive/Finanza',notified:'',reminded:'',snaps:[],ts:0,theme:'auto',\n  inc:{dov:1500}\n};")
rep("  if(THEMES.includes(o.theme))s.theme=o.theme;","  if(THEMES.includes(o.theme))s.theme=o.theme;\n  if(o.inc&&Number.isFinite(+o.inc.dov)&&+o.inc.dov>=0)s.inc.dov=r2(+o.inc.dov);")

# 5 insert modules before section 8
marker='''/* =====================================================================
   8. INTERFACCIA: guscio, navigazione, toast'''
rep(marker,'/* =====================================================================\n   18b. PARSER ESTRATTI (logica pura, testata in Node sui PDF reali)\n   ===================================================================== */\n'+core+'\n'+mod+'\n'+view+'\n'+marker)

# 6 tabs/nav/shell/render
rep("const TABS=[['home','Panoramica','home'],['mkt','Mercati','mkt'],","const TABS=[['home','Panoramica','home'],['cash','Entrate e spese','wallet'],['mkt','Mercati','mkt'],")
rep("/* Nav in basso: 4 voci + pulsante centrale (Obiettivo si apre da Azioni rapide e dagli obiettivi) */\nconst NAV=[['home','Panoramica','nHome'],['mkt','Mercati e trigger','nStat'],['pac','Piano di accumulo','nDoc'],['set','Profilo e impostazioni','nUser']];",
    "/* Nav in basso: 3 voci + pulsante centrale + 3 voci */\nconst NAV=[['home','Panoramica','nHome'],['cash','Entrate e spese','nCash'],['mkt','Mercati e trigger','nStat'],['pac','Piano di accumulo','nDoc'],['goal','Obiettivo e simulatore','nGoal'],['set','Profilo e impostazioni','nUser']];")
rep("${nb(NAV[0])}${nb(NAV[1])}<button class=\"fab\" id=\"fab\" data-act=\"center\">${ico('fab',30)}</button>${nb(NAV[2])}${nb(NAV[3])}</nav>",
    "${NAV.slice(0,3).map(nb).join('')}<button class=\"fab\" id=\"fab\" data-act=\"center\">${ico('fab',30)}</button>${NAV.slice(3).map(nb).join('')}</nav>")
rep("""    if(b.dataset.tab==='mkt')b.setAttribute('aria-label','Mercati e trigger'+(tr.active?' (trigger attivo)':''))});""",
"""    if(b.dataset.tab==='mkt')b.setAttribute('aria-label','Mercati e trigger'+(tr.active?' (trigger attivo)':''));
    if(b.dataset.tab==='cash'){const late=!!salaryLate(),cd=b.querySelector('.ndot');if(late&&!cd)b.insertAdjacentHTML('beforeend','<span class="ndot" aria-hidden="true"></span>');if(!late&&cd)cd.remove();b.setAttribute('aria-label','Entrate e spese'+(late?' (stipendio non ancora arrivato)':''))}});""")
rep("const fn={home:vHome,mkt:vMkt,pac:vPac,goal:vGoal,set:vSet}[A.tab]||vHome;","const fn={home:vHome,cash:vCash,mkt:vMkt,pac:vPac,goal:vGoal,set:vSet}[A.tab]||vHome;")

# 7 home banner
rep("""    <button class="btn pri" data-goto="mkt">Apri Mercati</button></div>`}
  // griglia icone""","""    <button class="btn pri" data-goto="mkt">Apri Mercati</button></div>`}
  h+=lateBanner();
  // griglia icone""")

# 8 goal D1
rep("""    <div class="note">Rendimento costante, interesse composto mensile, nessuna tassa né inflazione. Scenari: pessimista e ottimista a −2 e +2 punti dal rendimento base. È una stima, non una previsione.</div></section>""",
"""    ${d1Mini()}
    <div class="note">Rendimento costante, interesse composto mensile, nessuna tassa né inflazione. Scenari: pessimista e ottimista a −2 e +2 punti dal rendimento base. È una stima, non una previsione.</div></section>""")
rep("function paintGoal(){","""function d1Mini(){
  const ds=measuredSaving(),diff=r2(ds.v-S.saving);
  return `<div class="well" id="d1" style="margin-top:4px"><div style="display:flex;justify-content:space-between;gap:10px;align-items:baseline;flex-wrap:wrap"><b class="sm">Risparmio misurato ${srcChip(ds.src)}</b><b>${eur2(ds.v)}/mese</b></div>
   <div class="xs mu" style="margin-top:4px">${esc(cap(ds.note))}. Differenza dal valore qui sopra: <b class="${diff<-0.5?'ko':diff>0.5?'ok':''}">${sgn(diff,eur2)}</b>.</div>
   <div class="btns" style="margin-top:10px"><button class="btn sm" data-act="usemeas">Usa il valore misurato</button><button class="btn sm ghost" data-goto="cash">Entrate e spese</button></div></div>`;
}
function paintGoal(){""")

# 9 publish option
rep("""<button class="btn pri sm" data-act="publish" ${ART?'':'disabled'}>${ico('save',15)} Salva nell'app</button></div>""",
"""<button class="btn pri sm" data-act="publish" ${ART?'':'disabled'}>${ico('save',15)} Salva nell'app</button></div>
     <label class="sw" style="padding:4px 0 10px"><input type="checkbox" id="pub-ex" data-act="pubex" ${A.pubIncl?'':'checked'}><span class="sm">Escludi buste paga e movimenti dalla versione salvata nell'app</span></label>""")
rep("""      c.querySelector('#state').textContent=JSON.stringify(exportState()).replace(/</g,'\\\\u003c');""",
"""      const st=exportState();if(A.pubIncl)st.imp=IMP;   // per impostazione predefinita buste e movimenti restano fuori
      c.querySelector('#state').textContent=JSON.stringify(st).replace(/</g,'\\\\u003c');""")

# 10 events
rep("""    else if(act==='tdkey'){""","""    else if(act==='bpfile'){const fs=Array.from(el.files||[]);el.value='';(async()=>{for(const f of fs)await importBP(await fileBytes(f),f.name)})().catch(x=>toast('Import non riuscito: '+(x&&x.message||x),'ko',5000))}
    else if(act==='bufile'){const f=el.files&&el.files[0];el.value='';if(f)importBusta(null,f.name,f).catch(x=>toast('Lettura non riuscita: '+(x&&x.message||x),'ko',5000))}
    else if(act==='mcat'){const id=el.dataset.id,m=IMP.movs.find(x=>x.id===id);if(!m||!CAT_OK(el.value))return;if(el.value===m.c)delete IMP.ovr[id];else IMP.ovr[id]=el.value;delete IMP.ai[id];persistImp();render()}
    else if(act==='c1m'){A.c1m=el.value;render()}
    else if(act==='mvc'||act==='mvm'){if(act==='mvc')A.mvC=el.value;else A.mvM=el.value;const l=$('#mv-list');if(l)l.innerHTML=mvListHtml()}
    else if(act==='pubex'){A.pubIncl=!el.checked;if(A.pubIncl)toast('Buste paga e movimenti verranno inclusi nella versione salvata nell\\'app','info',4200)}
    else if(act==='tdkey'){""")
rep("""else if(t.dataset.filter==='voci')filterVoci(t.value)});""","""else if(t.dataset.filter==='voci')filterVoci(t.value);else if(t.dataset.filter==='mv'){A.mvQ=t.value;const l=$('#mv-list');if(l)l.innerHTML=mvListHtml()}});""")
rep("function go(t){if(!TABS.some(x=>x[0]===t))return;A.tab=t;A.del=null;A.resetAsk=false;","function go(t){if(!TABS.some(x=>x[0]===t))return;A.tab=t;A.del=null;A.delSt=null;A.resetAsk=false;")

# 11 ACT additions: insert before section 15
acts='''/* Azioni della sezione Entrate e spese */
Object.assign(ACT,{
  bpdesk:async b=>{const f=A.docs&&A.docs.bp[+b.dataset.i];if(!f)return;b.disabled=true;try{await importBP(await deskBytes(f.p),f.n)}catch(e){A.bpMsg={k:'ko',t:f.n+': '+(e&&e.message||e)};render()}},
  budesk:async b=>{const f=A.docs&&A.docs.bu[+b.dataset.i];if(!f)return;try{await importBusta(await deskBytes(f.p),f.n)}catch(e){A.bst={st:'error',fname:f.n,msg:String(e&&e.message||e)};render()}},
  buman:()=>{const d=new Date();d.setDate(1);d.setMonth(d.getMonth()-1);A.bst={st:'review',src:'man',fname:'',b:{y:d.getFullYear(),m:d.getMonth()+1},warn:[]};render();const el=$('#bf-netto');if(el)el.focus()},
  bustano:()=>{A.bst=null;render()},
  bustastop:()=>{if(A.bstCtl)A.bstCtl.abort()},
  bustaok:()=>{
    const B=A.bst;if(!B)return;const b=bustaFromForm();if(!b){toast('Controlla i valori evidenziati','ko');return}
    if(b.netto==null){toast('Il netto è obbligatorio','ko');const el=$('#bf-netto');if(el)el.focus();return}
    const warn=validateBusta(b,B.fname).filter(w=>!/già una busta/.test(w));
    const o=cleanBusta(Object.assign({},b,{src:B.src,fname:B.fname,warn,t:Date.now()}));if(!o){toast('Mese o anno non validi','ko');return}
    IMP.buste=IMP.buste.filter(x=>x.id!==o.id);IMP.buste.push(o);persistImp();A.bst=null;render();
    showReceipt({title:'Busta salvata!',sub:o.src==='ai'?'Valori letti da Claude e confermati da te.':'Valori inseriti a mano.',amtL:'Netto del mese',amt:eur2(o.netto),c:'var(--pri)',icon:'qRata',
      who:esc(ymLabel(o.id,true)),whoSub:o.src==='ai'?'AI ⚠️ da verificare':'manuale',rows:[['Lordo',o.lordo!=null?eur2(o.lordo):'—'],['Trattenute',o.tratt!=null?eur2(o.tratt):'—'],['Controlli',o.warn.length?'⚠️ '+esc(o.warn[0]):'superati']],
      foot:A.ready?'Salvata anche in App/buste_paga.json':'Salvata su questo dispositivo'})},
  delbu:b=>{IMP.buste=IMP.buste.filter(x=>x.id!==b.dataset.id);persistImp();render();toast('Busta eliminata','info')},
  delst:b=>{A.delSt=b.dataset.id;render();const ok=$('#delst-ok');if(ok)ok.focus()},
  delstno:()=>{A.delSt=null;render()},
  delstok:b=>{const id=b.dataset.id;IMP.stmts=IMP.stmts.filter(s=>s.id!==id);
    IMP.movs=IMP.movs.filter(m=>m.st!==id||IMP.stmts.some(s=>m.dc>=s.dal&&m.dc<=s.al));const keep=new Set(IMP.movs.map(m=>m.id));
    for(const f of ['ovr','ai'])for(const k in IMP[f])if(!keep.has(k))delete IMP[f][k];A.delSt=null;A.bpMsg=null;persistImp();render();toast('Estratto rimosso dall\\'app (il PDF resta dov\\'è)','info')},
  aicat:b=>aiCategorize(b),
  aiok:()=>{for(const k in IMP.ai)IMP.ovr[k]=IMP.ai[k];IMP.ai={};A.aiMsg='';persistImp();render();toast('Categorie confermate')},
  aino:()=>{IMP.ai={};A.aiMsg='';persistImp();render();toast('Suggerimenti scartati','info')},
  usemeas:()=>{const d=measuredSaving();S.saving=Math.max(0,Math.round(d.v));persist();render();toast('Risparmio mensile nel simulatore: '+eur0(S.saving))}
});

'''
rep('''/* =====================================================================
   15. DESKTOP: permessi, cartella, curl, fonti prezzi''',acts+'''/* =====================================================================
   15. DESKTOP: permessi, cartella, curl, fonti prezzi''')

# 12 desktop folder load + docs listing
rep("""  try{const f=P('App','storico_patrimonio.csv');if(await D.fs.exists(f))A.hist=parseCSV(await D.fs.readFile(f,'utf8'))}catch(e){}
  await listReports();""","""  try{const f=P('App','storico_patrimonio.csv');if(await D.fs.exists(f))A.hist=parseCSV(await D.fs.readFile(f,'utf8'))}catch(e){}
  try{await loadImpFolder()}catch(e){}
  await listDocs();
  await listReports();""")
rep("async function listReports(){","""/* PDF nelle cartelle ufficiali (sola lettura): estratti BancoPosta e buste paga Galileo */
async function listDocs(){
  const ls=async parts=>{try{const dir=P(...parts);if(!(await D.fs.exists(dir)))return [];const n=await D.fs.readdir(dir);
    return (n||[]).map(x=>typeof x==='string'?x:(x&&x.name)).filter(x=>x&&/\\.pdf$/i.test(x)&&!x.startsWith('.')).sort((a,b)=>a.localeCompare(b,'it',{numeric:true})).slice(0,60).map(x=>({n:x,p:P(...parts,x)}))}catch(e){return []}};
  const y=new Date().getFullYear();
  A.docs={bp:await ls(['Conti e Investimenti','Estratto Conto BancoPosta']),
    bu:[...await ls(['Buste Paga e Contratti','Buste Paga Galileo '+(y-1)]),...await ls(['Buste Paga e Contratti','Buste Paga Galileo '+y])].filter(f=>!/(^|[^A-Z])CU([^A-Z]|$)/i.test(f.n))};
}
async function listReports(){""")
rep("""     <p class="tx2 sm">Con l'accesso completo l'app legge e scrive solo <code>App/stato_finanze.json</code>, <code>App/storico_patrimonio.csv</code> e <code>Report e Analisi/Stato app finanze.md</code> nella cartella Finanza,""",
"""     <p class="tx2 sm">Con l'accesso completo l'app scrive solo <code>App/stato_finanze.json</code>, <code>App/storico_patrimonio.csv</code>, <code>App/movimenti.json</code>, <code>App/buste_paga.json</code> e <code>Report e Analisi/Stato app finanze.md</code> nella cartella Finanza, legge in sola lettura i PDF degli estratti e delle buste paga,""")

# 13 boot: sample non bloccante
rep("""  if(typeof claude==='undefined'||!claude||typeof claude.use!=='function')return;
  try{ART=await claude.use('artifact')}catch(e){ART=null}""","""  if(typeof claude==='undefined'||!claude||typeof claude.use!=='function')return;
  try{Promise.resolve(claude.use('sample')).then(x=>{SMP=x||null;if(SMP&&A.tab==='cash')softRender()},()=>{SMP=null})}catch(e){SMP=null}
  try{ART=await claude.use('artifact')}catch(e){ART=null}""")

open(P,'w').write(s)
print('ok',len(s))
