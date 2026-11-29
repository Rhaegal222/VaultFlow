from lib import Doc
d=Doc()
# ---------- REPORT: un solo motore, tre modalità ----------
d.rep("['cred','Crediti','Registro e confronto con la voce'],['int','Interessi','Stima sul saldo e accrediti reali']];",
      "['cred','Crediti','Registro e confronto con la voce'],['int','Interessi','Stima sul saldo e accrediti reali'],['pay','Giorno di paga','Checklist del protocollo per il mese']];\n"
      "/* v11: tre modalità dello stesso motore (prima e1Md e reportMd, generatori separati) */\n"
      "const RP_MODE={completo:'Report completo',mensile:'Report mensile',stato:'Stato app finanze'};\n"
      "const RP_PRESET={mensile:['inc','exp','pat','obj','car','cred','int','pay'],stato:['pat','mkt','pac','sav']};\n"
      "function rpOpts(o){\n"
      "  o=o||A.rp;const mode=RP_MODE[o.mode]?o.mode:'completo',pv=S.exportPriv,pick=L=>Object.fromEntries(RP_SECS.map(s=>[s[0],L.includes(s[0])]));\n"
      "  if(mode==='mensile'){const k=/^\\d{4}-\\d{2}$/.test(o.month)?o.month:e1Months()[0];return {mode,month:k,secs:pick(RP_PRESET.mensile),per:'custom',from:k,to:k,mov:!!pv.movs,bud:!!pv.buste}}\n"
      "  if(mode==='stato')return {mode,month:ymNow(),secs:pick(RP_PRESET.stato),per:'all',mov:false,bud:false};   // riepilogo automatico: mai dettagli personali\n"
      "  const per_=o.per||A.rp.per,to_=o.to||A.rp.to;\n  return {mode,month:per_==='custom'&&/^\\d{4}-\\d{2}$/.test(to_)&&to_<ymNow()?to_:ymNow(),secs:o.secs||A.rp.secs,per:per_,from:o.from||A.rp.from,to:o.to||A.rp.to,mov:!!pv.movs,bud:!!pv.buste};\n}")
d.rep("A.rp={open:false,back:null,secs:Object.fromEntries(RP_SECS.map(s=>[s[0],true])),per:'all',from:ymAdd(ymNow(),-11),to:ymNow(),mov:false,bud:false,fmt:'html',",
      "A.rp={open:false,back:null,mode:'completo',month:null,secs:Object.fromEntries(RP_SECS.map(s=>[s[0],s[0]!=='pay'])),per:'all',from:ymAdd(ymNow(),-11),to:ymNow(),fmt:'html',")
d.rep("function rpKeep(){try{localStorage.setItem('fin3_rp',JSON.stringify({secs:A.rp.secs,per:A.rp.per,from:A.rp.from,to:A.rp.to,fmt:A.rp.fmt}))}catch(e){}}   // le opzioni privacy NON si ricordano: ripartono disattive",
      "function rpKeep(){try{localStorage.setItem('fin3_rp',JSON.stringify({secs:A.rp.secs,per:A.rp.per,from:A.rp.from,to:A.rp.to,fmt:A.rp.fmt}))}catch(e){}}   // la privacy è in S.exportPriv (unica per tutti gli export)")
