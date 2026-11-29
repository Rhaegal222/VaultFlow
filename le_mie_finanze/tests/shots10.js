// v10: registro delle fonti — scenario reale (browser senza claude, import BP+TR, aggiornamento manuale, busta simulata, crediti, freschezza), screenshot
const {chromium}=require('/opt/npm-tools/node_modules/playwright');
const fs=require('fs'),cp=require('child_process');
const URL='file:///home/claude/finanze/index.html',OUT='/home/claude/finanze/shots/v10/';
const NM='/home/claude/pdftest/node_modules/pdfjs-dist/build/';
const BPDIR='/mnt/user-data/uploads/Finanza/Conti e Investimenti/Estratto Conto BancoPosta/',TRPDF='/mnt/user-data/uploads/Finanza/Conti e Investimenti/Estratto Conto Trade Republic/Estratto conto movimenti.pdf';
const BUSTA='/mnt/user-data/uploads/Finanza/Buste Paga e Contratti/Buste Paga Galileo 2026/10_OTTOBRE.pdf';
const log=(...a)=>console.log(...a);
const MODE=process.argv[2]||'all';
(async()=>{
  const br=await chromium.launch({executablePath:'/usr/bin/google-chrome'});
  async function page(vp,theme,opt={}){
    const ctx=await br.newContext({viewport:vp,deviceScaleFactor:1});const pg=await ctx.newPage();const logs=[],reqs=[];
    pg.on('console',m=>{if(['error','warning'].includes(m.type()))logs.push(m.type()+': '+m.text())});pg.on('pageerror',e=>logs.push('pageerror: '+e.message));
    pg.on('request',r=>{if(!/^(file|data|blob):/.test(r.url()))reqs.push(r.url())});
    await pg.route('https://cdnjs.cloudflare.com/**',r=>{const f=r.request().url().split('/').pop();r.fulfill({path:NM+f,contentType:'application/javascript',headers:{'access-control-allow-origin':'*'}})});
    await pg.route('https://fonts.googleapis.com/**',r=>r.fulfill({body:'',contentType:'text/css'}));
    await pg.addInitScript(([t,o])=>{if(!sessionStorage.getItem('i')){sessionStorage.setItem('i','1');localStorage.clear();localStorage.setItem('fin3_theme',t);if(o.state)localStorage.setItem('fin3',o.state);if(o.imp)localStorage.setItem('fin3_imp',o.imp)}
      if(o.sample){const smp=async()=>({text:''});smp.limits=async()=>({images:{maxCount:2}});smp.json=async()=>({anno:2026,mese:10,tredicesima:false,lordo:1438.66,tratt:120.66,netto:1318,inps:132.36,irpef:0,addiz:0,giorni:26,ore:168,ferie:40,perm:20,mal:3,ferieG:16,permG:4});
        window.claude={use:async n=>n==='sample'?smp:null}}},[theme,opt]);
    await pg.goto(URL);await pg.waitForTimeout(800);return {ctx,pg,logs,reqs};
  }
  const tot=pg=>pg.evaluate(()=>eur2(totals().tot));
  const st=pg=>pg.evaluate(()=>JSON.stringify(S));
  const imp=pg=>pg.evaluate(()=>localStorage.getItem('fin3_imp'));
  let stImp=null,stState=null,stImpConf=null;
  // 1. stato iniziale (browser senza claude)
  {const {ctx,pg,logs,reqs}=await page({width:1280,height:800},'light');
    log('[1] totale',await pg.$eval('.bal-v',e=>e.getAttribute('aria-label')),'| affidabilità:',await pg.$eval('.card.rel .rel-l',e=>e.textContent.replace(/\s+/g,' ')),'| richieste',reqs);
    log('[1] da fare:',await pg.$$eval('.todo .li b',e=>e.map(x=>x.textContent)));
    log('[1] chip voci:',await pg.$$eval('#voci-list .li',e=>e.map(x=>x.querySelector('b').textContent+' = '+x.querySelector('.fc').textContent)));
    log('[1] crediti registro:',await pg.evaluate(()=>S.cred.map(c=>c.who+' '+c.a+(c.tbd?' (tbd)':'')).join(', ')),'| voce crediti',await pg.evaluate(()=>eur2(totals().cre)));
    // 2. import 4 BP + TR
    const before=await tot(pg);
    await pg.evaluate(()=>go('cash'));await pg.waitForTimeout(200);
    await pg.setInputFiles('input[data-act=bpfile]',fs.readdirSync(BPDIR).filter(f=>f.endsWith('.pdf')).map(f=>BPDIR+f));await pg.waitForTimeout(6000);
    await pg.setInputFiles('input[data-act=trfile]',TRPDF);await pg.waitForTimeout(5000);
    log('[2] totale prima',before,'dopo',await tot(pg));
    log('[2] cosa è cambiato:',await pg.$eval('.card.chg',e=>e.innerText.replace(/\n+/g,' | ')).catch(()=>'ASSENTE'));
    log('[2] discrepanza TR:',await pg.evaluate(()=>{const c=vc('tr');return c.disc?discText(S.assets.find(a=>a.id==='tr'),c.disc):'nessuna'}));
    log('[2] BP voce:',await pg.evaluate(()=>{const c=vc('bp');return eur2(c.v)+' hidden='+c.hidden+' obs='+c.list.length}),'| nella lista Panoramica:',await pg.evaluate(()=>visibleAssets().map(a=>a.id).join(',')));
    log('[2] quote:',await pg.evaluate(()=>Object.values(reg().H).map(h=>h.isin+' '+h.q+' buy '+h.buy+' sell '+h.sell).join(' ; ')));
    await pg.evaluate(()=>go('home'));await pg.waitForTimeout(300);
    log('[2] da fare home:',await pg.$$eval('.todo .li',e=>e.map(x=>x.innerText.replace(/\n+/g,' / '))));
    await pg.screenshot({path:OUT+'scen-home-after-import.png',fullPage:false});
    stImp=await imp(pg);fs.writeFileSync('/tmp/imp10.json',stImp);
    // RICONCILIAZIONE: prima e dopo la conferma delle buste lette da Claude
    const RR=()=>pg.evaluate(()=>reconAll().map(r=>(r.c.endsWith('-13')?'13a'+r.c.slice(2,4):r.c.slice(2))+':'+r.es).join(' '));
    log('[R1] esiti prima della conferma:',await RR());
    await pg.evaluate(()=>go('cash'));await pg.waitForTimeout(200);
    for(const y of ['2025','2026']){await pg.click(`[data-act=bconfy][data-y="${y}"]`);await pg.waitForTimeout(300)}
    log('[R1] esiti dopo la conferma:',await RR());
    log('[R1] stipendio gen 2026:',await pg.evaluate(()=>chipTxt(incObs('2026-01').cur)),'| giu 2026:',await pg.evaluate(()=>reconRow('2026-06').note),'| lug 2026:',await pg.evaluate(()=>chipTxt(incObs('2026-07').cur)+' / accredito '+chipTxt(incObs('2026-07').list.find(o=>/^rep/.test(o.id)))),'| set 2026:',await pg.evaluate(()=>reconRow('2026-09').note));
    log('[R1] avvisi:',await pg.evaluate(()=>alerts().filter(a=>/busta|estratto/i.test(a.t)).map(a=>a.t)));
    log('[R1] cosa è cambiato:',await pg.$eval('.card.chg p',e=>e.textContent).catch(()=>'-'),'| totale',await tot(pg));
    log('[R1] controllo interno lug 2025:',await pg.evaluate(()=>JSON.stringify(reconRow('2025-07').chk)));
    // regola dell'anno
    log('[Y] periodi:',await pg.evaluate(()=>['Buste Paga e Contratti/Buste Paga Galileo 2026/10_OTTOBRE.pdf','Buste Paga e Contratti/Buste Paga Galileo 2025/12_DICEMBRE XIII.pdf','Buste Paga e Contratti/Buste Paga Galileo 2026/1_CU 2026.pdf','Buste Paga e Contratti/DA.DIF/GALILEO - Vecchio Francesco_ Aprile 2025.pdf'].map(r=>JSON.stringify(docPeriod(r))).join(' ')));
    await pg.evaluate(()=>{const rel='Buste Paga e Contratti/Buste Paga Galileo 2026/10_OTTOBRE.pdf',per=docPeriod(rel),b={y:2025,m:10,netto:1318,lordo:1438.66,tratt:176.94};A.bst={st:'review',fname:'10_OTTOBRE.pdf',rel,per,src:'ai',b,warn:[],block:periodBlock(per,b)};render()});
    const nB=await pg.evaluate(()=>IMP.buste.length);await pg.click('[data-act=bustaok]');await pg.waitForTimeout(200);
    log('[Y] busta 2025 nella cartella 2026:',await pg.$eval('.rev .msg.ko',e=>e.textContent).catch(()=>'-'),'| salvata?',(await pg.evaluate(()=>IMP.buste.length))!==nB);
    await pg.evaluate(()=>{A.bst=null;A.recOpen='2026-06';render();document.querySelector('#rec-card').scrollIntoView()});await pg.waitForTimeout(200);
    await pg.screenshot({path:OUT+'scen-recon-desk.png'});
    stImpConf=await imp(pg);
    // 3. aggiornamento manuale conto remunerato con data
    await pg.evaluate(()=>openUpdateValue('tr'));await pg.waitForTimeout(300);
    await pg.fill('#fu-v','14.250,00');await pg.fill('#fu-d','2026-11-28');await pg.click('form[data-act=fupd] button[type=submit]');await pg.waitForTimeout(300);
    log('[3] totale dopo manuale TR 14.250 (28/11):',await tot(pg),'| chip',await pg.evaluate(()=>chipTxt(vc('tr').cur)),'| disc',await pg.evaluate(()=>!!vc('tr').disc));
    // una data più vecchia dell'attuale non cambia il valore in uso
    await pg.evaluate(()=>openUpdateValue('tr'));await pg.fill('#fu-v','10.000,00');await pg.fill('#fu-d','2026-10-01');await pg.click('form[data-act=fupd] button[type=submit]');await pg.waitForTimeout(300);
    log('[3] dopo valore 10.000 del 01/10 (più vecchio):',await tot(pg),'| in uso',await pg.evaluate(()=>eur2(vc('tr').v)));
    // 4. «Usa il valore verificato» / conferma (su stato fresco più avanti)
    // 5. valore vecchio 40 giorni
    await pg.evaluate(()=>{const d=new Date();d.setDate(d.getDate()-40);openUpdateValue('msft');document.querySelector('#fu-v').value='53,92';document.querySelector('#fu-d').value=iso(d)});
    await pg.click('form[data-act=fupd] button[type=submit]');await pg.waitForTimeout(200);
    log('[5] msft con data -40 gg: in uso',await pg.evaluate(()=>chipTxt(vc('msft').cur,vc('msft').stale)),'(la B del 26/11 resta più recente)');
    await pg.evaluate(()=>{const o=S.obs.find(x=>x.id==='mig_cassa');const d=new Date();d.setDate(d.getDate()-40);o.d=iso(d);regDirty();persist();go('fonti')});await pg.waitForTimeout(300);
    log('[5] cassa con osservazione di 40 giorni fa:',await pg.evaluate(()=>chipTxt(vc('cassa').cur,vc('cassa').stale)),'| da sistemare:',await pg.evaluate(()=>regTodo().map(x=>x.t)),'| Fonti mostra:',await pg.$$eval('.card .li b.wrap',e=>e.map(x=>x.textContent).filter(t=>/aggiornare|Discrep/.test(t))));
    log('[1-5] console:',logs.length?logs:'pulita');
    await ctx.close()}
  // 4. discrepanza: conferma / usa verificato (stato fresco + import salvato)
  {const {ctx,pg,logs}=await page({width:1280,height:800},'light',{imp:stImp});
    log('[4] totale con estratti salvati',await tot(pg),'| disc',await pg.evaluate(()=>!!vc('tr').disc));
    await pg.evaluate(()=>openSourceDetail('tr'));await pg.waitForTimeout(300);
    await pg.screenshot({path:OUT+'scen-detail-tr-disc.png'});
    await pg.click('[data-act=fver]');await pg.waitForTimeout(200);log('[4] usa verificato → totale',await tot(pg),'| in uso',await pg.evaluate(()=>chipTxt(vc('tr').cur,vc('tr').stale)));
    await pg.evaluate(()=>{delete S.pin.tr;regDirty();persist();render()});
    await pg.click('[data-act=fconf]');await pg.waitForTimeout(200);log('[4] conferma → totale',await tot(pg),'| disc ack',await pg.evaluate(()=>vc('tr').disc&&vc('tr').disc.ack),'| todo disc',await pg.evaluate(()=>todo().filter(x=>x.k==='disc').length));
    // report completo: livello e data per ogni valore
    const md=await pg.evaluate(()=>rpMd(rpModel(Object.assign({},A.rp,{secs:Object.fromEntries(RP_SECS.map(s=>[s[0],true]))}))));
    fs.writeFileSync(OUT+'report.md',md);
    const vals=md.split('\n').filter(l=>/€/.test(l)&&/\[/.test(l));
    log('[R] righe con € e fonte:',vals.length,'| esempi:\n   '+md.split('\n').filter(l=>/^\| (Cassa|Conto|ETF|Micro|Credito)/.test(l)).join('\n   '));
    const html=await pg.evaluate(()=>rpDoc(rpModel(Object.assign({},A.rp,{secs:Object.fromEntries(RP_SECS.map(s=>[s[0],true]))}))));fs.writeFileSync(OUT+'report.html',html);
    const csv=await pg.evaluate(()=>{const m=rpModel(Object.assign({},A.rp,{secs:Object.fromEntries(RP_SECS.map(s=>[s[0],true]))}));return rpTables(m).filter(t=>/patrimonio|osservazioni/.test(t.n)).map(t=>t.n+'\n'+toCsv(t)).join('\n')});fs.writeFileSync(OUT+'report-patrimonio.csv',csv);
    log('[4] console:',logs.length?logs:'pulita');await ctx.close()}
  // 6. busta simulata (sample mock) → stipendio ottobre A
  {const {ctx,pg,logs}=await page({width:1280,height:800},'light',{imp:stImp,sample:1});
    log('[6] ottobre prima:',await pg.evaluate(()=>{const r=incObs('2026-10');return (r.v==null?'—':eur2(r.v))+' '+chipTxt(r.cur)}));
    await pg.evaluate(()=>go('cash'));await pg.waitForTimeout(200);
    await pg.setInputFiles('input[data-act=bufile]',BUSTA);await pg.waitForTimeout(4000);
    await pg.click('[data-act=bustaok]');await pg.waitForTimeout(400);
    log('[6] ottobre dopo conferma:',await pg.evaluate(()=>{const r=incObs('2026-10');return eur2(r.v)+' '+chipTxt(r.cur)+' | esito '+reconRow('2026-10').es+' ('+reconRow('2026-10').note+')'}));
    await pg.evaluate(()=>closeReceipt&&closeReceipt());await pg.waitForTimeout(200);
    log('[6] cosa è cambiato:',await pg.$eval('.card.chg',e=>e.innerText.replace(/\n+/g,' | ')).catch(()=>'ASSENTE'));
    log('[6] totale',await tot(pg),'| console:',logs.length?logs:'pulita');await ctx.close()}
  // 7. stato v9 salvato (migrazione): totale invariato
  {const v9=fs.readFileSync('/tmp/v9state.json','utf8');const {ctx,pg,logs}=await page({width:1280,height:800},'light',{state:v9});
    log('[7] migrazione v9 → totale',await tot(pg),'| obs',await pg.evaluate(()=>S.obs.length),'| crediti',await pg.evaluate(()=>S.cred.map(c=>c.who+' '+c.a).join(', ')),'| console',logs.length?logs:'pulita');await ctx.close()}
  // 8. screenshot
  if(MODE!=='noshots')for(const theme of ['light','dark'])for(const [vn,vp] of [['mob',{width:390,height:844}],['desk',{width:1280,height:800}]]){
    const {ctx,pg}=await page(vp,theme,{imp:stImp});
    await pg.evaluate(()=>document.querySelector('.card.rel').scrollIntoView({block:'start'}));await pg.waitForTimeout(150);
    await pg.screenshot({path:OUT+`${vn}-home-${theme}.png`});
    await pg.evaluate(()=>{A.fv=null;go('fonti')});await pg.waitForTimeout(250);await pg.screenshot({path:OUT+`${vn}-fonti-${theme}.png`});
    await pg.evaluate(()=>{document.querySelectorAll('.card')[3].scrollIntoView({block:'start'})});await pg.waitForTimeout(150);await pg.screenshot({path:OUT+`${vn}-fonti2-${theme}.png`});
    await pg.evaluate(()=>openSourceDetail('tr'));await pg.waitForTimeout(250);await pg.evaluate(()=>window.scrollTo(0,0));await pg.screenshot({path:OUT+`${vn}-detail-${theme}.png`});
    await pg.evaluate(()=>document.querySelector('.list.obs').scrollIntoView({block:'center'}));await pg.waitForTimeout(150);await pg.screenshot({path:OUT+`${vn}-detail2-${theme}.png`});
    await pg.evaluate(()=>openSourceDetail('ndx'));await pg.waitForTimeout(250);await pg.evaluate(()=>window.scrollTo(0,0));await pg.screenshot({path:OUT+`${vn}-detail-etf-${theme}.png`});
    {const c2=await page(vp,theme,{imp:stImpConf});await c2.pg.evaluate(()=>{go('cash');A.recOpen='2026-06';render();document.querySelector('#rec-card').scrollIntoView({block:'start'})});await c2.pg.waitForTimeout(200);
      await c2.pg.screenshot({path:OUT+`${vn}-recon-${theme}.png`});await c2.pg.evaluate(()=>{const t=document.querySelectorAll('.rec-y')[1];if(t)t.scrollIntoView({block:'start'})});await c2.pg.waitForTimeout(150);await c2.pg.screenshot({path:OUT+`${vn}-recon2-${theme}.png`});await c2.ctx.close()}
    if(theme==='light'){await pg.evaluate(()=>go('set'));await pg.waitForTimeout(200);await pg.evaluate(()=>document.querySelector('.ae[data-id]').scrollIntoView({block:'center'}));await pg.screenshot({path:OUT+`${vn}-set-${theme}.png`});
      await pg.evaluate(()=>go('cash'));await pg.waitForTimeout(200);await pg.evaluate(()=>document.querySelector('.tbl.rec').scrollIntoView({block:'center'}));await pg.screenshot({path:OUT+`${vn}-rec-${theme}.png`})}
    await ctx.close()}
  await br.close();
})().catch(e=>{console.error(e);process.exit(1)});
