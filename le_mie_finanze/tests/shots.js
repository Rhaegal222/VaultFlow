const {chromium}=require('/opt/npm-tools/node_modules/playwright');
const fs=require('fs'),path=require('path');
const URL='file:///home/claude/finanze/index.html',OUT='/home/claude/finanze/shots/v6/';
const NM='/home/claude/pdftest/node_modules/pdfjs-dist/build/';
const BPDIR='/mnt/user-data/uploads/Finanza/Conti e Investimenti/Estratto Conto BancoPosta/';
const mode=process.argv[2]||'all';
(async()=>{
  const br=await chromium.launch({executablePath:'/usr/bin/google-chrome',args:['--allow-file-access-from-files']});
  const mk=async(vp,theme,seed)=>{const ctx=await br.newContext({viewport:vp,deviceScaleFactor:1});
    const pg=await ctx.newPage();const logs=[];const reqs=[];
    pg.on('console',m=>{if(['error','warning'].includes(m.type()))logs.push(m.type()+': '+m.text())});pg.on('pageerror',e=>logs.push('pageerror: '+e.message));
    pg.on('request',r=>{if(!r.url().startsWith('file:')&&!r.url().startsWith('data:'))reqs.push(r.url())});
    await pg.route('https://cdnjs.cloudflare.com/**',r=>{const f=r.request().url().split('/').pop();r.fulfill({path:NM+f,contentType:'application/javascript',headers:{'access-control-allow-origin':'*'}})});
    await pg.route('https://fonts.googleapis.com/**',r=>r.fulfill({body:'',contentType:'text/css'}));
    await pg.addInitScript(([t,seed])=>{if(!sessionStorage.getItem('init')){sessionStorage.setItem('init','1');localStorage.clear();localStorage.setItem('fin3_theme',t);if(seed)localStorage.setItem('fin3_imp',seed)}},[theme,seed||'']);
    await pg.goto(URL);await pg.waitForTimeout(700);return {ctx,pg,logs,reqs}};
  // 1) console pulita, totale invariato, import reale dei 4 PDF in Chrome (stesso codice dell'app)
  const {ctx,pg,logs,reqs}=await mk({width:1280,height:800},'light');
  const tot=await pg.$eval('.bal-v',e=>e.getAttribute('aria-label'));
  console.log('Totale Panoramica:',tot,'| console:',logs.length?logs:'pulita','| richieste esterne al caricamento:',reqs.length);
  await pg.click('#tab-cash');await pg.waitForTimeout(400);
  const files=fs.readdirSync(BPDIR).filter(f=>f.endsWith('.pdf')).map(f=>BPDIR+f);
  await pg.setInputFiles('input[data-act=bpfile]',files);
  await pg.waitForFunction(()=>{try{return JSON.parse(localStorage.getItem('fin3_imp')).stmts.length===4}catch(e){return false}},null,{timeout:60000});
  await pg.waitForTimeout(800);
  const imp=await pg.evaluate(()=>{const o=JSON.parse(localStorage.getItem('fin3_imp'));return {st:o.stmts.map(s=>s.id+' E '+s.totE+' U '+s.totU),n:o.movs.length}});
  console.log('Browser import:',JSON.stringify(imp),'| msg:',await pg.$eval('.msg',e=>e.textContent.trim().slice(0,160)));
  // re-import (dedup)
  await pg.setInputFiles('input[data-act=bpfile]',[files[0]]);await pg.waitForTimeout(2500);
  console.log('Re-import:',await pg.$eval('.msg',e=>e.textContent.trim().slice(0,200)),'| movimenti:',await pg.evaluate(()=>JSON.parse(localStorage.getItem('fin3_imp')).movs.length));
  // file sbagliato -> errore, niente import
  await pg.setInputFiles('input[data-act=bpfile]',['/mnt/user-data/uploads/Finanza/Conti e Investimenti/Estratto Conto Trade Republic/Estratto conto movimenti.pdf']);await pg.waitForTimeout(3000);
  console.log('PDF non BancoPosta:',await pg.$eval('.msg',e=>e.textContent.trim().slice(0,200)));
  console.log('Errori console durante import:',logs.length?logs:'nessuno','| richieste esterne:',[...new Set(reqs)]);
  const seed=await pg.evaluate(()=>localStorage.getItem('fin3_imp'));fs.writeFileSync('/tmp/seed.json',seed);
  await ctx.close();
  // 1b) busta paga con sample simulato (finto claude): render PDF -> immagini -> JSON -> revisione -> conferma
  {const ctx2=await br.newContext({viewport:{width:390,height:844}});const p2=await ctx2.newPage();const l2=[];p2.on('console',m=>{if(['error','warning'].includes(m.type()))l2.push(m.text())});p2.on('pageerror',e=>l2.push(e.message));
   await p2.route('https://cdnjs.cloudflare.com/**',r=>{const f=r.request().url().split('/').pop();r.fulfill({path:NM+f,contentType:'application/javascript'})});
   await p2.route('https://fonts.googleapis.com/**',r=>r.fulfill({body:'',contentType:'text/css'}));
   await p2.addInitScript(()=>{localStorage.setItem('fin3_tab','cash');
     const smp=Object.assign(async()=>({text:'{}'}),{limits:async()=>({maxPromptBytes:262144,images:{maxCount:5,maxInputBytes:2e7,mediaTypes:['image/jpeg','image/png']}}),
       json:async(prompt,o)=>{window.__imgs=(o.images||[]).map(b=>b.size+' '+b.type);return {anno:2026,mese:10,tredicesima:false,lordo:1438.66,tratt:120.66,netto:1318,inps:132.36,irpef:0,addiz:0,giorni:26,ore:168,ferie:null,perm:null,mal:3}}});
     window.claude={use:async n=>n==='sample'?smp:null}});
   await p2.goto(URL);await p2.waitForTimeout(800);
   await p2.setInputFiles('input[data-act=bufile]','/mnt/user-data/uploads/Finanza/Buste Paga e Contratti/Buste Paga Galileo 2026/10_OTTOBRE.pdf');
   await p2.waitForSelector('#bf-netto',{timeout:60000});
   console.log('Busta: immagini inviate',await p2.evaluate(()=>window.__imgs),'| avvisi:',await p2.$$eval('.rev .warn li, .rev .msg',e=>e.map(x=>x.textContent.trim())));
   const el=await p2.$('.rev');await el.screenshot({path:OUT+'mob-busta-revisione-light.png'});
   await p2.click('[data-act=bustaok]');await p2.waitForTimeout(500);
   await p2.screenshot({path:OUT+'mob-busta-ricevuta-light.png'});
   console.log('Busta salvata:',await p2.evaluate(()=>JSON.stringify(JSON.parse(localStorage.getItem('fin3_imp')).buste)),'| console:',l2.length?l2:'pulita');
   await ctx2.close()}
  // 2) screenshot
  const shots=[['mob',{width:390,height:844}],['desk',{width:1280,height:800}]];
  for(const [n,vp] of shots)for(const th of ['light','dark']){
    for(const [tab,seedV,suf] of [['home','',''],['cash','','-vuota'],['cash',seed,''],['goal',seed,'']]){
      const o=await mk(vp,th,seedV);
      if(tab!=='home'){await o.pg.click('#tab-'+tab);await o.pg.waitForTimeout(600)}
      await o.pg.screenshot({path:OUT+`${n}-${tab}${suf}-${th}.png`,fullPage:true});
      if(o.logs.length)console.log('LOG',n,tab,th,o.logs);
      await o.ctx.close();
    }
  }
  await br.close();
})().catch(e=>{console.error(e);process.exit(1)});