d.sub(r"^const RPS=\{.*\n(?:  .*\n)*",'',1)
d.rep("const rpSD=s=>!s?null:typeof s==='object'?s:RPS[s]?srcDesc(s,true):null;","const SRC_KEYS=new Set(['bp','busta','rep','reg','man','ai','calc','web']);\nconst rpSD=s=>!s?null:typeof s==='object'?s:SRC_KEYS.has(s)?srcDesc(s,true):null;   // stesso vocabolario del registro delle fonti")
d.rep('''function rpSecMov(x){''','''function rpSecPay(x,o){
  const pd=payday(o.month||ymNow());
  return [{k:'p',t:'Mese: '+ymLabel(pd.k,true)+(pd.arrived?' · stipendio arrivato ('+pd.pays.map(p=>eur2(p.a)+' il '+rpDay(p.d)).join(', ')+')':' · stipendio non ancora rilevato negli estratti')},
   {k:'tbl',src:'man',srcNote:'spunte inserite nell\\'app',cols:[['Passo'],['Dettaglio'],['Fatto']],rows:pd.steps.map((s,i)=>[(i+1)+'. '+s.t,s.s,s.na?'non prevista':pd.st[s.id]?'✓':'—'])}];
}
function rpSecMov(x){''')
d.rep("""  o=o||A.rp;const per=rpPeriod(o),T=totals(),pr=projectAll(),tr=triggerState(),x={per,T,pr,tr},now=new Date();
  const F_={pat:rpSecPat,obj:rpSecObj,pac:rpSecPac,mkt:rpSecMkt,inc:rpSecInc,exp:rpSecExp,sav:rpSecSav,car:rpSecCar,cred:rpSecCred,int:rpSecInt};""",
"""  o=rpOpts(o);const per=rpPeriod(o),T=totals(),pr=projectAll(),tr=triggerState(),x={per,T,pr,tr},now=new Date();
  const F_={pat:rpSecPat,obj:rpSecObj,pac:rpSecPac,mkt:rpSecMkt,inc:rpSecInc,exp:rpSecExp,sav:rpSecSav,car:rpSecCar,cred:rpSecCred,int:rpSecInt,pay:rpSecPay};""")
d.rep("  return {gen:now,per,o:{mov:!!o.mov,bud:!!o.bud},sections,T,\n    meta:[['Generato il',",
      "  const title=RP_MODE[o.mode]+(o.mode==='mensile'?' '+o.month:'');\n  return {gen:now,per,mode:o.mode,month:o.month,title,o:{mov:!!o.mov,bud:!!o.bud},sections,T,\n    meta:[['Tipo',title+(o.mode==='stato'?' (riepilogo automatico, senza dettagli personali)':'')],['Generato il',")
d.rep("<header class=\"rp-s first\"><h1>Report completo — Le mie finanze</h1>","<header class=\"rp-s first\"><h1>${esc(m.title)} — Le mie finanze</h1>")
d.rep("Generato dall'app «Le mie finanze» il ${esc(m.meta[0][1])}.","Generato dall'app «Le mie finanze» il ${esc(m.meta[1][1])}.")
d.rep("<title>Report completo ${esc(iso(m.gen))} — Le mie finanze</title>","<title>${esc(m.title)} ${esc(iso(m.gen))} — Le mie finanze</title>")
d.rep("  const L=['# Report completo — Le mie finanze','',`> ${RP_W}. Creato dall'app «Le mie finanze» il ${m.meta[0][1]}.","  const L=[`# ${m.title} — Le mie finanze`,'',`> ${RP_W}. Creato dall'app «Le mie finanze» il ${m.meta[1][1]}.")
d.rep("  m=m||rpModel();const base='Report completo '+iso(m.gen);","  m=m||rpModel();const base=m.mode==='stato'?'Stato app finanze':m.mode==='mensile'?'Report mensile '+m.month:'Report completo '+iso(m.gen);")
d.rep("JSON.stringify({app:'Le mie finanze',tipo:'report completo',","JSON.stringify({app:'Le mie finanze',tipo:m.title,")
# modal
d.rep("""  const b3=`<div class="chk">${ck('rp-mov','mov',R.mov,""","""  const PV=S.exportPriv,mode=R.mode||'completo';
  const b0=`<div class="pill" role="group" aria-label="Tipo di report">${Object.keys(RP_MODE).map(k=>pill('rpmode',k,mode,RP_MODE[k],'rp-m-'+k)).join('')}</div>
    ${mode==='mensile'?`<label class="fl" style="max-width:240px;margin-top:12px"><span>Mese</span><select class="in" id="rp-month" data-rp="month">${e1Months().map(k=>`<option value="${k}" ${k===rpOpts(R).month?'selected':''}>${esc(ymLabel(k,true))}</option>`).join('')}</select></label>`:''}
    <p class="xs mu" style="margin-top:8px">${mode==='mensile'?'Sezioni del mese: entrate, spese, patrimonio, obiettivi, fondo auto, crediti, interessi e checklist del giorno di paga.':mode==='stato'?'Il riepilogo che l\\'app desktop scrive da sola in «Report e Analisi/Stato app finanze.md» a ogni salvataggio: patrimonio, mercati, PAC, proiezione. Mai movimenti né buste.':'Tutte le sezioni che scegli, sul periodo che scegli.'}</p>`;
  const b3=mode==='stato'?`<p class="xs mu">${ico('shield',13)} Nel riepilogo automatico movimenti e buste sono sempre esclusi.</p>`:`<div class="chk">${ck('rp-mov','mov',PV.movs,""")
