// v9: «Esporta report completo» — browser senza claude, downloads simulato, desktop simulato (fs reale su /tmp, print → page.pdf)
const {chromium}=require('/opt/npm-tools/node_modules/playwright');
const fs=require('fs'),cp=require('child_process'),path=require('path');
const URL='file:///home/claude/finanze/index.html',OUT='/home/claude/finanze/shots/v9/',DOUT=OUT+'out/';
const HOME='/tmp/v9home',FIN=HOME+'/OneDrive/Finanza',REP=FIN+'/Report e Analisi/';
cp.execSync(`rm -rf ${HOME} "${DOUT}" && mkdir -p "${REP}" "${FIN}/App" "${DOUT}desk" && cp "/mnt/user-data/uploads/Finanza/Report e Analisi/"*.md "${REP}" 2>/dev/null || true`);
let seed=JSON.parse(fs.readFileSync('/tmp/seed7.json','utf8'));
seed.buste=[{id:'2026-10',y:2026,m:10,src:'man',fname:'10_OTTOBRE.pdf',t:Date.now(),warn:[],lordo:1438.66,tratt:120.66,netto:1318,inps:132.36,irpef:0,addiz:0,giorni:26,ore:168,ferie:40,perm:20,mal:3,ferieG:16,permG:4},
  {id:'2026-08',y:2026,m:8,src:'ai',fname:'8_AGOSTO.pdf',t:Date.now(),warn:['netto da verificare'],lordo:1620,tratt:119,netto:1501,inps:149,irpef:0,addiz:0,giorni:26,ore:168,ferie:null,perm:null,mal:0,ferieG:null,permG:null}];
