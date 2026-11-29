const pdfjs=require('pdfjs-dist/legacy/build/pdf.js');
const fs=require('fs');
(async()=>{const d=await pdfjs.getDocument({data:new Uint8Array(fs.readFileSync(process.argv[2])),disableWorker:true}).promise;
for(let p=1;p<=Math.min(d.numPages,+process.argv[3]||2);p++){const pg=await d.getPage(p);const tc=await pg.getTextContent();
for(const it of tc.items){if(!it.str.trim())continue;console.log(p,Math.round(it.transform[4]),Math.round(it.transform[5]),Math.round(it.width),JSON.stringify(it.str));}}})();