d.rep("${ck('rp-bud','bud',R.bud,'Includi dettaglio buste paga'","${ck('rp-bud','bud',PV.buste,'Includi dettaglio buste paga'")
d.rep("""    <p class="xs mu" style="margin-top:8px">${ico('shield',13)} Disattivi a ogni apertura. Le descrizioni sono già ripulite: nel report non compaiono IBAN, codici fiscali né numeri di carta.</p>`;""",
      """    <p class="xs mu" style="margin-top:8px">${ico('shield',13)} Stessa scelta del salvataggio nell'app (Documenti › Salvataggio e dati), esclusi per default. Le descrizioni sono già ripulite: nel report non compaiono IBAN, codici fiscali né numeri di carta.</p>`;""")
d.rep("""   <div class="md-hd"><div class="hi"><h2 id="rp-t">Esporta report completo</h2><p id="rp-d">Sezioni, periodo e formato. Ogni numero riporta la sua fonte.</p></div>""",
      """   <div class="md-hd"><div class="hi"><h2 id="rp-t">Report</h2><p id="rp-d">Tipo, sezioni, periodo e formato. Ogni numero riporta livello, fonte e data.</p></div>""")
d.rep("""    ${rpStep(1,{st:nS?'ok':'wa',l:nS+' di '+RP_SECS.length},'Sezioni da includere','Tutte attive per default',b1)}
    ${rpStep(2,{st:'ok',l:RP_PER.find(p=>p[0]===R.per)[1]},'Periodo','Per i dati mensili',b2)}
    ${rpStep(3,{st:R.mov||R.bud?'wa':'ok',l:R.mov||R.bud?'Dettagli inclusi':'Dettagli esclusi'},'Privacy','Movimenti e buste: fuori per default',b3)}
    ${rpStep(4,""","""    ${rpStep(1,{st:'ok',l:RP_MODE[mode]},'Tipo di report','Mensile, completo o stato automatico',b0)}
    ${mode==='completo'?rpStep(2,{st:nS?'ok':'wa',l:nS+' di '+RP_SECS.length},'Sezioni da includere','Scegli cosa includere',b1)+rpStep(3,{st:'ok',l:RP_PER.find(p=>p[0]===R.per)[1]},'Periodo','Per i dati mensili',b2):''}
    ${rpStep(mode==='completo'?4:2,{st:mode!=='stato'&&(PV.movs||PV.buste)?'wa':'ok',l:mode!=='stato'&&(PV.movs||PV.buste)?'Dettagli inclusi':'Dettagli esclusi'},'Privacy','Movimenti e buste: fuori per default',b3)}
    ${rpStep(mode==='completo'?5:3,""")
d.rep("""function rpOpen(b){
  const m=$('#rpm');if(!m)return;if(A.cf&&A.cf.open)cfgClose();
  Object.assign(A.rp,{back:b&&b.id||'',open:true,mov:false,bud:false,msg:null,ask:null,res:null});""","""function rpOpen(b,preset){
  const m=$('#rpm');if(!m)return;if(A.cf&&A.cf.open)cfgClose(true);
  Object.assign(A.rp,{back:(typeof b==='string'?b:b&&b.id)||'',open:true,msg:null,ask:null,res:null});
  if(preset&&RP_MODE[preset.mode]){A.rp.mode=preset.mode;if(preset.month)A.rp.month=preset.month}""")
d.rep("""function rpClose(){
  const m=$('#rpm');if(!m||m.hidden)return;m.hidden=true;A.rp.open=false;$('.md-box',m).innerHTML='';document.body.classList.remove('md-open');rpUnprint();
  const app=$('#app');app.inert=false;app.removeAttribute('aria-hidden');
  const b=A.rp.back&&document.getElementById(A.rp.back);if(b)b.focus({preventScroll:true});""","""function rpClose(silent){
  const m=$('#rpm');if(!m||m.hidden)return;m.hidden=true;A.rp.open=false;$('.md-box',m).innerHTML='';document.body.classList.remove('md-open');rpUnprint();
  const app=$('#app');app.inert=false;app.removeAttribute('aria-hidden');if(silent)return;ovDone();
  const b=A.rp.back&&document.getElementById(A.rp.back);if(b)b.focus({preventScroll:true});""")
