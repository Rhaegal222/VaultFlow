// Test del parser BancoPosta: estrae il blocco BP-CORE dal file indicato e lo esegue sui PDF reali
const fs=require('fs'),path=require('path'),vm=require('vm');
const src=fs.readFileSync(process.argv[2],'utf8');
const m=src.match(/\/\*<BP-CORE>\*\/([\s\S]*?)\/\*<\/BP-CORE>\*\//);if(!m)throw new Error('blocco BP-CORE non trovato');
const ctx={};vm.createContext(ctx);vm.runInContext(m[1]+';this.BP=BP;',ctx);const BP=ctx.BP;
const pdfjs=require('pdfjs-dist/legacy/build/pdf.js');
const dir=process.argv[3];
(async()=>{
  const all=new Map();let fail=0;
  for(const f of fs.readdirSync(dir).filter(x=>x.endsWith('.pdf')).sort()){
    const doc=await pdfjs.getDocument({data:new Uint8Array(fs.readFileSync(path.join(dir,f))),disableWorker:true,isEvalSupported:false,verbosity:0}).promise;
    const r=BP.parse(await BP.pages(doc));
    const e=c=>(c/100).toFixed(2);
    if(!r.ok){fail++;console.log('KO',f,r.err);continue}
    console.log(`OK ${f}: ${r.dal}..${r.al} movimenti ${r.movs.length} | uscite ${e(r.sumU)} = ${e(r.totU)} | entrate ${e(r.sumE)} = ${e(r.totE)} | saldo ${e(r.saldoIni)} + E - U = ${e(r.saldoIni+r.sumE-r.sumU)} = ${e(r.saldoFin)}`);
    let dup=0;r.movs.forEach(x=>{if(all.has(x.id))dup++;all.set(x.id,x)});if(dup)console.log('   duplicati tra estratti:',dup);
    // re-import idempotente
    const r2=BP.parse(await BP.pages(doc));if(r2.movs.some(x=>!all.has(x.id)))console.log('   ERRORE: id non stabili');
  }
  const movs=[...all.values()];
  // controlli privacy
  const leaks=movs.filter(x=>/IT\d{2}\s?[A-Z]\s?\d{5}|\*{3,}\d|\b\d{8,}\b|NICOTERA\s+89844|RISORGIMENTO/.test(x.d));
  console.log('movimenti unici',movs.length,'| descrizioni con dati sensibili residui:',leaks.length);leaks.slice(0,5).forEach(x=>console.log('  !',x.d));
  const by={};movs.forEach(x=>{by[x.c]=(by[x.c]||0)+x.a});
  console.log('per categoria:',Object.entries(by).map(([k,v])=>k+' '+v.toFixed(2)).join(', '));
  const pl=BP.plans(movs,x=>x.c,'2026-06-30');
  console.log('rateizzazioni rilevate',pl.length,'in corso',pl.filter(p=>p.st==='in corso').length,'concluse',pl.filter(p=>p.st==='conclusa').length);
  console.log('esempi:',movs.slice(0,6).map(x=>x.dc+' '+x.a+' ['+x.c+'] '+x.d).join('\n  '));
  console.log('altro (prime 15):\n  '+movs.filter(x=>x.c==='altro').slice(0,15).map(x=>x.a+' '+x.d).join('\n  '));
  process.exit(fail?1:0);
})();
