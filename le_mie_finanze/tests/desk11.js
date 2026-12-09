// v11: desktop simulato su una copia della cartella Finanza: scansione unica, registro, notifiche dalla lista unica, stato «stato»
const {chromium}=require('/opt/npm-tools/node_modules/playwright');const fs=require('fs');const HOME='/tmp/v10home';
(async()=>{const br=await chromium.launch({executablePath:'/usr/bin/google-chrome'});const pg=await br.newPage();const logs=[];
pg.on('pageerror',e=>logs.push(e.message));pg.on('console',m=>{if(m.type()==='error')logs.push(m.text())});
await pg.route('https://fonts.googleapis.com/**',r=>r.fulfill({body:'',contentType:'text/css'}));
await pg.route('https://cdnjs.cloudflare.com/**',r=>{const f=r.request().url().split('/').pop();r.fulfill({path:'/home/claude/pdftest/node_modules/pdfjs-dist/build/'+f,contentType:'application/javascript',headers:{'access-control-allow-origin':'*'}})});
await pg.exposeFunction('__fs',async(op,a,b,c)=>{if(!String(a).startsWith(HOME))throw new Error('fuori');if(op==='exists')return fs.existsSync(a);if(op==='readdir')return fs.readdirSync(a);if(op==='mkdir'){fs.mkdirSync(a,{recursive:true});return true}
 if(op==='writeFile'){if(/\/App\//.test(a)||/Stato app finanze\.md$/.test(a)){fs.writeFileSync(a,b);return true}return true}if(op==='readFile'){return c==='base64'?fs.readFileSync(a).toString('base64'):fs.readFileSync(a,'utf8')}if(op==='stat'){const s=fs.statSync(a);return {mtimeMs:s.mtimeMs,size:s.size,isDirectory:s.isDirectory()}}});
await pg.exposeFunction('__ntf',async b=>{fs.appendFileSync('/tmp/ntf11.log',JSON.stringify(b)+'\n');return true});
await pg.addInitScript(home=>{localStorage.clear();const fsx={};for(const op of ['exists','mkdir','readdir','stat','writeFile'])fsx[op]=(a,b)=>window.__fs(op,a,b);fsx.readFile=(a,enc)=>window.__fs('readFile',a,null,enc);
 const D={fs:fsx,os:{platform:async()=>'linux'},childProcess:{exec:async c=>/HOME/.test(c)?{stdout:home,stderr:'',code:0}:{stdout:'',stderr:'offline',code:6}},
 permissions:{state:async()=>({'full-access':'granted',notifications:'granted','menu-bar':'granted'}),request:async()=>({}),manage:async()=>{}},notification:{show:async o=>window.__ntf(o.body)},tray:{set:async()=>{}},app:{dock:{setIcon:async()=>{},setBadge:async()=>{}}},shell:{openPath:async()=>{}}};
 window.claude={use:async n=>n==='desktop'?D:null}},HOME);
try{fs.unlinkSync('/tmp/ntf11.log')}catch(e){}
for(const f of ['importati.json','stato_finanze.json','movimenti.json','buste_paga.json','osservazioni.json'])try{fs.unlinkSync(HOME+'/OneDrive/Finanza/App/'+f)}catch(e){}
await pg.goto('file:///home/claude/finanze/index.html#documenti-nuovi');await pg.waitForTimeout(3500);
console.log('ready',await pg.evaluate(()=>A.ready),'| vista',await pg.evaluate(()=>A.tab+' '+location.hash));
console.log('scan: tutti',await pg.evaluate(()=>A.scan.all.length),'| nuovi',await pg.evaluate(()=>A.scan.items.map(i=>i.kind+(i.per?'('+i.per.y+'-'+i.per.m+')':'')).join(' ')));
console.log('buste per anno dalla cartella:',await pg.evaluate(()=>[...new Set(A.scan.all.filter(f=>f.kind==='busta').map(f=>f.per&&f.per.y))].join(',')),'| CU fra gli altri:',await pg.evaluate(()=>A.scan.all.filter(f=>/CU/.test(f.n)).map(f=>f.kind).join(',')));
console.log('avviso docs:',await pg.evaluate(()=>Alert.list().filter(a=>a.k==='docs').map(a=>a.t+' → #'+a.route).join('')));
await pg.click('[data-act=scanall]');await pg.waitForTimeout(12000);
console.log('dopo «Importa tutti gli estratti»:',await pg.evaluate(()=>A.scanMsg&&A.scanMsg.t),'| registro',await pg.evaluate(()=>Object.entries(REG.files).filter(([k,r])=>r.kind!=='busta').map(([k,r])=>k.split('/').slice(-1)[0]+':'+r.res).join(' | ')));
await pg.evaluate(()=>scanDocs(true));await pg.waitForTimeout(1500);
console.log('nuova scansione: estratti ancora nuovi =',await pg.evaluate(()=>A.scan.items.filter(i=>i.kind!=='busta'&&i.kind!=='altro').length));
await pg.evaluate(()=>{Alert.dirty();return Alert.deliver()});await pg.waitForTimeout(500);await pg.evaluate(()=>{Alert.dirty();return Alert.deliver()});await pg.waitForTimeout(500);
const n=fs.existsSync('/tmp/ntf11.log')?fs.readFileSync('/tmp/ntf11.log','utf8').trim().split('\n'):[];
console.log('notifiche (2 consegne):',n.length,n.map(x=>JSON.parse(x).split(':')[0]),'| alertSent',await pg.evaluate(()=>JSON.stringify(S.alertSent)));
await pg.evaluate(()=>saveFolder());await pg.waitForTimeout(1500);
const sm=HOME+'/OneDrive/Finanza/Report e Analisi/Stato app finanze.md';console.log('Stato app finanze.md:',fs.existsSync(sm)?fs.readFileSync(sm,'utf8').split('\n')[0]:'assente','| App/',fs.readdirSync(HOME+'/OneDrive/Finanza/App'));
console.log('errori',logs);await br.close()})();
