// v8: modal «Configura automazioni» — browser senza claude, desktop non installato, installato (prompt→granted), permesso negato
const {chromium}=require('/opt/npm-tools/node_modules/playwright');
const fs=require('fs'),cp=require('child_process');
const URL='file:///home/claude/finanze/index.html',OUT='/home/claude/finanze/shots/v8/';
const HOME='/tmp/v8home',FIN=HOME+'/OneDrive/Finanza';
cp.execSync(`rm -rf ${HOME} && mkdir -p "${FIN}/Report e Analisi" "${FIN}/App"`);
const VPS=[['mob',{width:390,height:844}],['desk',{width:1280,height:800}]];
const yahoo=JSON.stringify({chart:{result:[{meta:{regularMarketPrice:41.23,currency:'EUR',regularMarketTime:Math.floor(Date.now()/1000)},timestamp:[1,2,3],indicators:{quote:[{close:[44,45,41.23],high:[45,46,42]}]}}]}});
(async()=>{
  const br=await chromium.launch({executablePath:'/usr/bin/google-chrome'});
  const log=(...a)=>console.log(...a);
  async function page(vp,theme,mock){
    const ctx=await br.newContext({viewport:vp,deviceScaleFactor:1});const pg=await ctx.newPage();const logs=[];
    pg.on('console',m=>{if(['error','warning'].includes(m.type()))logs.push(m.type()+': '+m.text())});pg.on('pageerror',e=>logs.push('pageerror: '+e.message));
    await pg.route('https://fonts.googleapis.com/**',r=>r.fulfill({body:'',contentType:'text/css'}));
    await pg.exposeFunction('__fs',async(op,a)=>{if(!String(a).startsWith(HOME))throw new Error('fuori cartella');if(op==='exists')return fs.existsSync(a);if(op==='readdir')return fs.readdirSync(a);if(op==='mkdir'){fs.mkdirSync(a,{recursive:true});return true}if(op==='writeFile')return true;if(op==='readFile')return fs.readFileSync(a,'utf8');if(op==='stat'){const s=fs.statSync(a);return {mtimeMs:s.mtimeMs,isDirectory:s.isDirectory()}}});
    await pg.exposeFunction('__exec',async c=>{try{const out=cp.execSync(c,{timeout:15000,stdio:['ignore','pipe','pipe']}).toString();return {stdout:out,stderr:'',code:0}}catch(e){return {stdout:String(e.stdout||''),stderr:String(e.stderr||''),code:e.status==null?1:e.status}}});
    await pg.addInitScript(([t,mock,home,yahoo])=>{if(!sessionStorage.getItem('i')){sessionStorage.setItem('i','1');localStorage.clear();localStorage.setItem('fin3_theme',t)}
      if(!mock)return;window.__log=[];window.__ntf=[];
      if(mock==='inst'){let st='available';window.claude={use:async n=>n==='desktop'?{install:{state:async()=>st,request:async()=>{window.__log.push('install.request');st='installed'}}}:null};return}
      let P=mock==='ok'?{'full-access':'granted',notifications:'granted','menu-bar':'granted'}:mock==='denied'?{'full-access':'granted',notifications:'denied','menu-bar':'granted'}:{'full-access':'prompt',notifications:'prompt','menu-bar':'prompt'};
      const fsx={};for(const op of ['exists','readFile','writeFile','mkdir','readdir','stat'])fsx[op]=(a,b)=>window.__fs(op,a,typeof b==='object'?null:b);
      const exec=async c=>{window.__log.push('exec '+c.slice(0,60));if(/HOME/.test(c))return {stdout:home,stderr:'',code:0};
        if(mock==='denied')return window.__exec(c);   // curl reale (qui il proxy risponde 403)
        if(/yahoo/.test(c))return /IS3N/.test(c)&&mock!=='ok'?{stdout:'',stderr:'curl: (22) 404',code:22}:{stdout:yahoo,stderr:'',code:0};
        if(/tradegate/.test(c))return {stdout:'',stderr:'curl: (28) timeout',code:28};
        if(/frankfurter/.test(c))return {stdout:'{"date":"2026-11-26","rates":{"USD":1.0544}}',stderr:'',code:0};
        return {stdout:'',stderr:'x',code:6}};
      const D={fs:fsx,os:{platform:async()=>'linux'},childProcess:{exec},
        permissions:{state:async()=>Object.assign({},P),request:async a=>{window.__log.push('permissions.request '+a.join(','));for(const k of a)if(P[k]==='prompt')P[k]='granted';return Object.assign({},P)},manage:async()=>{window.__log.push('permissions.manage')}},
        notification:{show:async o=>{window.__ntf.push(o.body)}},tray:{set:async()=>{}},app:{dock:{setIcon:async()=>{},setBadge:async()=>{}}},shell:{openPath:async p=>{window.__log.push('openPath '+p)}}};
      window.claude={use:async n=>n==='desktop'?D:null}},[theme,mock||'',HOME,yahoo]);
    await pg.goto(URL);await pg.waitForTimeout(900);return {ctx,pg,logs};
  }
  const shot=async(pg,name)=>{await pg.waitForTimeout(350);await pg.screenshot({path:OUT+name+'.png'});
    // anche il contenuto completo del corpo del modal (scroll), per controllo
    const h=await pg.evaluate(()=>{const b=document.querySelector('#cf-bd');return b?b.scrollHeight:0});
    if(h){await pg.evaluate(()=>{const b=document.querySelector('#cf-bd');b.scrollTop=b.scrollHeight});await pg.waitForTimeout(150);await pg.screenshot({path:OUT+name+'-fine.png'});await pg.evaluate(()=>{document.querySelector('#cf-bd').scrollTop=0})}};
  const st=pg=>pg.evaluate(()=>[1,2,3,4,5,6].map(i=>(document.querySelector('#cf-s'+i)||{}).textContent).join(' | ')+' || '+document.querySelector('#cf-sum').textContent.trim()+' || '+document.querySelector('#cf-main').textContent.trim());
  // 0. browser senza claude
  {const {ctx,pg,logs}=await page({width:1280,height:800},'light');
    log('[browser] totale',await pg.$eval('.bal-v',e=>e.getAttribute('aria-label')),'| hstat',await pg.$eval('#hstat',e=>e.tagName+' '+e.getAttribute('aria-haspopup')+' «'+e.textContent+'»'));
    await pg.focus('#hstat');await pg.keyboard.press('Enter');await pg.waitForTimeout(300);
    log('[browser] modal aperto',await pg.$eval('#cfg',e=>!e.hidden),'| focus',await pg.evaluate(()=>document.activeElement.className),'| app inert',await pg.evaluate(()=>document.getElementById('app').inert));
    log('[browser] stati:',await st(pg));
    for(let i=0;i<40;i++)await pg.keyboard.press('Tab');log('[browser] focus dopo 40 Tab dentro il modal:',await pg.evaluate(()=>document.querySelector('#cfg').contains(document.activeElement)));
    await pg.keyboard.press('Escape');await pg.waitForTimeout(200);log('[browser] Esc chiude',await pg.$eval('#cfg',e=>e.hidden),'| focus torna su',await pg.evaluate(()=>document.activeElement.id));
    await pg.click('#hstat');await pg.waitForTimeout(200);await pg.mouse.click(20,400);await pg.waitForTimeout(200);log('[browser] clic sullo sfondo chiude',await pg.$eval('#cfg',e=>e.hidden));
    await pg.click('#tab-set');await pg.waitForTimeout(300);await pg.click('#cf-open-set');await pg.waitForTimeout(200);log('[browser] dal Profilo apre',await pg.$eval('#cfg',e=>!e.hidden));
    await pg.click('#cf-x');await pg.waitForTimeout(200);log('[browser] X chiude, focus',await pg.evaluate(()=>document.activeElement.id));
    log('[browser] console:',logs.length?logs:'pulita','| totale',await pg.evaluate(()=>eur2(totals().tot)));await ctx.close()}
  for(const theme of ['light','dark'])for(const [vn,vp] of VPS){
    // 1. desktop non installato, install.state 'available'
    {const {ctx,pg,logs}=await page(vp,theme,'inst');await pg.click('#hstat');
      if(theme==='light'&&vn==='desk')log('[inst] stati:',await st(pg));
      await shot(pg,`${vn}-inst-${theme}`);
      if(theme==='light'&&vn==='desk'){await pg.click('#cf-inst');await pg.waitForTimeout(300);log('[inst] dopo Installa:',await pg.evaluate(()=>window.__log),await st(pg),'| chip',await pg.$eval('.cf-b .chip.ok',e=>e.textContent).catch(()=>'-'))}
      if(logs.length)log('[inst] console',logs);await ctx.close()}
    // 2. installato, permessi prompt → request → granted
    {const {ctx,pg,logs}=await page(vp,theme,'prompt');
      if(theme==='light'&&vn==='desk')log('[prompt] header:',await pg.$eval('#hstat',e=>e.textContent),'| log al caricamento',await pg.evaluate(()=>window.__log.filter(x=>/permissions/.test(x))));
      await pg.click('#hstat');await shot(pg,`${vn}-prompt-${theme}`);
      if(theme==='light'&&vn==='desk')log('[prompt] stati prima:',await st(pg),'| prova fonti disabilitata',await pg.$eval('#cf-test',e=>e.disabled));
      await pg.click('#cf-req');await pg.waitForTimeout(1200);
      if(theme==='light'&&vn==='desk'){log('[prompt] dopo Concedi:',await pg.evaluate(()=>window.__log.filter(x=>/permissions/.test(x))),await st(pg),'| A.mode',await pg.evaluate(()=>A.mode));
        await pg.click('#cf-fv');await pg.waitForTimeout(400);log('[prompt] Verifica cartella:',await pg.$eval('#cf-fv ~ * , .cf-res',e=>e.textContent).catch(()=>'-'),await pg.evaluate(()=>A.cf.fol&&A.cf.fol.msg));
        await pg.click('#cf-test');await pg.waitForFunction(()=>A.cf.test&&A.cf.test.rows,null,{timeout:20000});log('[prompt] Prova fonti:',await pg.evaluate(()=>A.cf.test.rows.map(r=>r.src+'/'+r.k+':'+(r.skip?'skip':r.ok?'ok '+r.price:'ko '+r.err)).join('; ')));
        await pg.click('#cf-ntest');await pg.waitForTimeout(200);log('[prompt] Notifica di prova:',await pg.evaluate(()=>window.__ntf));
        await pg.click('#cf-fq-30');await pg.click('#cf-fc-never');await pg.click('#cf-boot');log('[prompt] auto:',await pg.evaluate(()=>JSON.stringify(S.auto)+' refreshEvery '+refreshEvery()+' label '+freqLabel()));
        await pg.click('#cf-fc-6h');await pg.click('#cf-boot');
        // input Ticker modificato nel modal → stesso stato di Profilo
        await pg.fill('#cf-et-n','sxrv.de');await pg.press('#cf-et-n','Tab');log('[prompt] ticker salvato',await pg.evaluate(()=>S.etfs.n.tick),'| focus dopo Tab',await pg.evaluate(()=>document.activeElement.id));
      }
      await pg.evaluate(()=>document.querySelector('#cf-bd').scrollTop=0);await shot(pg,`${vn}-granted-${theme}`);
      if(theme==='light'&&vn==='desk'){log('[prompt] stati dopo prove:',await st(pg),'| hstat',await pg.$eval('#hstat',e=>e.textContent));
        await pg.click('#cf-main');await pg.waitForTimeout(300);log('[prompt] Disattiva:',await pg.evaluate(()=>A.mode+' timer '+A.timer+' S.auto.on '+S.auto.on),await st(pg));
        await pg.click('#cf-main');await pg.waitForTimeout(800);log('[prompt] Attiva:',await pg.evaluate(()=>A.mode+' S.auto.on '+S.auto.on),await st(pg));
        await pg.keyboard.press('Escape');await pg.waitForTimeout(200);log('[prompt] chiuso, focus',await pg.evaluate(()=>document.activeElement.id),'| totale',await pg.evaluate(()=>eur2(totals().tot)))}
      if(logs.length)log('[prompt] console',logs);await ctx.close()}
    // 3. un permesso negato (notifiche); curl reale
    {const {ctx,pg,logs}=await page(vp,theme,'denied');await pg.click('#hstat');await pg.waitForTimeout(300);
      if(theme==='light'&&vn==='desk'){log('[denied] stati:',await st(pg),'| pulsanti',await pg.$$eval('.cf-b .btns button',b=>b.map(x=>x.id+(x.disabled?'(off)':'')).join(',')));
        await pg.click('#cf-man');await pg.waitForTimeout(200);log('[denied] manage:',await pg.evaluate(()=>window.__log.filter(x=>/permissions/.test(x))));
        await pg.click('#cf-test');await pg.waitForFunction(()=>A.cf.test&&A.cf.test.rows,null,{timeout:60000});log('[denied] Prova fonti (curl reale):',await pg.evaluate(()=>A.cf.test.rows.filter(r=>!r.skip).map(r=>r.src+'/'+r.k+':'+(r.ok?'ok':'ko '+r.err)).join('; ')))}
      else{await pg.click('#cf-test');await pg.waitForFunction(()=>A.cf.test&&A.cf.test.rows,null,{timeout:60000})}
      await pg.evaluate(()=>{const b=document.querySelector('#cf-bd');const s=document.querySelector('#cf-h2').closest('section');b.scrollTop=s.offsetTop-10});await pg.waitForTimeout(200);await pg.screenshot({path:OUT+`${vn}-denied-${theme}.png`});
      await pg.evaluate(()=>{const b=document.querySelector('#cf-bd');const s=document.querySelector('#cf-h4').closest('section');b.scrollTop=s.offsetTop+s.offsetHeight-b.clientHeight+10});await pg.waitForTimeout(200);await pg.screenshot({path:OUT+`${vn}-denied-test-${theme}.png`});
      if(logs.length)log('[denied] console',logs);await ctx.close()}
  }
  for(const theme of ['light','dark'])for(const [vn,vp] of VPS){const {ctx,pg,logs}=await page(vp,theme,'ok');await pg.click('#hstat');await pg.click('#cf-fv');await pg.waitForTimeout(300);
    await pg.click('#cf-test');await pg.waitForFunction(()=>A.cf.test&&A.cf.test.rows,null,{timeout:20000});await pg.evaluate(()=>{document.querySelectorAll('.toast').forEach(t=>t.remove());document.querySelector('#cf-bd').scrollTop=0});
    if(theme==='light'&&vn==='desk')log('[ok] stati:',await st(pg),'| banner',await pg.$eval('.cf-ok',e=>e.textContent).catch(()=>'-'));
    await shot(pg,`${vn}-ready-${theme}`);if(logs.length)log('[ok] console',logs);await ctx.close()}
  // Profilo con link
  {const {ctx,pg}=await page({width:1280,height:800},'light','prompt');await pg.click('#tab-set');await pg.waitForTimeout(300);const el=await pg.$('#cf-open-set');await el.scrollIntoViewIfNeeded();await pg.screenshot({path:OUT+'desk-profilo-link-light.png'});await ctx.close()}
  await br.close();
})().catch(e=>{console.error(e);process.exit(1)});
