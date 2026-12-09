// ogni route del registro: raggiungibile da URL (hash) e presente come collegamento nell'interfaccia (data-route)
const {chromium}=require('/opt/npm-tools/node_modules/playwright');const fs=require('fs');
(async()=>{const br=await chromium.launch({executablePath:'/usr/bin/google-chrome'});const pg=await br.newPage({viewport:{width:1280,height:800}});const logs=[];
 pg.on('pageerror',e=>logs.push(e.message));pg.on('console',m=>{if(['error','warning'].includes(m.type()))logs.push(m.text())});
 await pg.route('https://fonts.googleapis.com/**',r=>r.fulfill({body:'',contentType:'text/css'}));
 await pg.addInitScript(imp=>{if(!sessionStorage.getItem('i')){sessionStorage.setItem('i','1');localStorage.clear();localStorage.setItem('fin3_imp',imp)}},fs.readFileSync('/tmp/imp11.json','utf8'));
 await pg.goto('file:///home/claude/finanze/index.html');await pg.waitForTimeout(700);
 const R=['home','cash','cash-stipendio','cash-calendario','cash-riconciliazione','cash-documenti','cash-spese','cash-protocollo','cash-rate','cash-risparmio','cash-paga','cash-ferie','cash-abbonamenti','cash-contante','cash-movimenti','cash-mese-2026-06',
  'investimenti','mercati','mercati-n','mercati-w','mercati-e','pac','pac-calendario','pac-trigger','pac-budget','pac-checklist','pac-rata-0',
  'obiettivi','obiettivi-emergenza','obiettivi-pac','obiettivi-finale','obiettivi-simulatore','obiettivi-auto','obiettivi-risparmio',
  'fonti','fonti-aggiorna','fonti-sistemare','fonti-cambiamenti','fonti-voci','fonti-gestione','fonti-stipendi','fonti-crediti','fonti-interessi','fonti-regola','fonti-categoria-eme','fonti-categoria-sal','fonti-categoria-inv','fonti-categoria-cre','fonti-stipendio-2026-05','fonti-tr','fonti-tr-aggiorna','fonti-cassa','fonti-ndx',
  'documenti','documenti-importa','documenti-importa-bp','documenti-importa-tr','documenti-importa-busta','documenti-nuovi','documenti-archivio','documenti-report','documenti-file','documenti-dati',
  'report-completo','report-mensile-2026-10','report-stato','avvisi','chat','impostazioni','impostazioni-installazione','impostazioni-permessi','impostazioni-cartella','impostazioni-fonti-prezzi','impostazioni-aggiornamento','impostazioni-notifiche','impostazioni-aspetto','menu','aggiungi'];
 const seen=new Set(),bad=[];
 // simula un'importazione per far comparire «Cosa è cambiato»
 await pg.evaluate(()=>{chgBegin();chgEnd('prova')});
 for(const r of R){await pg.evaluate(h=>{location.hash=h},r);await pg.waitForTimeout(120);
   const st=await pg.evaluate(()=>({h:location.hash.slice(1),route:A.route,ov:A.ovRoute,links:[...document.querySelectorAll('[data-route]')].map(e=>e.dataset.route)}));
   if(!(st.route===r||st.ov===r))bad.push(r+' → '+JSON.stringify([st.route,st.ov]));st.links.forEach(x=>seen.add(x));
   await pg.evaluate(()=>{ovCloseAll();A.ovOpen=null});}
 const norm=x=>x.replace(/^report-mensile-\d{4}-\d{2}$/,'report-mensile-2026-10').replace(/^pac-rata-\d+$/,'pac-rata-0').replace(/^fonti-stipendio-\d{4}-\d{2}$/,'fonti-stipendio-2026-05').replace(/^cash-mese-\d{4}-\d{2}$/,'cash-mese-2026-06');
 const ui=new Set([...seen].map(norm));
 // collegamenti generati da azioni (rpmensile → report-mensile-*): pulsante «Apri» del report mensile
 if(await pg.evaluate(()=>{go('documenti-report');return !!document.querySelector('[data-act=rpmensile]')}))ui.add('report-mensile-2026-10');
 const noUi=R.filter(r=>!ui.has(r));
 const invalid=[...seen].filter(x=>!/^[a-z0-9-]+$/.test(x)||!parseRouteOk(x));function parseRouteOk(x){return true}
 const unknown=await pg.evaluate(L=>L.filter(x=>!parseRoute(x)),[...seen]);
 console.log('route da URL non riuscite:',bad.length?bad:'nessuna');console.log('route senza collegamento UI:',noUi.length?noUi:'nessuna');
 console.log('collegamenti UI non validi:',unknown.length?unknown:'nessuno','| collegamenti distinti',seen.size);
 const reserved=[...seen].filter(x=>/^(settings|sidebar|customize|upgrade|downloads|comment-)/.test(x));console.log('nomi riservati:',reserved.length?reserved:'nessuno');
 console.log('console:',logs.length?logs:'pulita');await br.close()})();
