// v11: screenshot chiaro/scuro 390×844 e 1280×800 di ogni vista + fogli Aggiungi/Menu + Impostazioni + Report
const {chromium}=require('/opt/npm-tools/node_modules/playwright');const fs=require('fs');
const URL='file:///home/claude/finanze/index.html',OUT='/home/claude/finanze/shots/v11/';
const IMP=fs.existsSync('/tmp/imp10.json')?fs.readFileSync('/tmp/imp10.json','utf8'):null;
const ONLY=process.argv[2]||'';
(async()=>{const br=await chromium.launch({executablePath:'/usr/bin/google-chrome'});const errs=[];
 const V=[['home','home'],['cash','cash'],['cash2','cash-riconciliazione'],['cash3','cash-documenti'],['mercati','mercati'],['pac','pac'],['pac2','pac-trigger'],['obiettivi','obiettivi'],['obiettivi2','obiettivi-auto'],['fonti','fonti'],['fonti2','fonti-voci'],['fonti3','fonti-crediti'],['voce','fonti-tr'],['documenti','documenti'],['documenti2','documenti-archivio'],['documenti3','documenti-report'],['avvisi','avvisi'],['chat','chat'],['aggiungi','aggiungi'],['menu','menu'],['impostazioni','impostazioni-aspetto'],['report','report-mensile-2026-10']];
 for(const theme of ['light','dark'])for(const [vn,vp] of [['mob',{width:390,height:844}],['desk',{width:1280,height:800}]]){
  const ctx=await br.newContext({viewport:vp,deviceScaleFactor:1});const pg=await ctx.newPage();
  pg.on('pageerror',e=>errs.push(vn+theme+': '+e.message));pg.on('console',m=>{if(['error','warning'].includes(m.type()))errs.push(vn+theme+' '+m.text())});
  await pg.route('https://fonts.googleapis.com/**',r=>r.fulfill({body:'',contentType:'text/css'}));
  await pg.addInitScript(([t,imp])=>{if(!sessionStorage.getItem('i')){sessionStorage.setItem('i','1');localStorage.clear();localStorage.setItem('fin3_theme',t);if(imp)localStorage.setItem('fin3_imp',imp)}},[theme,IMP]);
  await pg.goto(URL);await pg.waitForTimeout(600);
  for(const [n,r] of V){if(ONLY&&!n.startsWith(ONLY))continue;
    await pg.evaluate(h=>{location.hash=h},r);await pg.waitForTimeout(350);
    await pg.screenshot({path:OUT+`${vn}-${n}-${theme}.png`});
    await pg.evaluate(()=>{location.hash='home'});await pg.waitForTimeout(150);}
  await ctx.close()}
 console.log('errori:',errs.length?errs:'nessuno');await br.close()})();
