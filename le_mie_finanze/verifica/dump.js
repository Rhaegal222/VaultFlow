// Estrae BP-CORE (parser BP+TR) da index.html in sola lettura e scrive i movimenti in out/*.json
const fs=require('fs'),path=require('path'),vm=require('vm');
const APP='/home/claude/finanze/index.html',ROOT='/mnt/user-data/uploads/Finanza/Conti e Investimenti';
const code=fs.readFileSync(APP,'utf8').match(/\/\*<BP-CORE>\*\/([\s\S]*?)\/\*<\/BP-CORE>\*\//)[1];
const ctx={};vm.createContext(ctx);vm.runInContext(code+';this.BP=BP;this.TR=TR;',ctx);const {BP,TR}=ctx;
const pdfjs=require('/home/claude/pdftest/node_modules/pdfjs-dist/legacy/build/pdf.js');
const load=async f=>BP.pages(await pdfjs.getDocument({data:new Uint8Array(fs.readFileSync(f)),disableWorker:true,isEvalSupported:false,verbosity:0}).promise);
(async()=>{
  const bpDir=ROOT+'/Estratto Conto BancoPosta',st=[];
  for(const f of fs.readdirSync(bpDir).filter(x=>x.endsWith('.pdf'))){const r=BP.parse(await load(bpDir+'/'+f));st.push({file:f,ok:r.ok,err:r.err,dal:r.dal,al:r.al,saldoIni:r.saldoIni/100,saldoFin:r.saldoFin/100,totU:r.totU/100,totE:r.totE/100,sumU:r.sumU/100,sumE:r.sumE/100,movs:r.movs})}
  st.sort((a,b)=>a.dal<b.dal?-1:1);fs.writeFileSync(__dirname+'/out/bp.json',JSON.stringify(st,null,1));
  const t=TR.parse(await load(ROOT+'/Estratto Conto Trade Republic/Estratto conto movimenti.pdf'));
  const o={};for(const k of Object.keys(t))o[k]=t[k];
  fs.writeFileSync(__dirname+'/out/tr.json',JSON.stringify(o,null,1));
  console.log('BP',st.map(s=>s.file+' '+s.movs.length).join('; '),'| TR',t.movs.length,Object.keys(t).join(','));
  console.log(JSON.stringify(t.movs.slice(0,3)));
})();