d.rep("  rpmodal:b=>rpOpen(b),","  rpmodal:b=>go('report-completo',{back:b.id}),\n  rpmode:b=>{const v=b.dataset.v;if(!RP_MODE[v])return;A.rp.mode=v;A.rp.ask=null;A.rp.msg=null;A.rp.res=null;const h='report-'+v+(v==='mensile'?'-'+rpOpts(A.rp).month:'');A.ovRoute=h;setHash(h,true);rpPaint()},")
d.rep("""    else if(k==='mov'||k==='bud')A.rp[k]=el.checked;""","""    else if(k==='mov'||k==='bud'){S.exportPriv[k==='mov'?'movs':'buste']=el.checked;persist()}
    else if(k==='month'&&/^\\d{4}-\\d{2}$/.test(el.value)){A.rp.month=el.value;const h='report-mensile-'+el.value;A.ovRoute=h;setHash(h,true)}""")
# Stato app finanze.md = modalità «stato» del motore unico
d.rep("await D.fs.writeFile(P('Report e Analisi','Stato app finanze.md'),reportMd(),'utf8');","await D.fs.writeFile(P('Report e Analisi','Stato app finanze.md'),rpMd(rpModel({mode:'stato'})),'utf8');")
# ---------- IMPOSTAZIONI (modal unico) ----------
d.rep("  return [s1,s2,s3,s4,s5,s6];\n}","  const s7={st:'ok',l:THEME_L[themeMode()]};\n  return [s1,s2,s3,s4,s5,s6,s7];\n}")
d.rep("const T=['Dove gira l\\'app','Permessi','Cartella Finanza','Fonti prezzi','Aggiornamento automatico','Notifiche'];","const T=['Dove gira l\\'app','Permessi','Cartella Finanza','Fonti prezzi','Aggiornamento automatico','Notifiche','Aspetto'];")
d.rep("""  const mainBtn=on?""","""  // 7. aspetto (il pulsante tema della Panoramica è solo una scorciatoia verso questa impostazione)
  const tm=themeMode(),b7=`<div class="pill" role="group" aria-label="Tema">${THEMES.map(k=>`<button id="cf-th-${k}" data-act="themeset" data-v="${k}" aria-pressed="${k===tm}">${ico(k==='auto'?'auto':k==='dark'?'moon':'sun',15)} ${THEME_L[k]}</button>`).join('')}</div>
    <p class="xs mu" style="margin-top:8px">Automatico segue il tema chiaro o scuro del sistema. La scelta vale per questo dispositivo.</p>`;
  const mainBtn=on?""")
d.rep("""    ${cfStep(6,st[5],'Notifiche','Al massimo una per tipo al mese',b6)}""","""    ${cfStep(6,st[5],'Notifiche','Al massimo una per tipo al mese, dallo stesso elenco degli Avvisi',b6)}
    ${cfStep(7,st[6],'Aspetto','Tema chiaro, scuro o automatico',b7)}""")
d.rep("""<h2 id="cf-t">Configura automazioni</h2><p id="cf-d">Sei passi per prezzi automatici, cartella Finanza e notifiche</p>""","""<h2 id="cf-t">Impostazioni</h2><p id="cf-d">Unica sede di automazioni, cartella, fonti prezzi, notifiche e aspetto</p>""")
d.rep("""function cfgOpen(b){
  const m=$('#cfg');if(!m)return;A.cf.back=b&&b.id||'hstat';A.cf.open=true;tipHide();
  m.hidden=false;document.body.classList.add('md-open');const app=$('#app');app.inert=true;app.setAttribute('aria-hidden','true');
  cfgPaint();$('.md-box',m).focus();""","""function cfgOpen(b,step){
  const m=$('#cfg');if(!m)return;A.cf.back=(typeof b==='string'?b:b&&b.id)||'hstat';A.cf.open=true;tipHide();
  m.hidden=false;document.body.classList.add('md-open');const app=$('#app');app.inert=true;app.setAttribute('aria-hidden','true');
  cfgPaint();$('.md-box',m).focus();cfgScroll(step);""")
