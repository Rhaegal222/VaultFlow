// v11: scenari di shots10.js adattati (import da Documenti, route, avvisi unici, report unico, migrazione)
const {chromium}=require('/opt/npm-tools/node_modules/playwright');
const fs=require('fs');
const URL='file:///home/claude/finanze/index.html',OUT='/home/claude/finanze/shots/v11/';
const NM='/home/claude/pdftest/node_modules/pdfjs-dist/build/';
const BPDIR='/mnt/user-data/uploads/Finanza/Conti e Investimenti/Estratto Conto BancoPosta/',TRPDF='/mnt/user-data/uploads/Finanza/Conti e Investimenti/Estratto Conto Trade Republic/Estratto conto movimenti.pdf';
const BUSTA='/mnt/user-data/uploads/Finanza/Buste Paga e Contratti/Buste Paga Galileo 2026/10_OTTOBRE.pdf';
const log=(...a)=>console.log(...a);
(async()=>{
  const br=await chromium.launch({executablePath:'/usr/bin/google-chrome'});
  async function page(vp,theme,opt={}){
    const ctx=await br.newContext({viewport:vp,deviceScaleFactor:1});const pg=await ctx.newPage();const logs=[],reqs=[];
    pg.on('console',m=>{if(['error','warning'].includes(m.type()))logs.push(m.type()+': '+m.text())});pg.on('pageerror',e=>logs.push('pageerror: '+e.message));
    pg.on('request',r=>{if(!/^(file|data|blob):/.test(r.url()))reqs.push(r.url())});
    await pg.route('https://cdnjs.cloudflare.com/**',r=>{const f=r.request().url().split('/').pop();r.fulfill({path:NM+f,contentType:'application/javascript',headers:{'access-control-allow-origin':'*'}})});
    await pg.route('https://fonts.googleapis.com/**',r=>r.fulfill({body:'',contentType:'text/css'}));
    await pg.addInitScript(([t,o])=>{if(!sessionStorage.getItem('i')){sessionStorage.setItem('i','1');localStorage.clear();localStorage.setItem('fin3_theme',t);if(o.state)localStorage.setItem('fin3',o.state);if(o.imp)localStorage.setItem('fin3_imp',o.imp);if(o.tab)localStorage.setItem('fin3_tab',o.tab)}
      if(o.sample){const smp=async()=>({text:''});smp.limits=async()=>({images:{maxCount:2}});smp.json=async()=>({anno:2026,mese:10,tredicesima:false,lordo:1438.66,tratt:120.66,netto:1318,inps:132.36,irpef:0,addiz:0,giorni:26,ore:168,ferie:40,perm:20,mal:3,ferieG:16,permG:4});
        window.claude={use:async n=>n==='sample'?smp:null}}},[theme,opt]);
    await pg.goto(opt.url||URL);await pg.waitForTimeout(800);return {ctx,pg,logs,reqs};
  }
  const tot=pg=>pg.evaluate(()=>eur2(totals().tot));
  const imp=pg=>pg.evaluate(()=>localStorage.getItem('fin3_imp'));
  let stImp=null;
  {const {ctx,pg,logs,reqs}=await page({width:1280,height:800},'light');
    log('[1] totale',await pg.$eval('.bal-v',e=>e.getAttribute('aria-label')),'| hash',await pg.evaluate(()=>location.hash),'| richieste esterne',reqs.length,reqs.map(u=>u.split('/')[2]));
    log('[1] da fare:',await pg.$$eval('.todo .li b',e=>e.map(x=>x.textContent)));
    const counts=async()=>pg.evaluate(()=>({alert:Alert.count(),bell:document.querySelector('#bell').getAttribute('aria-label'),todo:document.querySelector('#todo-h+p').textContent}));
    log('[A] conteggi:',JSON.stringify(await counts()));
    await pg.click('#avatar');await pg.waitForTimeout(200);log('[A] menu avvisi:',await pg.$eval('#mn-avvisi .ln .mu',e=>e.textContent),'| hash',await pg.evaluate(()=>location.hash));
    await pg.keyboard.press('Escape');await pg.waitForTimeout(150);log('[A] dopo Esc hash',await pg.evaluate(()=>location.hash),'focus',await pg.evaluate(()=>document.activeElement.id));
    await pg.click('#bell');await pg.waitForTimeout(200);log('[A] titolo Avvisi:',await pg.$eval('.phd-sub',e=>e.textContent),'| righe',await pg.$$eval('#avvisi-elenco .li',e=>e.length));
    await pg.goBack();await pg.waitForTimeout(250);log('[R] indietro → ',await pg.evaluate(()=>location.hash+' '+A.tab));
    await pg.goForward();await pg.waitForTimeout(250);log('[R] avanti → ',await pg.evaluate(()=>location.hash+' '+A.tab));
    // import 4 BP + TR da Documenti (un solo ingresso)
    const before=await tot(pg);
    await pg.evaluate(()=>go('documenti-importa'));await pg.waitForTimeout(200);
    await pg.setInputFiles('input[data-act=docfile]',fs.readdirSync(BPDIR).filter(f=>f.endsWith('.pdf')).map(f=>BPDIR+f));await pg.waitForTimeout(8000);
    await pg.setInputFiles('input[data-act=docfile]',TRPDF);await pg.waitForTimeout(6000);
    log('[2] tab dopo import',await pg.evaluate(()=>A.tab),'| totale prima',before,'dopo',await tot(pg),'| estratti',await pg.evaluate(()=>IMP.stmts.map(s=>s.acc+':'+s.n).join(' ')));
    log('[2] registro (REG):',await pg.evaluate(()=>Object.values(REG.files).map(r=>r.kind+':'+r.res).join(' ')));
    log('[2] riepilogo:',await pg.$eval('.chg-l',e=>e.innerText.replace(/\n+/g,' ')).catch(()=>'-'));
    await pg.setInputFiles('input[data-act=docfile]',TRPDF);await pg.waitForTimeout(4000);
    log('[2] reimport TR:',await pg.evaluate(()=>A.trMsg&&A.trMsg.t));
    await pg.evaluate(()=>go('fonti-cambiamenti'));await pg.waitForTimeout(200);
    log('[2] cosa è cambiato (Fonti):',await pg.$eval('#fonti-cambiamenti',e=>e.innerText.replace(/\n+/g,' | ').slice(0,300)).catch(()=>'ASSENTE'));
    log('[2] discrepanza TR:',await pg.evaluate(()=>{const c=vc('tr');return c.disc?discText(S.assets.find(a=>a.id==='tr'),c.disc):'nessuna'}));
    stImp=await imp(pg);fs.writeFileSync('/tmp/imp11.json',stImp);
    log('[A] conteggi dopo import:',JSON.stringify(await pg.evaluate(()=>{go('home');return {alert:Alert.count(),bell:document.querySelector('#bell').getAttribute('aria-label'),todo:document.querySelector('#todo-h+p').textContent,dotCash:Alert.dot('cash'),navCash:document.querySelector('#tab-cash').getAttribute('aria-label')}})));
    const RR=()=>pg.evaluate(()=>reconAll().map(r=>(r.c.endsWith('-13')?'13a'+r.c.slice(2,4):r.c.slice(2))+':'+r.es).join(' '));
    log('[R1] esiti prima:',await RR());
    await pg.evaluate(()=>go('cash-riconciliazione'));await pg.waitForTimeout(200);
    for(const y of ['2025','2026']){await pg.click(`[data-act=bconfy][data-y="${y}"]`);await pg.waitForTimeout(300)}
    log('[R1] esiti dopo:',await RR(),'| totale',await tot(pg));
    // regola dell'anno: busta 2025 nella cartella 2026 rifiutata (revisione in Documenti)
    await pg.evaluate(()=>{const rel='Buste Paga e Contratti/Buste Paga Galileo 2026/10_OTTOBRE.pdf',per=docPeriod(rel),b={y:2025,m:10,netto:1318,lordo:1438.66,tratt:176.94};A.bst={st:'review',fname:'10_OTTOBRE.pdf',rel,per,src:'ai',b,warn:[],block:periodBlock(per,b)};go('documenti-importa')});
    const nB=await pg.evaluate(()=>IMP.buste.length);await pg.click('[data-act=bustaok]');await pg.waitForTimeout(200);
    log('[Y] busta 2025 in cartella 2026:',await pg.$eval('.rev .msg.ko',e=>e.textContent).catch(()=>'-'),'| salvata?',(await pg.evaluate(()=>IMP.buste.length))!==nB);
    await pg.evaluate(()=>{A.bst=null});
    // aggiornamento manuale (route #fonti-tr-aggiorna)
    await pg.evaluate(()=>go('fonti-tr-aggiorna'));await pg.waitForTimeout(250);
    log('[3] focus',await pg.evaluate(()=>document.activeElement.id));
    await pg.fill('#fu-v','14.250,00');await pg.fill('#fu-d','2026-11-28');await pg.click('form[data-act=fupd] button[type=submit]');await pg.waitForTimeout(300);
    log('[3] totale dopo TR 14.250 (28/11):',await tot(pg));
    await pg.evaluate(()=>go('fonti-tr-aggiorna'));await pg.fill('#fu-v','10.000,00');await pg.fill('#fu-d','2026-10-01');await pg.click('form[data-act=fupd] button[type=submit]');await pg.waitForTimeout(300);
    log('[3] dopo valore più vecchio:',await tot(pg));
    // fondo auto: carOn=false → esclusa
    await pg.evaluate(()=>go('obiettivi-auto'));await pg.waitForTimeout(200);await pg.click('#car-on');await pg.waitForTimeout(200);
    log('[9] carOn',await pg.evaluate(()=>S.carOn),'| carFund',await pg.evaluate(()=>JSON.stringify((({on,miss,perM})=>({on,miss,perM}))(carFund()))),'| report',await pg.evaluate(()=>rpMd(rpModel({mode:'mensile',month:'2026-06'})).split('\n').filter(l=>/Auto esclusa/.test(l)).length));
    await pg.click('#car-on');await pg.waitForTimeout(150);
    log('[1-3] console:',logs.length?logs:'pulita');await ctx.close()}
  // discrepanza, report unico
  {const {ctx,pg,logs}=await page({width:1280,height:800},'light',{imp:stImp});
    log('[4] totale',await tot(pg),'| disc',await pg.evaluate(()=>!!vc('tr').disc));
    await pg.evaluate(()=>go('fonti-tr'));await pg.waitForTimeout(250);
    await pg.click('[data-act=fver]');await pg.waitForTimeout(200);log('[4] usa verificato → ',await tot(pg));
    await pg.evaluate(()=>{delete S.pin.tr;regDirty();persist();render()});
    await pg.click('[data-act=fconf]');await pg.waitForTimeout(200);log('[4] conferma → ',await tot(pg),'| avvisi disc',await pg.evaluate(()=>Alert.list().filter(x=>x.k==='disc').length));
    // report: mensile = completo con periodo = quel mese (stessi importi)
    const nums=s=>(s.match(/-?[\d.]+,\d{2}\s?€/g)||[]).join(' ');
    const cmp=await pg.evaluate(()=>{const k='2026-05';const secs=Object.fromEntries(RP_SECS.map(s=>[s[0],['inc','exp','pat','obj','car','cred','int','pay'].includes(s[0])]));
      const a=rpMd(rpModel({mode:'mensile',month:k})),b=rpMd(rpModel({mode:'completo',secs,per:'custom',from:k,to:k}));
      const body=s=>s.split('\n').filter(l=>!/^(# |> |- \*\*(Tipo|Generato)|\*\*Livelli)/.test(l)).join('\n');return [body(a),body(b)]});
    log('[5R] mensile vs completo(periodo=mese): numeri uguali =',nums(cmp[0])===nums(cmp[1]),'| importi',nums(cmp[0]).split(' ').length);
    const st=await pg.evaluate(()=>rpMd(rpModel({mode:'stato'})));fs.writeFileSync(OUT+'stato-app-finanze.md',st);
    log('[5R] Stato app finanze.md: titolo',st.split('\n')[0],'| sezioni',st.split('\n').filter(l=>/^## /.test(l)).join(' / '),'| avviso',(st.match(/⚠️ generato dall'app/g)||[]).length);
    const md=await pg.evaluate(()=>rpMd(rpModel(Object.assign({},A.rp,{mode:'completo',secs:Object.fromEntries(RP_SECS.map(s=>[s[0],true]))}))));fs.writeFileSync(OUT+'report.md',md);
    fs.writeFileSync(OUT+'report-mensile-2026-05.md',await pg.evaluate(()=>rpMd(rpModel({mode:'mensile',month:'2026-05'}))));
    log('[5R] privacy default:',await pg.evaluate(()=>JSON.stringify(S.exportPriv)),'| sezione movimenti nel completo',/Elenco movimenti/.test(md));
    log('[4] console:',logs.length?logs:'pulita');await ctx.close()}
  // busta simulata (sample mock): stessa vista
  {const {ctx,pg,logs}=await page({width:1280,height:800},'light',{imp:stImp,sample:1});
    await pg.evaluate(()=>go('documenti-importa-busta'));await pg.waitForTimeout(200);
    await pg.setInputFiles('input[data-act=docfile]',BUSTA);await pg.waitForTimeout(4000);
    log('[6] vista durante revisione',await pg.evaluate(()=>A.tab+' '+location.hash),'| rev',!!(await pg.$('.rev')));
    await pg.click('[data-act=bustaok]');await pg.waitForTimeout(400);
    log('[6] ottobre:',await pg.evaluate(()=>{const r=incObs('2026-10');return eur2(r.v)+' '+chipTxt(r.cur)}),'| REG',await pg.evaluate(()=>Object.values(REG.files).filter(r=>r.kind==='busta').map(r=>r.res).join(',')),'| vista',await pg.evaluate(()=>A.tab));
    await pg.evaluate(()=>closeReceipt());log('[6] totale',await tot(pg),'| console:',logs.length?logs:'pulita');await ctx.close()}
  // migrazioni: v9 in localStorage, vecchio fin3_tab, stato utente /tmp/st.json incorporato
  {const v9=fs.readFileSync('/tmp/v9state.json','utf8');const {ctx,pg,logs}=await page({width:1280,height:800},'light',{state:v9,tab:'mkt'});
    log('[7] v9 → totale',await tot(pg),'| fin3_tab mkt → ',await pg.evaluate(()=>location.hash),'| fin3_tab rimasto',await pg.evaluate(()=>localStorage.getItem('fin3_tab')),'| console',logs.length?logs:'pulita');await ctx.close()}
  {const html=fs.readFileSync('/home/claude/finanze/index.html','utf8'),st=fs.readFileSync('/tmp/st.json','utf8').trim();
    fs.writeFileSync('/tmp/index-st.html',html.replace('<script id="state" type="application/json">null</script>','<script id="state" type="application/json">'+st.replace(/</g,'\\u003c')+'</script>'));
    const {ctx,pg,logs}=await page({width:390,height:844},'dark',{url:'file:///tmp/index-st.html'});
    log('[8] /tmp/st.json incorporato → totale',await tot(pg),'| alertSent',await pg.evaluate(()=>JSON.stringify(S.alertSent)),'| exportPriv',await pg.evaluate(()=>JSON.stringify(S.exportPriv)),'| voci',await pg.evaluate(()=>S.assets.map(a=>a.id+'='+a.v).join(' ')),'| console',logs.length?logs:'pulita');
    const urlh='file:///tmp/index-st.html#pac-rata-3';const p2=await ctx.newPage();await p2.route('https://fonts.googleapis.com/**',r=>r.fulfill({body:'',contentType:'text/css'}));await p2.goto(urlh);await p2.waitForTimeout(600);
    log('[8] URL diretto #pac-rata-3 → focus',await p2.evaluate(()=>document.activeElement.id),'| #impostazioni-notifiche:');
    await p2.goto('file:///tmp/index-st.html#impostazioni-notifiche');await p2.reload();await p2.waitForTimeout(600);log('    ',await p2.evaluate(()=>A.ovOpen+' sotto '+A.tab+' passo visibile '+(()=>{const b=document.querySelector('#cf-bd'),h=document.querySelector('#cf-h6');return h&&b?Math.round(h.getBoundingClientRect().top-b.getBoundingClientRect().top):'-'})()));
    await ctx.close()}
  await br.close();
})().catch(e=>{console.error(e);process.exit(1)});
