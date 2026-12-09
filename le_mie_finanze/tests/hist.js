const pdfjs=require('pdfjs-dist/legacy/build/pdf.js');const fs=require('fs');
(async()=>{for(const f of process.argv.slice(2)){const d=await pdfjs.getDocument({data:new Uint8Array(fs.readFileSync(f)),disableWorker:true,verbosity:0}).promise;
const h={};for(let p=1;p<=d.numPages;p++){const tc=await (await d.getPage(p)).getTextContent();for(const it of tc.items){if(/^\d{1,3}(\.\d{3})*,\d{2}$/.test(it.str.trim())){const k=p+':'+Math.round(it.transform[4]+it.width);h[k]=(h[k]||0)+1;}}}console.log(f.split('/').pop(),JSON.stringify(h));}})();
