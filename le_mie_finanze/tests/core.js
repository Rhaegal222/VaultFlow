/*<BP-CORE>*/
/* Logica pura (senza DOM): parser BancoPosta, pulizia dati sensibili, categorie, rateizzazioni.
   Lo stesso blocco è estratto ed eseguito dal test Node sui PDF reali. */
const BP=(()=>{
  const reDate=/^\d{2}\/\d{2}\/\d{2}$/, reAmt=/^\d{1,3}(?:\.\d{3})*,\d{2}$/;
  const cents=s=>Math.round(parseFloat(String(s).replace(/\./g,'').replace(',','.'))*100);
  const d2iso=s=>{const p=s.split('/');return '20'+p[2]+'-'+p[1]+'-'+p[0]};
  /* raggruppa gli elementi di testo di una pagina in righe (stessa y ±2) */
  function lines(items){
    const it=items.filter(i=>i&&typeof i.s==='string'&&i.s.trim()).map(i=>({s:i.s.trim(),x:+i.x,y:+i.y,w:+i.w||0}))
      .sort((a,b)=>b.y-a.y||a.x-b.x);
    const L=[];for(const i of it){const l=L[L.length-1];if(l&&Math.abs(l.y-i.y)<=2)l.it.push(i);else L.push({y:i.y,it:[i]})}
    L.forEach(l=>l.it.sort((a,b)=>a.x-b.x));return L;
  }
  /* maschera IBAN, codici fiscali, numeri carta, telefoni, identificativi di operazione */
  function clean(s){
    return String(s||'').replace(/\s+/g,' ')
      .replace(/\bIT\s?\d{2}\s?[A-Z](?:\s?[0-9A-Z]){10,26}\b/g,'[IBAN]')
      .replace(/\b[A-Z]{6}\d{2}[A-EHLMPR-T]\d{2}[A-Z]\d{3}[A-Z]\b/g,'[CF]')
      .replace(/carta\s*\*+\s*\d+/gi,'').replace(/\*{2,}\s*\d{3,}/g,'')
      .replace(/\bOp\.\s*\d+/gi,'')
      .replace(/\bTRN\b/g,'')
      .replace(/\bN\.\s*\d{6,}/g,'')
      .replace(/\b[A-Z]{6}[A-Z0-9]{2}(?:XXX)\b/g,'')
      .replace(/\b(?=[A-Za-z0-9]*\d)[A-Za-z0-9]{14,}\b/g,'')
      .replace(/\b\d{7,}\b/g,'')
      .replace(/\b\d{2}\/\d{2}\/\d{4}(?:\s+\d{2}\.\d{2})?/g,'')
      .replace(/\*\d{3,}/g,'*')
      .replace(/\s+/g,' ').trim().slice(0,160);
  }
  /* pages: [[{s,x,y,w}]] (y cresce verso l'alto, come nei PDF) */
  function parse(pages){
    const R={ok:false,err:'',movs:[],saldoIni:null,saldoFin:null,totU:null,totE:null,dal:'',al:'',xU:null,xE:null};
    let started=false,done=false,cur=null,prevY=null,descX=null,iniX=null,finX=null;const raw=[];
    for(let p=0;p<pages.length&&!done;p++){
      const L=lines(pages[p]);cur=null;prevY=null;
      for(const l of L){
        const t=l.it.map(i=>i.s).join(' '),f=l.it[0];
        const amts=l.it.filter(i=>reAmt.test(i.s));
        if(/SALDO INIZIALE/.test(t)&&!started&&amts.length&&reDate.test(f.s)){started=true;R.saldoIni=cents(amts[0].s);iniX=amts[0].x+amts[0].w;R.dal=d2iso(f.s);continue}
        if(!started)continue;
        if(/TOTALE USCITE/.test(t)&&amts.length){R.totU=cents(amts[0].s);R.xU=amts[0].x+amts[0].w;cur=null;continue}
        if(/TOTALE ENTRATE/.test(t)&&amts.length){R.totE=cents(amts[0].s);R.xE=amts[0].x+amts[0].w;cur=null;continue}
        if(/SALDO FINALE/.test(t)&&amts.length){R.saldoFin=cents(amts[0].s);finX=amts[0].x+amts[0].w;if(reDate.test(f.s))R.al=d2iso(f.s);done=true;break}
        const it=l.it;
        if(it.length>=3&&reDate.test(it[0].s)&&it[0].x<80&&reDate.test(it[1].s)&&it[1].x<160&&reAmt.test(it[2].s)){
          const a=it[2],rest=it.slice(3);
          if(rest.length)descX=descX==null?rest[0].x:Math.min(descX,rest[0].x);
          cur={dc:d2iso(it[0].s),dv:d2iso(it[1].s),c:cents(a.s),xr:a.x+a.w,raw:rest.map(i=>i.s).join(' ')};raw.push(cur);prevY=l.y;continue;
        }
        if(cur&&prevY!=null&&prevY-l.y<=12&&descX!=null&&f.x>=descX-6&&!it.some(i=>reDate.test(i.s)&&i.x<160)){cur.raw+=' '+t;prevY=l.y;continue}
        cur=null;prevY=null;
      }
    }
    if(!started){R.err='Formato non riconosciuto: manca il SALDO INIZIALE (non sembra un estratto BancoPosta).';return R}
    if(R.totU==null||R.totE==null||R.saldoFin==null){R.err='Mancano i totali stampati (TOTALE USCITE/ENTRATE o SALDO FINALE).';return R}
    const xU=R.xU,xE=R.xE;
    const neg=x=>x!=null&&Math.abs(x-xU)<Math.abs(x-xE);
    if(neg(iniX))R.saldoIni=-R.saldoIni;if(neg(finX))R.saldoFin=-R.saldoFin;
    let sU=0,sE=0;const occ={};
    for(const m of raw){
      const out=neg(m.xr),amt=out?-m.c:m.c;if(out)sU+=m.c;else sE+=m.c;
      const d=clean(m.raw),base=[m.dc,m.dv,amt,d.toUpperCase().replace(/[^A-Z0-9]/g,'').slice(0,40)].join('|');
      occ[base]=(occ[base]||0)+1;
      R.movs.push({id:hash(base+'#'+occ[base]),dc:m.dc,dv:m.dv,a:amt/100,d,c:categorize(m.raw,amt>0)});
    }
    R.sumU=sU;R.sumE=sE;
    const chk=[sU===R.totU,sE===R.totE,R.saldoIni+sE-sU===R.saldoFin];
    if(!chk[0]||!chk[1]||!chk[2]){
      R.err=`Quadratura non riuscita: uscite ${fmt(sU)} contro ${fmt(R.totU)} stampate, entrate ${fmt(sE)} contro ${fmt(R.totE)}, saldo calcolato ${fmt(R.saldoIni+sE-sU)} contro ${fmt(R.saldoFin)}.`;
      R.movs=[];return R;
    }
    R.ok=true;R.id=R.dal+'_'+R.al;
    return R;
  }
  const fmt=c=>(c/100).toFixed(2).replace('.',',');
  function hash(s){let h1=0x811c9dc5,h2=0x01000193;for(let i=0;i<s.length;i++){const c=s.charCodeAt(i);h1=Math.imul(h1^c,16777619);h2=Math.imul(h2^c,2246822519)}return 'm'+(h1>>>0).toString(36)+(h2>>>0).toString(36)}
  /* Categorie: k -> [etichetta, tipo] (in = entrata, out = spesa, tr = trasferimento proprio, né entrata né spesa) */
  const CATS={
    stip:['Stipendio','in'],pens:['Pensione INVCIV','in'],borsa:['Borsa di studio','in'],dapers:['Da persone e regali','in'],rimb:['Rimborsi e cashback','in'],altroIn:['Altre entrate','in'],
    trasf:['Trasferimenti propri','tr'],
    rate:['Rateizzazioni PayPal/Klarna','out'],cont:['Prelievi contante','out'],carb:['Carburante','out'],auto:['Gestione auto','out'],risto:['Bar e ristorazione','out'],
    spesa:['Spesa e supermercato','out'],abb:['Abbonamenti digitali','out'],shop:['Shopping','out'],tel:['Telefonia','out'],salute:['Salute','out'],
    gioco:['Giochi e scommesse','out'],pers:['A persone e regali','out'],comm:['Canone e commissioni','out'],altro:['Altro, non categorizzato','out']
  };
  const SELF=/FRANCESCO\s+VECCHIO|VECCHIO\s+FRANC/i;
  const R_IN=[['trasf',/SALVADANAIO|LIBRETTO|TRBKITMM|TRADE\s*REPUBLIC/],['stip',/GALILEO|DA\.?\s?DIF|\bSTIP\b|STIP\./],['pens',/INVCIV|INPS|ACCREDITAMENTO PENS/],
    ['borsa',/UNICAL|BORSA DI STUDIO|UNIVERSIT/],['rimb',/CASHBACK|RIMBORSO|STORNO|ZALANDO|AMAZON|REFUND/],['dapers',/P2P DA|BONIFICO|GIROFONDO|POSTAGIRO/]];
  const R_OUT=[['trasf',/SALVADANAIO|LIBRETTO|TRBKITMM|TRADE\s*REPUBLIC/],['comm',/CANONE|COMMISSION|IMPOSTA DI BOLLO|SPESE TENUTA/],['rate',/PAGA IN 3|KLARNA|SCALAPAY/],['cont',/PRELIEVO|CASHZONE/],
    ['carb',/TAMOIL|\bENI\b|ENILIVE|\bQ8\b|\bIP\b|ESSO|AGIP|CARBURA|\bAPI\b|SHELL|REPSOL|BEYFIN/],
    ['auto',/ASSICURA|BOLLO|\bACI\b|RICAMBI|REVISIONE|AUTOSTRAD|TELEPASS|GOMM|OFFICINA|PEDAGG|GENIALLOYD|VERTI\b|CARROZZ/],
    ['abb',/SPOTIFY|CLAUDE\.AI|ANTHROPIC|OPENAI|CHATGP|APPLE\.COM|ICLOUD|NETFLIX|DISNEY|PRIME VIDEO|AMAZON PRIME|YOUTUBE|GOOGLE ONE|ARUBA|DAZN|NOW TV|MICROSOFT/],
    ['spesa',/COOP|CONAD|LIDL|EUROSPIN|MAIORA|CARREFOUR|DESPAR|\bMD\b|PENNY|ALDI|SIGMA|ESSELUNGA|\bPAM\b|\bDECO\b|TODIS|SUPERMERC|ALIMENTARI|MACELLER|PANIFIC/],
    ['risto',/MCDONALD|BURGER|FIVE GUYS|\bBAR\b|CAFF|PIZZ|RISTOR|TRATTOR|SUSHI|\bPUB\b|GELAT|PASTICC|\bKFC\b|ROADHOUSE|OLD WILD|BRACER|PANIN|JUST EAT|GLOVO|DELIVEROO|ROSTICC/],
    ['shop',/AMAZON|AMZN|ZALANDO|SHEIN|DOUGLAS|\bZARA\b|H&M|DECATHLON|MEDIAWORLD|UNIEURO|EBAY|VINTED|TEMU|ALIEXPRESS|IKEA|PRIMARK|SEPHORA|NIKE|FOOT LOCKER|EURONICS|EXPERT/],
    ['tel',/RICARICA TELEFONICA|\bTIM\b|VODAFONE|WINDTRE|ILIAD|FASTWEB|HO\.? MOBILE|KENA/],
    ['salute',/FARMACIA|PARAFARM|MEDIC|OTTIC|DENTIST|SANITAR/],
    ['gioco',/BETFLAG|SNAI|SISAL|EUROBET|BET365|LOTTOMATICA|GOLDBET|STEAM|PLAYSTATION|XBOX|NINTENDO|EPIC GAMES/],
    ['pers',/P2P A\b|BONIFICO|POSTAGIRO|GIROFONDO/]];
  /* regola anti-doppio conteggio: bonifici a/da sé stessi e salvadanaio = trasferimenti */
  function categorize(raw,isIn){
    const u=String(raw||'').toUpperCase();
    if(SELF.test(u)&&!/GALILEO|INPS|INVCIV/.test(u))return 'trasf';
    for(const [k,re] of (isIn?R_IN:R_OUT))if(re.test(u))return k;
    return isIn?'altroIn':'altro';
  }
  /* Rateizzazioni: rate consecutive dello stesso importo (±2 cent) a 20–45 giorni, max 3 */
  function plans(movs,catOf,endIso){
    const D=s=>Date.parse(s+'T00:00:00Z'),out=[];
    const rs=movs.filter(m=>m.a<0&&catOf(m)==='rate'&&-m.a>=1).sort((a,b)=>a.dc<b.dc?-1:a.dc>b.dc?1:0);
    for(const m of rs){
      const prov=/KLARNA/i.test(m.d)?'Klarna':/SCALAPAY/i.test(m.d)?'Scalapay':'PayPal',amt=Math.round(-m.a*100);
      let best=null;
      for(const p of out){if(p.prov!==prov||p.n>=3)continue;const gap=(D(m.dc)-D(p.last))/864e5;
        if(Math.abs(p.amt-amt)<=2&&gap>=18&&gap<=45&&(!best||p.last>best.last))best=p}
      if(best){best.n++;best.last=m.dc;best.ids.push(m.id);best.paid+=amt}
      else out.push({prov,amt,first:m.dc,last:m.dc,n:1,ids:[m.id],paid:amt});
    }
    const end=D(endIso||new Date().toISOString().slice(0,10));
    return out.map(p=>{const age=(end-D(p.last))/864e5;
      const st=p.n>=3?'conclusa':age<=50?'in corso':'non verificabile';
      const nx=new Date(D(p.last)+30*864e5).toISOString().slice(0,10);
      return Object.assign(p,{st,rata:p.amt/100,paidE:p.paid/100,resid:st==='in corso'?(3-p.n)*p.amt/100:0,next:st==='in corso'?nx:'',tot:p.amt*3/100})});
  }
  /* testo posizionato di tutte le pagine di un documento pdf.js */
  async function pages(doc){const out=[];for(let p=1;p<=doc.numPages;p++){const pg=await doc.getPage(p);const tc=await pg.getTextContent();
    out.push(tc.items.map(i=>({s:i.str,x:i.transform[4],y:i.transform[5],w:i.width})));if(pg.cleanup)pg.cleanup()}return out}
  return {parse,clean,categorize,plans,CATS,hash,lines,pages};
})();
/*</BP-CORE>*/