seed.ts=Date.now();seed=JSON.stringify(seed);
const log=(...a)=>console.log(...a);
(async()=>{
  const br=await chromium.launch({executablePath:'/usr/bin/google-chrome'});
  async function page(vp,theme,mock,withSeed){
    const ctx=await br.newContext({viewport:vp,deviceScaleFactor:1});const pg=await ctx.newPage();const logs=[],reqs=[];
    pg.on('console',m=>{if(['error','warning'].includes(m.type()))logs.push(m.type()+': '+m.text())});pg.on('pageerror',e=>logs.push('pageerror: '+e.message));
    pg.on('request',r=>{if(!/^(file|data|blob):/.test(r.url()))reqs.push(r.url())});
    await pg.route('https://fonts.googleapis.com/**',r=>r.fulfill({body:'',contentType:'text/css'}));
    await pg.exposeFunction('__fs',async(op,a,b,enc)=>{if(!String(a).startsWith(HOME))throw new Error('fuori cartella');
      if(op==='exists')return fs.existsSync(a);if(op==='readdir')return fs.readdirSync(a);if(op==='mkdir'){fs.mkdirSync(a,{recursive:true});return true}
      if(op==='writeFile'){if(!/Report e Analisi/.test(a))return true;fs.writeFileSync(a,enc==='base64'?Buffer.from(b,'base64'):b);return true}
      if(op==='readFile')return fs.readFileSync(a,'utf8');if(op==='stat'){const s=fs.statSync(a);return {mtimeMs:s.mtimeMs,size:s.size,isDirectory:s.isDirectory()}}});
    await pg.exposeFunction('__dl',async(name,b64)=>{fs.writeFileSync(DOUT+name,Buffer.from(b64,'base64'));return true});
    let printN=0;
    await pg.exposeFunction('__print',async()=>{printN++;const f=OUT+'app-print-'+printN+'.pdf';await pg.pdf({path:f,format:'A4',preferCSSPageSize:true,printBackground:true});return f});
    await pg.addInitScript(([t,mock,home,seed])=>{if(!sessionStorage.getItem('i')){sessionStorage.setItem('i','1');localStorage.clear();localStorage.setItem('fin3_theme',t);if(seed)localStorage.setItem('fin3_imp',seed)}
      if(!mock)return;window.__log=[];window.__dlmode='ok';
      const toB64=async d=>{const u=d instanceof Blob?new Uint8Array(await d.arrayBuffer()):typeof d==='string'?new TextEncoder().encode(d):new Uint8Array(d);let s='';for(let i=0;i<u.length;i+=32768)s+=String.fromCharCode.apply(null,u.subarray(i,i+32768));return [btoa(s),u.length]};
      const downloads={save:async({filename,data})=>{const [b,n]=await toB64(data);window.__log.push('save '+filename+' '+n+' '+(data instanceof Blob?'Blob':typeof data));
        if(window.__dlmode==='declined'){window.__dlmode='ok';throw {code:'declined',message:'no'}}
        if(window.__dlmode==='rate'){window.__dlmode='ok';throw {code:'rate_limited',message:'slow'}}
        if(window.__dlmode==='gone'){throw {code:'capability_removed',message:'x'}}
        await window.__dl(filename,b);return {status:'saved'}}};
      let D=null;
      if(mock==='desk'){const fsx={};for(const op of ['exists','readFile','mkdir','readdir','stat'])fsx[op]=(a,b)=>window.__fs(op,a,null);
        fsx.writeFile=(a,b,enc)=>{window.__log.push('writeFile '+a.split('/').pop()+' '+(enc||''));return window.__fs('writeFile',a,b,enc)};
        D={fs:fsx,os:{platform:async()=>'linux'},childProcess:{exec:async c=>/HOME/.test(c)?{stdout:home,stderr:'',code:0}:{stdout:'',stderr:'offline',code:6}},
          permissions:{state:async()=>({'full-access':'granted',notifications:'granted','menu-bar':'granted'}),request:async()=>({'full-access':'granted'}),manage:async()=>{}},
          notification:{show:async()=>{}},tray:{set:async()=>{}},app:{dock:{setIcon:async()=>{},setBadge:async()=>{}}},
          shell:{openPath:async p=>{window.__log.push('openPath '+p)},showItemInFolder:async p=>{window.__log.push('show '+p)}},
          window:{print:async()=>{window.__log.push('print');if(window.__pmode==='busy'){window.__pmode='';throw {code:'EBUSY',message:'busy'}}if(window.__pmode==='nosup'){window.__pmode='';throw {code:'ENOTSUP',message:'no'}}await window.__print()}}};
        window.__S0=1}
      window.claude={use:async n=>n==='downloads'?downloads:n==='desktop'?D:null}},[theme,mock||'',HOME,withSeed?seed:'']);
    await pg.goto(URL);await pg.waitForTimeout(900);return {ctx,pg,logs,reqs};
  }
  const R=pg=>pg.evaluate(()=>({sum:(document.querySelector('#rp-sum')||{}).textContent,msg:[...document.querySelectorAll('.rp-ft .cf-res')].map(e=>e.textContent).join(' + '),btns:[...document.querySelectorAll('.rp-ft .btns button')].map(b=>b.id+(b.disabled?'(off)':''))}));
  // 0. browser senza claude
  {const {ctx,pg,logs,reqs}=await page({width:1280,height:800},'light');
    log('[browser] totale',await pg.$eval('.bal-v',e=>e.getAttribute('aria-label')),'| richieste esterne',reqs);
    await pg.focus('#rp-open-home');await pg.keyboard.press('Enter');await pg.waitForTimeout(300);
    log('[browser] modal aperto',await pg.$eval('#rpm',e=>!e.hidden),'| app inert',await pg.evaluate(()=>document.getElementById('app').inert),'| privacy',await pg.evaluate(()=>[A.rp.mov,A.rp.bud]),'| sezioni',await pg.evaluate(()=>Object.values(A.rp.secs).filter(Boolean).length));
    log('[browser] piede:',JSON.stringify(await R(pg)));
    for(let i=0;i<60;i++)await pg.keyboard.press('Tab');log('[browser] focus dopo 60 Tab nel modal:',await pg.evaluate(()=>document.querySelector('#rpm').contains(document.activeElement)));
    await pg.click('#rp-f-pdf');log('[browser] PDF:',JSON.stringify(await R(pg)));
    await pg.screenshot({path:OUT+'desk-browser-nodl-light.png'});
    await pg.keyboard.press('Escape');await pg.waitForTimeout(200);log('[browser] Esc chiude',await pg.$eval('#rpm',e=>e.hidden),'| focus su',await pg.evaluate(()=>document.activeElement.id));
    await pg.click('#rp-open-home');await pg.mouse.click(15,400);await pg.waitForTimeout(150);log('[browser] sfondo chiude',await pg.$eval('#rpm',e=>e.hidden));
    await pg.click('#tab-set');await pg.click('#rp-open-set');await pg.click('#rp-x');log('[browser] da Profilo + X, focus',await pg.evaluate(()=>document.activeElement.id));
    await pg.evaluate(()=>{A.toolsG='doc';go('tools')});await pg.click('#rp-open-tools');log('[browser] da Strumenti aperto',await pg.$eval('#rpm',e=>!e.hidden));await pg.keyboard.press('Escape');
    log('[browser] console:',logs.length?logs:'pulita','| totale',await pg.evaluate(()=>eur2(totals().tot)));await ctx.close()}
  // 1. browser con downloads simulato e dati importati
  {const {ctx,pg,logs}=await page({width:1280,height:800},'light','dl',true);
    await pg.click('#rp-open-home');await pg.waitForTimeout(300);
    log('[dl] piede html:',JSON.stringify(await R(pg)));
    await pg.screenshot({path:OUT+'desk-modal-light.png'});
    for(const f of ['html','md','csv','zip']){await pg.click('#rp-f-'+f);await pg.click('#rp-dl');await pg.waitForTimeout(500);log('[dl]',f,'→',(await R(pg)).msg)}
    await pg.click('#rp-f-pdf');log('[dl] pdf nel browser:',JSON.stringify(await R(pg)));
    await pg.click('#rp-dl');await pg.waitForTimeout(400);log('[dl] pdf → html stampabile:',(await R(pg)).msg);
    // privacy on + periodo + formati con dettaglio
    await pg.check('#rp-mov');await pg.check('#rp-bud');await pg.click('#rp-p-12m');
    await pg.click('#rp-f-zip');await pg.evaluate(()=>{window.__dlmode='ok'});
    await pg.click('#rp-dl');await pg.waitForTimeout(600);log('[dl] zip completo (movimenti+buste, 12 mesi):',(await R(pg)).msg);
    cp.execSync(`cd "${DOUT}" && for f in *.zip; do mv "$f" "full-12m-$f"; done`);
    await pg.click('#rp-f-md');await pg.click('#rp-dl');await pg.waitForTimeout(400);cp.execSync(`cd "${DOUT}" && for f in Report*.md; do mv "$f" "full-12m-$f"; done`);
    await pg.click('#rp-f-csv');await pg.click('#rp-dl');await pg.waitForTimeout(400);cp.execSync(`cd "${DOUT}" && for f in Report*CSV.zip; do mv "$f" "full-12m-$f"; done`);
    await pg.click('#rp-f-html');await pg.click('#rp-dl');await pg.waitForTimeout(400);cp.execSync(`cd "${DOUT}" && for f in Report*.html; do mv "$f" "full-12m-$f"; done`);
    // errori
    await pg.evaluate(()=>{window.__dlmode='declined'});await pg.click('#rp-dl');await pg.waitForTimeout(300);log('[dl] declined:',(await R(pg)).msg);
    await pg.evaluate(()=>{window.__dlmode='rate'});await pg.click('#rp-dl');await pg.waitForTimeout(300);log('[dl] rate_limited:',JSON.stringify(await R(pg)));
    await pg.waitForTimeout(10500);log('[dl] dopo 10 s:',JSON.stringify((await R(pg)).btns));
    await pg.evaluate(()=>{window.__dlmode='gone'});await pg.click('#rp-dl');await pg.waitForTimeout(300);log('[dl] capability_removed:',JSON.stringify(await R(pg)));
    // personalizzato
    await pg.click('#rp-p-custom');await pg.fill('#rp-from','2026-01');await pg.dispatchEvent('#rp-from','change');await pg.fill('#rp-to','2026-03');await pg.dispatchEvent('#rp-to','change');
    log('[dl] periodo personalizzato:',await pg.evaluate(()=>rpPeriod(A.rp).l+' | mesi spese '+monthStats().filter(o=>rpPeriod(A.rp).has(o.k)).map(o=>o.k).join(',')));
    await ctx.grantPermissions(['clipboard-read','clipboard-write']).catch(()=>{});await pg.click('#rp-copy');await pg.waitForTimeout(300);log('[dl] copia md:',(await R(pg)).msg);
    log('[dl] downloads:',await pg.evaluate(()=>window.__log));
    log('[dl] console:',logs.length?logs:'pulita','| totale',await pg.evaluate(()=>eur2(totals().tot)));await ctx.close()}
  // 2. desktop simulato: Salva in Report e Analisi (mai sovrascritto), Apri, stampa
  {const {ctx,pg,logs}=await page({width:1280,height:800},'light','desk',true);
    await pg.waitForTimeout(600);await pg.click('#rp-open-home');await pg.waitForTimeout(300);
    log('[desk] piede:',JSON.stringify(await R(pg)));
    await pg.click('#rp-f-md');await pg.click('#rp-save');await pg.waitForTimeout(400);log('[desk] salva md 1:',(await R(pg)).msg,'| focus',await pg.evaluate(()=>document.activeElement.id));
    await pg.click('#rp-save');await pg.waitForTimeout(400);log('[desk] salva md 2:',await pg.$eval('.rp-ft .conf',e=>e.textContent.trim()).catch(()=>'-'),'| focus',await pg.evaluate(()=>document.activeElement.id));
    await pg.screenshot({path:OUT+'desk-desktop-ask-light.png'});
    await pg.click('#rp-no');log('[desk] annulla:',await pg.$('.rp-ft .conf')?'ancora':'chiuso');
    await pg.click('#rp-save');await pg.waitForTimeout(300);await pg.click('#rp-ok');await pg.waitForTimeout(400);log('[desk] conferma (2):',(await R(pg)).msg);
    await pg.click('#rp-save');await pg.waitForTimeout(300);log('[desk] terza:',await pg.$eval('.rp-ft .conf',e=>e.textContent.trim()).catch(()=>'-'));await pg.click('#rp-ok');await pg.waitForTimeout(300);
    await pg.click('#rp-open');await pg.click('#rp-show');
    for(const f of ['html','csv','zip']){await pg.click('#rp-f-'+f);await pg.click('#rp-save');await pg.waitForTimeout(400);log('[desk] salva',f,':',(await R(pg)).msg)}
    await pg.screenshot({path:OUT+'desk-desktop-saved-light.png'});
    log('[desk] file in Report e Analisi:',fs.readdirSync(REP).filter(f=>/^Report completo/.test(f)));
    await pg.click('#rp-f-pdf');log('[desk] pdf:',JSON.stringify(await R(pg)));
    await pg.click('#rp-print');await pg.waitForTimeout(2500);log('[desk] stampa:',(await R(pg)).msg);
    await pg.evaluate(()=>{window.__pmode='busy'});await pg.click('#rp-print');await pg.waitForTimeout(300);log('[desk] EBUSY:',(await R(pg)).msg,'| classe print',await pg.evaluate(()=>document.documentElement.classList.contains('rp-printing')));
    await pg.evaluate(()=>{window.__pmode='nosup'});await pg.click('#rp-print');await pg.waitForTimeout(300);log('[desk] ENOTSUP:',(await R(pg)).msg);
    log('[desk] log:',await pg.evaluate(()=>window.__log.filter(x=>!/stato_finanze|storico|movimenti|buste|importati|Stato app/.test(x))));
    await pg.keyboard.press('Escape');log('[desk] console:',logs.length?logs:'pulita','| totale',await pg.evaluate(()=>eur2(totals().tot)));await ctx.close()}
  // 3. screenshot modal chiaro/scuro desktop e mobile, anteprima
  for(const theme of ['light','dark'])for(const [vn,vp] of [['mob',{width:390,height:844}],['desk',{width:1280,height:800}]]){
    const {ctx,pg}=await page(vp,theme,'dl',true);
    if(theme==='light'){await pg.evaluate(()=>document.querySelector('#rp-open-home').scrollIntoView({block:'center'}));await pg.waitForTimeout(200);await pg.screenshot({path:OUT+`${vn}-home-cta-${theme}.png`})}
    await pg.click('#rp-open-home');await pg.waitForTimeout(400);await pg.screenshot({path:OUT+`${vn}-modal-${theme}.png`});
    await pg.evaluate(()=>{const b=document.querySelector('#rp-bd');const s=document.querySelector('#rp-h4').closest('section');b.scrollTop=s.offsetTop-10});await pg.waitForTimeout(200);await pg.screenshot({path:OUT+`${vn}-modal-fmt-${theme}.png`});
    await pg.evaluate(()=>{const b=document.querySelector('#rp-bd');b.scrollTop=b.scrollHeight});await pg.waitForTimeout(200);await pg.screenshot({path:OUT+`${vn}-modal-pv-${theme}.png`});
    await ctx.close()}
  // 4. HTML generato: screenshot + page.pdf
  {const ctx=await br.newContext({viewport:{width:1000,height:1300}});const pg=await ctx.newPage();const logs=[],reqs=[];pg.on('console',m=>{if(['error','warning'].includes(m.type()))logs.push(m.text())});
    pg.on('request',r=>{if(!/^(file|data):/.test(r.url()))reqs.push(r.url())});
    const f=fs.readdirSync(DOUT).find(x=>/^full-12m-Report.*\.html$/.test(x));
    await pg.goto('file://'+DOUT+encodeURIComponent(f));await pg.waitForTimeout(300);
    await pg.screenshot({path:OUT+'report-html-top.png'});await pg.screenshot({path:OUT+'report-html-full.png',fullPage:true});
    await pg.pdf({path:OUT+'report.pdf',format:'A4',preferCSSPageSize:true,printBackground:true});
    log('[html] console',logs.length?logs:'pulita','| richieste esterne',reqs);await ctx.close()}
  await br.close();
})().catch(e=>{console.error(e);process.exit(1)});
