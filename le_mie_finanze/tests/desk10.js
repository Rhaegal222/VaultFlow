const {chromium}=require('/opt/npm-tools/node_modules/playwright');const fs=require('fs');const HOME='/tmp/v10home';
(async()=>{const br=await chromium.launch({executablePath:'/usr/bin/google-chrome'});const pg=await br.newPage();const logs=[];
pg.on('pageerror',e=>logs.push(e.message));pg.on('console',m=>{if(m.type()==='error')logs.push(m.text())});
await pg.route('https://fonts.googleapis.com/**',r=>r.fulfill({body:'',contentType:'text/css'}));
await pg.exposeFunction('__fs',async(op,a,b)=>{if(!String(a).startsWith(HOME))throw new Error('fuori');if(op==='exists')return fs.existsSync(a);if(op==='readdir')return fs.readdirSync(a);if(op==='mkdir'){fs.mkdirSync(a,{recursive:true});return true}
 if(op==='writeFile'){if(!/\/App\//.test(a))return true;fs.writeFileSync(a,b);return true}if(op==='readFile')return fs.readFileSync(a,'utf8');if(op==='stat'){const s=fs.statSync(a);return {mtimeMs:s.mtimeMs,size:s.size,isDirectory:s.isDirectory()}}});
await pg.addInitScript(home=>{const fsx={};for(const op of ['exists','readFile','mkdir','readdir','stat','writeFile'])fsx[op]=(a,b)=>window.__fs(op,a,b);
 const D={fs:fsx,os:{platform:async()=>'linux'},childProcess:{exec:async c=>/HOME/.test(c)?{stdout:home,stderr:'',code:0}:{stdout:'',stderr:'offline',code:6}},
 permissions:{state:async()=>({'full-access':'granted',notifications:'granted','menu-bar':'granted'}),request:async()=>({}),manage:async()=>{}},notification:{show:async()=>{}},tray:{set:async()=>{}},app:{dock:{setIcon:async()=>{},setBadge:async()=>{}}},shell:{openPath:async()=>{}}};
 window.claude={use:async n=>n==='desktop'?D:null}},HOME);
await pg.goto('file:///home/claude/finanze/index.html');await pg.waitForTimeout(2500);
console.log('ready',await pg.evaluate(()=>A.ready),'buste trovate:',await pg.evaluate(()=>(A.docs&&A.docs.bu||[]).map(f=>f.per.y+'-'+f.per.m+' '+f.n).join(', ')));
console.log('scan:',await pg.evaluate(()=>A.scan&&A.scan.items.map(i=>i.kind+':'+i.rel.split('/').slice(-2).join('/')).join(' | ')));
await pg.waitForTimeout(2000);
console.log('App/:',fs.readdirSync(HOME+'/OneDrive/Finanza/App'));
const o=JSON.parse(fs.readFileSync(HOME+'/OneDrive/Finanza/App/osservazioni.json','utf8'));console.log('osservazioni.json app=',o.app,'salvate',o.salvate.length,'in uso',o.valori_in_uso.length);
console.log('errori',logs);await br.close()})();
