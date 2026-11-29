// Test del parser Trade Republic: estrae BP-CORE (che contiene TR) da index.html e lo esegue sul PDF reale
const fs=require('fs'),vm=require('vm');
const src=fs.readFileSync(process.argv[2],'utf8');
let code=(src.match(/\/\*<BP-CORE>\*\/([\s\S]*?)\/\*<\/BP-CORE>\*\//)||[])[1];if(!code)throw new Error('BP-CORE non trovato');
if(process.argv[4])code+='\n'+fs.readFileSync(process.argv[4],'utf8');
const ctx={};vm.createContext(ctx);vm.runInContext(code+';this.BP=BP;this.TR=TR;',ctx);const {BP,TR}=ctx;
const pdfjs=require('pdfjs-dist/legacy/build/pdf.js');
(async()=>{
  const doc=await pdfjs.getDocument({data:new Uint8Array(fs.readFileSync(process.argv[3])),disableWorker:true,isEvalSupported:false,verbosity:0}).promise;
  const pages=await BP.pages(doc);
  console.log('isTR',TR.isTR(pages),'| BP.parse rifiuta:',!BP.parse(pages).ok);
  const r=TR.parse(pages);const e=c=>(c/100).toFixed(2);
  if(!r.ok){console.log('KO',r.err);process.exit(1)}
  console.log(`OK ${r.dal}..${r.al} movimenti ${r.movs.length} | entrate ${e(r.sumE)} = ${e(r.totE)} | uscite ${e(r.sumU)} = ${e(r.totU)} | saldo ${e(r.saldoIni)} + E - U = ${e(r.saldoIni+r.sumE-r.sumU)} = ${e(r.saldoFin)} | fiduciario ${e(r.fid)} + fondo monetario ${e(r.mmf)} = ${e(r.fid+r.mmf)}`);
  const r2=TR.parse(pages);console.log('id stabili:',r2.movs.every((m,i)=>m.id===r.movs[i].id),'| id unici:',new Set(r.movs.map(m=>m.id)).size===r.movs.length);
  const by={};r.movs.forEach(x=>{const k=x.c;by[k]=by[k]||{n:0,v:0};by[k].n++;by[k].v+=x.a});
  console.log('per categoria:\n  '+Object.entries(by).map(([k,v])=>k.padEnd(8)+String(v.n).padStart(4)+' '+v.v.toFixed(2)).join('\n  '));
  const leaks=r.movs.filter(x=>/IT\d{2}[A-Z]\d{5}|LT\d{10,}|\b\d{8,}\b|RISORGIMENTO|COMERCONI/i.test(x.d));
  console.log('descrizioni con dati sensibili residui:',leaks.length);leaks.slice(0,5).forEach(x=>console.log('  !',x.d));
  const card=r.movs.filter(x=>/carta/i.test(x.ty));console.log('carta TR:',card.length,'transazioni, spesa',(-card.filter(x=>x.a<0).reduce((a,x)=>a+x.a,0)).toFixed(2),'rimborsi',card.filter(x=>x.a>0).reduce((a,x)=>a+x.a,0).toFixed(2));
  const int=r.movs.filter(x=>x.c==='inter');console.log('interessi:',int.length,int.reduce((a,x)=>a+x.a,0).toFixed(2),int.map(x=>x.dc.slice(0,7)+' '+x.a).join(', '));
  console.log('altro:',r.movs.filter(x=>x.c==='altro'||x.c==='altroIn').map(x=>x.a+' '+x.d).join(' | '));
  console.log('esempi:\n  '+r.movs.filter((x,i)=>i%25===0).map(x=>x.dc+' '+x.a+' ['+x.c+'] {'+x.ty+'} '+x.d+' s='+x.s).join('\n  '));
  if(process.argv[5]){const bpDir=process.argv[5];const all=new Map();for(const f of fs.readdirSync(bpDir).filter(x=>x.endsWith('.pdf'))){const d=await pdfjs.getDocument({data:new Uint8Array(fs.readFileSync(bpDir+'/'+f)),disableWorker:true,isEvalSupported:false,verbosity:0}).promise;const b=BP.parse(await BP.pages(d));b.movs.forEach(m=>all.set(m.id,m));console.log('BP',f,'TR.parse rifiuta:',!TR.parse(await BP.pages(d)).ok)}
    const coll=r.movs.filter(m=>all.has(m.id));console.log('collisioni id TR/BP:',coll.length);}
  process.exit(0);
})();
