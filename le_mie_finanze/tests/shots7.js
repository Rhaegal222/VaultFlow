// v7: test Fase 2 (browser senza claude + mock desktop/sample) e screenshot delle nuove viste
const {chromium}=require('/opt/npm-tools/node_modules/playwright');
const fs=require('fs'),path=require('path'),cp=require('child_process');
const URL='file:///home/claude/finanze/index.html',OUT='/home/claude/finanze/shots/v7/';
const NM='/home/claude/pdftest/node_modules/pdfjs-dist/build/';
const SRC='/mnt/user-data/uploads/Finanza/',HOME='/tmp/v7home',FIN=HOME+'/OneDrive/Finanza';
const BPDIR=SRC+'Conti e Investimenti/Estratto Conto BancoPosta/',TRPDF=SRC+'Conti e Investimenti/Estratto Conto Trade Republic/Estratto conto movimenti.pdf';
const only=process.argv[2]||'all';
const route=async pg=>{await pg.route('https://cdnjs.cloudflare.com/**',r=>{const f=r.request().url().split('/').pop();r.fulfill({path:NM+f,contentType:'application/javascript',headers:{'access-control-allow-origin':'*'}})});
  await pg.route('https://fonts.googleapis.com/**',r=>r.fulfill({body:'',contentType:'text/css'}))};