d.rep("""function cfgClose(){
  const m=$('#cfg');if(!m||m.hidden)return;m.hidden=true;A.cf.open=false;$('.md-box',m).innerHTML='';document.body.classList.remove('md-open');
  const app=$('#app');app.inert=false;app.removeAttribute('aria-hidden');render();""","""/* porta lo scroll sul passo della route (#impostazioni-<passo>), altrimenti sul primo passo da sistemare */
function cfgScroll(step){
  let i=CF_STEPS.indexOf(step);if(i<0&&!step){const st=cfgSteps();if(st.some(s=>s.st==='wa'))i=st.findIndex(s=>s.st==='wa')}
  const h=i>=0&&$('#cf-h'+(i+1));if(!h)return;const bd=$('#cf-bd'),sec=h.closest('.cf-step');if(bd&&sec)bd.scrollTop=sec.offsetTop-bd.offsetTop-8;
}
function cfgClose(silent){
  const m=$('#cfg');if(!m||m.hidden)return;m.hidden=true;A.cf.open=false;$('.md-box',m).innerHTML='';document.body.classList.remove('md-open');
  const app=$('#app');app.inert=false;app.removeAttribute('aria-hidden');render();if(silent)return;ovDone();""")
d.rep("  cfgopen:b=>cfgOpen(b),\n  cfinstall:async()=>{await ACT.install();cfgPaint()},",
      "  cfgopen:b=>go('impostazioni',{back:b.id}),\n  cfinstall:async()=>{try{await D.install.request();A.install=await D.install.state()}catch(e){toast('Installazione non avviata','ko')}cfgPaint()},")
d.sub(r"^  cfreq:async\(\)=>\{.*\n(?:    .*\n)*",
      "  cfreq:async()=>{A.cf.busy='perm';cfgPaint();try{await requestPermissions()}finally{A.cf.busy=''}cfgPaint()},\n",1)
d.rep("  cfman:async()=>{await ACT.manage();cfgPaint()},","  cfman:async()=>{try{await D.permissions.manage();A.perm=normPerm(await D.permissions.state())}catch(e){toast('Gestione permessi non disponibile','ko')}render();cfgPaint()},")
d.fn('activate',r'''/* unico percorso di richiesta dei permessi (solo da un clic: «Concedi i permessi» o «Attiva automazioni» in Impostazioni) */
async function requestPermissions(){
  if(!isDesk()||!D.permissions)return false;
  try{Object.assign(A.perm,normPerm(await D.permissions.request(PERM_T.map(p=>p[0]))))}catch(e){A.note='Richiesta permessi non riuscita: '+(e&&e.message||e)}
  try{A.perm=normPerm(await D.permissions.state())}catch(e){}
  const full=A.perm['full-access']==='granted';
  if(full&&A.mode!=='on'){S.auto.on=true;persist();A.note='';await startAuto(true);toast('Permessi concessi: automazioni attive')}
  else if(full){updateDesk();toast('Permessi aggiornati','info')}
  else{A.note='Accesso completo non concesso: le automazioni restano spente. L\'inserimento manuale funziona comunque.';toast('Accesso completo non concesso','ko')}
  render();return full;
}
const activate=()=>requestPermissions();''')
d.rep("  themeset:b=>setTheme(b.dataset.v),","  themeset:b=>{setTheme(b.dataset.v);if(A.cf.open)cfgStatus()},")
d.fn('paintHeader',r'''/* stato delle automazioni: stesso testo nella pillola, nel menu e in Impostazioni */
function cfgSummary(){
  if(A.loading)return {dot:'ac',txt:'Aggiornamento mercati…'};
  if(A.mode==='on')return {dot:'ok',txt:A.last?'Prezzi aggiornati alle '+fmtT(A.last):'Automazioni attive'};
  if(A.mode==='off')return {dot:'wa',txt:'Automazioni spente'};
  return {dot:'',txt:'Inserimento manuale'};
}
function paintHeader(){
  const el=$('#hstat');if(!el)return;const s=cfgSummary();
  el.innerHTML=`${A.loading?ico('refresh',14,'spin'):`<span class="dot ${s.dot}"></span>`}<span class="stx">${esc(s.txt)}</span>${ico('chev',14,'chv')}`;
  el.setAttribute('aria-label',`Stato automazioni: ${s.txt}. Apri le impostazioni`);el.title='Impostazioni';
  if(A.cf&&A.cf.open)cfgStatus();
}''')
d.rep("A.loading=true;paintHeader();if(A.tab==='mkt')render();","A.loading=true;paintHeader();if(A.tab==='inv')render();")
d.rep("A.note='Automazioni disattivate da te: riattivale da «Configura automazioni».';return false}","A.note='Automazioni disattivate da te: riattivale da Impostazioni.';return false}")
d.rep("S.auto.on=false;A.note='Automazioni disattivate da te: riattivale da «Configura automazioni».';persist();","S.auto.on=false;A.note='Automazioni disattivate da te: riattivale da Impostazioni.';persist();")
# ---------- AVVIO ----------
d.rep("  shell();bindEvents();rpBind();snap();try{localStorage.setItem('fin3',JSON.stringify(S))}catch(e){}\n  render();",
      "  shell();bindEvents();rpBind();sheetBind();snap();try{localStorage.setItem('fin3',JSON.stringify(S))}catch(e){}\n  routeInit();")
