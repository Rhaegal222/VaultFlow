const {chromium}=require('/opt/npm-tools/node_modules/playwright');
const URL=process.argv[2]||'file:///home/claude/finanze/index.html';
(async()=>{const br=await chromium.launch({executablePath:'/usr/bin/google-chrome'});
 const ctx=await br.newContext({viewport:{width:390,height:844}});const pg=await ctx.newPage();const logs=[],reqs=[];
 pg.on('console',m=>{if(['error','warning'].includes(m.type()))logs.push(m.type()+': '+m.text())});pg.on('pageerror',e=>logs.push('pageerror: '+e.message+' '+(e.stack||'').split('\n')[1]));
 pg.on('request',r=>{if(!/^(file|data|blob):/.test(r.url()))reqs.push(r.url())});
 await pg.route('https://fonts.googleapis.com/**',r=>r.fulfill({body:'',contentType:'text/css'}));
 await pg.goto(URL);await pg.waitForTimeout(700);
 console.log('totale',await pg.evaluate(()=>eur2(totals().tot)),'hash',await pg.evaluate(()=>location.hash),'avvisi',await pg.evaluate(()=>Alert.count()));
 const R=['home','cash','cash-paga','cash-mese-2026-06','investimenti','mercati','mercati-n','pac','pac-rata-3','pac-trigger','pac-budget','obiettivi','obiettivi-auto','obiettivi-risparmio','fonti','fonti-tr','fonti-tr-aggiorna','fonti-categoria-eme','fonti-crediti','fonti-stipendio-2026-01','fonti-aggiorna','documenti','documenti-importa-busta','documenti-report','documenti-dati','avvisi','chat','impostazioni','impostazioni-aspetto','report-completo','report-mensile-2026-10','report-stato','menu','aggiungi'];
 for(const r of R){await pg.evaluate(h=>{location.hash=h},r);await pg.waitForTimeout(150);
   const st=await pg.evaluate(()=>({tab:A.tab,ov:A.ovOpen,route:A.route,h:location.hash,foc:document.activeElement&&(document.activeElement.id||document.activeElement.tagName)}));
   console.log(r.padEnd(26),JSON.stringify(st))}
 console.log('console:',logs.length?logs:'pulita','| richieste',reqs);await br.close()})();