(async()=>{
  const br=await chromium.launch({executablePath:'/usr/bin/google-chrome',args:['--allow-file-access-from-files']});
  const mk=async(vp,theme,seed,extra)=>{const ctx=await br.newContext({viewport:vp,deviceScaleFactor:1});const pg=await ctx.newPage();const logs=[],reqs=[];
    pg.on('console',m=>{if(['error','warning'].includes(m.type()))logs.push(m.type()+': '+m.text())});pg.on('pageerror',e=>logs.push('pageerror: '+e.message));
    pg.on('request',r=>{if(!r.url().startsWith('file:')&&!r.url().startsWith('data:'))reqs.push(r.url())});await route(pg);
    await pg.addInitScript(([t,seed,extra])=>{if(!sessionStorage.getItem('init')){sessionStorage.setItem('init','1');localStorage.clear();localStorage.setItem('fin3_theme',t);if(seed)localStorage.setItem('fin3_imp',seed);if(extra)for(const k in extra)localStorage.setItem(k,extra[k])}},[theme,seed||'',extra||null]);
    await pg.goto(URL);await pg.waitForTimeout(700);return {ctx,pg,logs,reqs}};
  let seed=fs.existsSync('/tmp/seed7.json')?fs.readFileSync('/tmp/seed7.json','utf8'):'';
  if(only==='all'||only==='browser'){
    const {ctx,pg,logs,reqs}=await mk({width:1280,height:800},'light');
    console.log('Totale Panoramica:',await pg.$eval('.bal-v',e=>e.getAttribute('aria-label')),'| console:',logs.length?logs:'pulita','| richieste esterne al caricamento:',reqs.length,reqs);
    console.log('Da fare (Panoramica):',await pg.$$eval('.todo .li b',e=>e.map(x=>x.textContent)));
    await pg.click('#tab-cash');await pg.waitForTimeout(400);
    await pg.setInputFiles('input[data-act=bpfile]',fs.readdirSync(BPDIR).filter(f=>f.endsWith('.pdf')).map(f=>BPDIR+f));
    await pg.waitForFunction(()=>{try{return JSON.parse(localStorage.getItem('fin3_imp')).stmts.length===4}catch(e){return false}},null,{timeout:60000});
    await pg.setInputFiles('input[data-act=trfile]',TRPDF);
    await pg.waitForFunction(()=>{try{return JSON.parse(localStorage.getItem('fin3_imp')).stmts.length===5}catch(e){return false}},null,{timeout:60000});await pg.waitForTimeout(600);
    console.log('TR msg:',await pg.$eval('.msg.ok',e=>e.textContent.trim()).catch(()=>'?'));
    // TR nel riquadro BP -> instradato al parser TR (nessun doppione)
    await pg.setInputFiles('input[data-act=bpfile]',TRPDF);await pg.waitForTimeout(3000);
    const st=await pg.evaluate(()=>{const o=JSON.parse(localStorage.getItem('fin3_imp'));return {st:o.stmts.map(s=>s.id+' '+s.acc),n:o.movs.length,tr:o.movs.filter(m=>m.acc==='tr').length}});
    console.log('Dopo reimport TR dal riquadro BP:',JSON.stringify(st));
    const k=await pg.evaluate(()=>{const ms=monthStats();return ms.map(o=>o.k+' in '+o.inc+' out '+o.out+' inv '+o.inv+' trOut '+o.trOut).join('\n  ')});
    console.log('monthStats con TR:\n  '+k);
    console.log('Abbonamenti:',await pg.evaluate(()=>subs().map(x=>x.name+' '+x.amt+'/'+x.per+' n'+x.n+' next '+x.next+(x.stale?' (stale)':'')).join(' | ')));
    console.log('Contante settimane:',await pg.evaluate(()=>{const c=cashWeeks();return c.weeks.length+' sett., oltre limite '+c.weeks.filter(w=>w.v>c.lim).length}));
    console.log('Interessi:',await pg.evaluate(()=>{const i=interest();return 'stima netta mese '+i.nM+' anno '+i.nY+' | reali '+i.tot+' | '+i.rows.map(r=>r.k+' '+r.a+' ab '+r.ab+' impl '+(r.impl&&r.impl.toFixed(2))).join(', ')}));
    console.log('Crediti:',await pg.evaluate(()=>JSON.stringify(credStats())),'| Fondo auto:',await pg.evaluate(()=>{const c=carFund();return c.cov+' / '+c.goal+' mancano '+c.miss+' al mese '+c.perM}));
    console.log('Totale Panoramica dopo import:',await pg.evaluate(()=>eur2(totals().tot)));
    seed=await pg.evaluate(()=>localStorage.getItem('fin3_imp'));fs.writeFileSync('/tmp/seed7.json',seed);
    console.log('Console durante import:',logs.length?logs:'pulita','| richieste esterne:',[...new Set(reqs)]);
    // E1 nel browser: anteprima + copia
    await pg.click('[data-act=toolsg]').catch(()=>{});
    await pg.evaluate(()=>{A.toolsG='doc';go('tools')});await pg.waitForTimeout(300);
    const md=await pg.$eval('pre.md',e=>e.textContent);console.log('E1 anteprima (prime righe):\n  '+md.split('\n').slice(0,4).join('\n  '));
    await ctx.grantPermissions(['clipboard-read','clipboard-write']).catch(()=>{});
    await pg.click('[data-act=e1copy]');await pg.waitForTimeout(300);console.log('E1 copia: toast',await pg.$eval('.toast',e=>e.textContent).catch(()=>'—'));
    await ctx.close();
  }
  if(only==='all'||only==='desk'){
    // mock desktop: fs reale su una copia della cartella Finanza, exec senza rete, notifiche registrate; sample con tools
    cp.execSync(`rm -rf ${HOME} && mkdir -p ${HOME}/OneDrive && cp -r "${SRC}" "${FIN}"`);
    const ctx=await br.newContext({viewport:{width:1280,height:800}});const pg=await ctx.newPage();const logs=[];
    pg.on('console',m=>{if(['error','warning'].includes(m.type()))logs.push(m.type()+': '+m.text())});pg.on('pageerror',e=>logs.push('pageerror: '+e.message));await route(pg);
    const inside=p=>{const r=path.resolve(p);if(!r.startsWith(HOME))throw new Error('fuori cartella: '+p);return r};
    await pg.exposeFunction('__fs',async(op,a,b)=>{const p=inside(a);
      if(op==='exists')return fs.existsSync(p);
      if(op==='readFile')return b==='base64'?fs.readFileSync(p).toString('base64'):fs.readFileSync(p,'utf8');
      if(op==='writeFile'){fs.writeFileSync(p,b);return true}
      if(op==='mkdir'){fs.mkdirSync(p,{recursive:true});return true}
      if(op==='readdir')return fs.readdirSync(p);
      if(op==='stat'){const s=fs.statSync(p);return {size:s.size,mtimeMs:s.mtimeMs,isDirectory:s.isDirectory()}}
      throw new Error('op '+op)});
    await pg.addInitScript(([home])=>{localStorage.setItem('fin3_tab','home');window.__ntf=[];window.__smp=[];
      const fsx={};for(const op of ['exists','readFile','writeFile','mkdir','readdir','stat'])fsx[op]=(a,b)=>window.__fs(op,a,typeof b==='object'?null:b);
      const D={fs:fsx,os:{platform:async()=>'linux'},childProcess:{exec:async c=>/HOME/.test(c)?{stdout:home,stderr:'',code:0}:{stdout:'',stderr:'no net',code:6}},
        permissions:{state:async()=>({'full-access':'granted',notifications:'granted','menu-bar':'granted'}),request:async()=>({}),manage:async()=>{}},
        notification:{show:async o=>{window.__ntf.push(o.body)}},tray:{set:async()=>{}},app:{dock:{setIcon:async()=>{},setBadge:async()=>{}}},shell:{openPath:async()=>{}},install:{state:async()=>'installed'}};
      const smp=Object.assign(async(input,o)=>{window.__smp.push({input,tools:(o.tools||[]).map(t=>t.name),cache:o.cache});
          if(String(JSON.stringify(input)).includes('LIMITE'))throw {code:'rate_limited',message:'x'};
          const t=o.tools.find(x=>x.name==='movimenti'),r=await t.execute({categoria:'carb',da:'2026-01-01'}),g=await o.tools.find(x=>x.name==='obiettivi').execute({});
          const ans=`Dal 1° gennaio 2026 hai ${r.trovati} movimenti di carburante per ${r.somma} € (fonte: estratti). Fondo auto: mancano ${g.fondo_auto.mancano} €.`;
          o.onText&&o.onText({text:ans.slice(0,20),delta:''});await new Promise(r=>setTimeout(r,200));return {text:ans,truncated:false}},
        {limits:async()=>({images:{maxCount:5}}),json:async()=>({})});
      window.claude={use:async n=>n==='desktop'?D:n==='sample'?smp:null}},[HOME]);
    await pg.goto(URL);await pg.waitForTimeout(2500);
    console.log('[desk] Da fare:',await pg.$$eval('.todo .li b',e=>e.map(x=>x.textContent)),'| notifiche:',await pg.evaluate(()=>window.__ntf));
    await pg.evaluate(()=>{A.toolsG='doc';go('tools')});await pg.waitForTimeout(400);
    console.log('[desk] A5 nuovi:',await pg.evaluate(()=>A.scan.items.map(x=>x.kind+':'+x.n).join(', ')));
    await pg.screenshot({path:OUT+'desk-tools-doc-mock-light.png',fullPage:true});
    await pg.click('[data-act=scanall]');await pg.waitForFunction(()=>!A.scanBusy,null,{timeout:90000});await pg.waitForTimeout(500);
    console.log('[desk] dopo «Importa tutti gli estratti»:',await pg.evaluate(()=>(A.scanMsg&&A.scanMsg.t)+' | restano: '+A.scan.items.map(x=>x.n).join(', ')));
    const reg=JSON.parse(fs.readFileSync(FIN+'/App/importati.json','utf8'));console.log('[desk] importati.json:',Object.entries(reg.files).map(([k,v])=>k.split('/').pop()+'='+v.res+' '+v.size).join(' | '));
    await pg.click('[data-act=scan]');await pg.waitForTimeout(1500);console.log('[desk] nuovo controllo:',await pg.evaluate(()=>A.scan.items.length+' elementi'));
    // E1: salva, poi di nuovo -> (2)
    await pg.click('[data-act=e1save]');await pg.waitForTimeout(800);
    await pg.click('[data-act=e1save]');await pg.waitForTimeout(800);
    console.log('[desk] E1 richiesta:',await pg.$eval('.conf',e=>e.textContent.trim()).catch(()=>'nessuna'));
    await pg.screenshot({path:OUT+'desk-tools-e1ask-light.png'});
    await pg.click('[data-act=e1ok]');await pg.waitForTimeout(800);
    console.log('[desk] file report:',fs.readdirSync(FIN+'/Report e Analisi').filter(f=>/Report mensile/.test(f)));
    const f1=fs.readFileSync(FIN+'/Report e Analisi/'+fs.readdirSync(FIN+'/Report e Analisi').find(f=>/Report mensile.*\.md$/.test(f)&&!/\(2\)/.test(f)),'utf8');console.log('[desk] intestazione:',f1.split('\n').slice(0,3).join(' / '));
    // E3
    await pg.fill('#ask-q','Quanto ho speso di carburante nel 2026?');await pg.press('#ask-q','Enter');await pg.waitForTimeout(800);
    console.log('[desk] E3 risposta:',await pg.$$eval('.bub',e=>e.map(x=>x.className.split(' ')[1]+': '+x.textContent.trim())),'| sample:',JSON.stringify(await pg.evaluate(()=>window.__smp.map(x=>({n:x.input.length,tools:x.tools,cache:x.cache,inizio:x.input[0].content.slice(0,40)})))));
    await pg.fill('#ask-q','LIMITE prova');await pg.click('#ask-btn');await pg.waitForTimeout(500);
    console.log('[desk] E3 rate_limited:',await pg.$$eval('.bub.err',e=>e.map(x=>x.textContent.trim())));
    await pg.screenshot({path:OUT+'desk-tools-ask-mock-light.png',fullPage:true});
    // A5 busta guidata: Leggi -> revisione in Entrate e spese -> conferma -> registro
    await pg.evaluate(()=>{A.toolsG='doc';go('tools')});await pg.waitForTimeout(300);
    await pg.click('[data-act=scanimp][data-i="0"]');await pg.waitForSelector('#bf-netto',{timeout:60000});
    await pg.fill('#bf-y','2025');await pg.fill('#bf-netto','436');await pg.click('[data-act=bustaok]');await pg.waitForTimeout(500);
    const reg2=JSON.parse(fs.readFileSync(FIN+'/App/importati.json','utf8'));console.log('[desk] busta guidata: tab',await pg.evaluate(()=>A.tab),'| registro:',Object.values(reg2.files).filter(v=>v.kind==='busta').map(v=>v.n+'='+v.res),'| restano',await pg.evaluate(()=>A.scan.items.length));
    await pg.click('[data-rc=ok]').catch(()=>{});
    // E2: notifiche (una per tipo al mese) dopo import
    await pg.evaluate(()=>checkNotify());await pg.waitForTimeout(300);await pg.evaluate(()=>checkNotify());
    console.log('[desk] notifiche:',await pg.evaluate(()=>window.__ntf),'| inviate:',await pg.evaluate(()=>JSON.stringify(S.ntfSent)));
    console.log('[desk] Totale:',await pg.evaluate(()=>eur2(totals().tot)),'| console:',logs.length?logs:'pulita');
    await ctx.close();
  }
  if(only==='all'||only==='shots'){
    const views=[['home','',null],['tools','mese',seed],['tools','patr',seed],['tools','doc',seed],['cash','',seed],['tools','mese','']];
    for(const [n,vp] of [['mob',{width:390,height:844}],['desk',{width:1280,height:800}]])for(const th of ['light','dark'])for(const [tab,g,sd] of views){
      const o=await mk(vp,th,sd,{fin3_tab:tab,fin3_tg:g||'mese'});
      await o.pg.waitForTimeout(300);
      await o.pg.screenshot({path:OUT+`${n}-${tab}${g?'-'+g:''}${sd?'':'-vuota'}-${th}.png`,fullPage:true});
      if(o.logs.length)console.log('LOG',n,tab,g,th,o.logs);await o.ctx.close();
    }
  }
  await br.close();
})().catch(e=>{console.error(e);process.exit(1)});