d.rep("SMP=x||null;if(SMP&&A.tab==='cash')softRender()","SMP=x||null;if(SMP&&(A.tab==='docs'||A.tab==='chat'))softRender()")
# ---------- CSS ----------
d.rep("padding:0 8px env(safe-area-inset-bottom);display:grid;grid-template-columns:repeat(3,minmax(0,1fr)) 84px repeat(3,minmax(0,1fr));",
      "padding:0 8px env(safe-area-inset-bottom);display:grid;grid-template-columns:repeat(2,minmax(0,1fr)) 84px repeat(2,minmax(0,1fr));")
d.rep("  .bnav{padding:0 4px env(safe-area-inset-bottom);grid-template-columns:repeat(3,minmax(0,1fr)) 76px repeat(3,minmax(0,1fr))}",
      "  .bnav{padding:0 4px env(safe-area-inset-bottom);grid-template-columns:repeat(2,minmax(0,1fr)) 76px repeat(2,minmax(0,1fr))}")
d.rep("</style>\n</head>","""/* v11: route, fogli «Aggiungi»/«Menu», sola lettura contestuale */
[id][tabindex="-1"]{scroll-margin-top:14px}
section[tabindex="-1"]:focus,h2[tabindex="-1"]:focus{outline:none}
button.li{width:100%;border:0;border-bottom:1px solid var(--line);background:transparent;color:inherit;font:inherit;text-align:left;cursor:pointer}
button.li:last-child{border-bottom:0}
.sh-l .sh-i{padding:12px 10px;border-radius:14px}.sh-l .sh-i:hover{background:var(--well)}.sh-l .sh-i>.ic:last-child{color:var(--mu);flex:none}
.sh-box{width:min(460px,100%)}.sh-box .md-bd{padding-top:4px}
.prof-sh{display:flex;align-items:center;gap:14px}.prof-sh .avatar{color:var(--on-pri);background:var(--pri);border-color:transparent}
.sh-st{margin:14px 0 0;display:flex;align-items:center;gap:6px;flex-wrap:wrap}
.li.hi{background:color-mix(in srgb,var(--pri) 8%,transparent);border-radius:12px;padding-left:10px;padding-right:10px}
.seg-inv{margin:-2px 0 16px}
.ro{display:flex;align-items:center;gap:8px;min-height:44px;flex-wrap:wrap}
.chip-b{border:0;background:transparent;padding:0;cursor:pointer;font:inherit}
.doc-k{flex-wrap:wrap;margin-bottom:4px}
.chg-l{margin-bottom:16px}
.dleg button.li{padding:10px 0}
.ae .aval{text-align:right;font-variant-numeric:tabular-nums}
#documenti-report .li .sel{max-width:160px}
@media (max-width:640px){#documenti-report .li{flex-wrap:wrap}#documenti-report .li .sel{max-width:none;flex:1}#fonti-voci .ch .pill{flex-wrap:wrap}}
</style>\n</head>""")
d.save()
d=Doc()
d.rep("'Nel browser gli stessi avvisi compaiono nel riquadro «Da fare».'","'Nel browser gli stessi avvisi compaiono in Avvisi (campanella).'")
d.save()
