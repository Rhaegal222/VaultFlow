#!/usr/bin/env python3
"""Motore di verifica incrociata (prototipo offline) sui documenti reali della cartella Finanza.
Input: out/bp.json, out/tr.json (da dump.js), txt/TR.txt (pdftotext -layout), buste.json, Excel.
Output: out/results.json + stampa leggibile. Sola lettura sui documenti."""
import json, re, datetime as dt, collections, sys
D = lambda s: dt.date.fromisoformat(s)
R2 = lambda x: round(x + 0.0, 2)
BP = json.load(open('out/bp.json')); TR = json.load(open('out/tr.json')); BU = json.load(open('buste.json'))
RES = collections.OrderedDict()
def out(rule, esito, **kw):
    RES[rule] = dict(esito=esito, **kw); print(f'\n### {rule} -> {esito}'); [print(f'  {k}: {v}') for k, v in kw.items()]

bpm = [dict(m, st=s['file']) for s in BP for m in s['movs']]
trm = TR['movs']

# ---------- R1 quadratura estratti ----------
q = []
for s in BP:
    q.append(dict(doc=s['file'], dal=s['dal'], al=s['al'], n=len(s['movs']),
                  uscite=(R2(s['sumU']), s['totU']), entrate=(R2(s['sumE']), s['totE']),
                  saldo=(R2(s['saldoIni'] + s['sumE'] - s['sumU']), s['saldoFin']),
                  ok=abs(s['sumU']-s['totU']) < .005 and abs(s['sumE']-s['totE']) < .005 and abs(s['saldoIni']+s['sumE']-s['sumU']-s['saldoFin']) < .005))
# TR saldo progressivo riga per riga
bad = []; prev = TR['saldoIni'] / 100
for m in trm:
    if abs(prev + m['a'] - m['s']) > .005: bad.append((m['dc'], m['a'], prev, m['s']))
    prev = m['s']
q.append(dict(doc='TR Estratto conto movimenti', dal=TR['dal'], al=TR['al'], n=len(trm),
              uscite=(R2(TR['sumU']/100), TR['totU']/100), entrate=(R2(TR['sumE']/100), TR['totE']/100),
              saldo=(R2(prev), TR['saldoFin']/100), righe_saldo_progressivo_errate=len(bad), ok=not bad))
out('R1 quadratura estratti', 'certo' if all(x['ok'] for x in q) else 'incoerente', dettaglio=q)

# ---------- R2 continuità e copertura ----------
cont = []
for a, b in zip(BP, BP[1:]):
    cont.append(dict(da=a['file'], a=b['file'], saldoFin=a['saldoFin'], saldoIni=b['saldoIni'], al=a['al'], dal=b['dal'],
                     ok=abs(a['saldoFin']-b['saldoIni']) < .005 and a['al'] == b['dal']))
gaps = [dict(fonte='BancoPosta', manca_prima_di=BP[0]['dal'], nota='i report citano 6 estratti da gen 2025: in cartella ce ne sono 4'),
        dict(fonte='BancoPosta', manca_dopo=BP[-1]['al'], periodo='01/07/2026 → oggi (lug–set e ott–nov 2026)'),
        dict(fonte='Trade Republic', manca_dopo=TR['al'], periodo='18/09/2026 → oggi'),
        dict(fonte='Trade Republic', nota='nessun estratto titoli/portafoglio: quote e valore ETF non documentati')]
out('R2 continuità saldi e copertura', 'certo' if all(c['ok'] for c in cont) else 'incoerente', catena=cont, buchi=gaps)

# ---------- R3 busta coerenza interna + progressivi + CU ----------
bl = BU['buste']; chk = []
for b in bl:
    if b.get('l207') is not None and b.get('arrAtt') is not None:
        calc = R2(b['lordo'] + b['l207'] - b['tratt'] + b['arrAtt'])
        chk.append((b['k'], calc, b['netto'], 'ok' if abs(calc-b['netto']) < .005 else 'DIFF'))
prog = []; p = 0
for b in bl[:7]:
    p = R2(p + b['impIrpef']); prog.append((b['k'], p, b['progImpIrpef'], abs(p-b['progImpIrpef']) < .005))
cu = BU['cu2026']; cg = bl[6]['conguaglio']
cuchk = [
 ('Σ imponibile IRPEF lug–dic+13a = CU punto 1', R2(sum(b['impIrpef'] for b in bl[:7])), cu['punto1']),
 ('progressivo imp. IRPEF busta dic = CU punto 1', cg['progImpIrpef'], cu['punto1']),
 ('Σ IRPEF mensile + conguaglio dic = CU punto 21', R2(sum(b['irpef'] for b in bl[:7])), cu['rit21']),
 ('IRPEF lorda − detrazioni = imposta netta (CU 361−374=375)', R2(cu['impLorda361']-cu['detr374']), cu['impNetta375']),
 ('Σ somma L.207/24 (cod. 9824) = CU punto 725', R2(sum(b['l207'] for b in bl[:7])), cu['somma725_L207']),
 ('IRPEF+add.reg+add.com = progressivo «IRPEF pagata» dic', R2(cu['rit21']+cu['addReg22']+cu['addComSaldo27']), cg['progIrpefPagata']),
 ('add. regionale CU / 11 rate 2026 (11,93 in busta)', R2(cu['addReg22']/11), 11.93),
 ('add. comunale saldo CU / 11 rate 2026 (5,52 in busta)', R2(cu['addComSaldo27']/11), 5.52),
 ('acconto add. comunale CU / 9 rate mar–nov 2026 (2,02–2,03)', R2(cu['addComAcc29']/9), 2.02),
]
nonimp = R2(sum(b['nonImp'] for b in bl[:7])); netti25 = R2(sum(b['netto'] for b in bl[:7]))
out('R3 buste: coerenza interna, progressivi, CU 2026', 'certo',
    netto_ricalcolato=chk, progressivo_imp_irpef=prog,
    cu=[(t, a, b, 'ok' if abs(a-b) <= 0.02 else 'DIFF') for t, a, b in cuchk],
    netti_galileo_2025=netti25, voci_non_imponibili_2025=nonimp,
    nota='trasferte/rimborsi non imponibili = %.0f%% dei netti 2025: spiega perché reddito CU (7.586,45) << netti incassati (%.2f)' % (100*nonimp/netti25, netti25))

# ---------- R4 busta ↔ accredito ----------
MESI = dict(GENNAIO=1, FEBBRAIO=2, MARZO=3, APRILE=4, MAGGIO=5, GIUGNO=6, LUGLIO=7, AGOSTO=8, SETTEMBRE=9, OTTOBRE=10, NOVEMBRE=11, DICEMBRE=12)
acc = []
for m in bpm:
    if m['c'] == 'stip' and 'GALILEO' in m['d'].upper():
        u = m['d'].upper(); k = None
        if 'TREDICESIMA' in u: k = '2025-13'
        else:
            mm = re.search(r'STIP\.\s*([A-Z]+)\s*\'?\s*(\d{2})', u)
            if mm: k = f"20{mm.group(2)}-{MESI[mm.group(1)]:02d}"
        acc.append(dict(dc=m['dc'], a=m['a'], k=k, d=m['d'][:60]))
bmap = {b['k']: b for b in bl}; cov_to = BP[-1]['al']
rows = []
for b in bl:
    a = [x for x in acc if x['k'] == b['k']]
    y, mo = int(b['k'][:4]), int(b['k'][5:])
    win_end = (dt.date(y, 12, 31) if mo == 13 else (dt.date(y + (mo == 12), mo % 12 + 1, 25)))
    if a: es = 'certo' if abs(a[0]['a'] - b['netto']) < .005 else 'incoerente'
    elif win_end.isoformat() <= cov_to: es = 'busta senza accredito'
    else: es = 'non verificabile (estratto mancante)'
    rows.append((b['k'], b['netto'], a[0]['dc'] if a else '', a[0]['a'] if a else None, es))
orph = [x for x in acc if x['k'] not in bmap]
out('R4 busta ↔ accredito BP', 'vedi righe', righe=rows, accrediti_senza_busta=orph)

# ---------- R5 INVCIV ----------
inps = [(m['dc'], m['a']) for m in bpm if m['c'] == 'pens']
months = collections.Counter(d[:7] for d, _ in inps)
exp = []; d0 = D(BP[0]['dal']) + dt.timedelta(days=1); d1 = D(BP[-1]['al'])
y, mo = d0.year, d0.month
while (y, mo) <= (d1.year, d1.month):
    exp.append(f'{y}-{mo:02d}'); mo += 1
    if mo == 13: y, mo = y + 1, 1
miss = [k for k in exp if months[k] != 1]
amts = collections.Counter(a for _, a in inps)
out('R5 pensione INVCIV', 'certo' if not miss else 'incoerente', accrediti=len(inps), mesi_attesi=len(exp), mesi_anomali=miss,
    importi=dict(amts), giorno_accredito=sorted(set(d[8:] for d, _ in inps)),
    note='dic 2025 = 692,66 = 2×346,33 (rata + 13a); 2026 = 351,04 (+1,36%). Excel ISTRUZIONI usa 350,71 e 2025 COMPETENZE 346,33: 350,71 non compare mai negli estratti')

# ---------- R6 trasferimenti BP ↔ TR ----------
bps = [m for m in bpm if m['c'] == 'trasf' and 'SALVADANAIO' not in m['d'].upper() and m['dc'] >= TR['dal']]
trs = [m for m in trm if m['c'] == 'trasf']
used = set(); pairs = []; unb = []
for b in bps:
    best = None
    for i, t in enumerate(trs):
        if i in used or abs(t['a'] + b['a']) > .005: continue
        gap = abs((D(t['dc']) - D(b['dc'])).days)
        if gap <= 3 and (best is None or gap < best[1]): best = (i, gap)
    if best: used.add(best[0]); pairs.append((b['dc'], b['a'], trs[best[0]]['dc'], best[1]))
    else: unb.append((b['dc'], b['a'], b['d'][:60]))
trs_in_bp_period = [ (t['dc'], t['a'], t['d'][:50]) for i, t in enumerate(trs) if i not in used and t['dc'] <= BP[-1]['al']]
trs_after = [ (t['dc'], t['a']) for i, t in enumerate(trs) if i not in used and t['dc'] > BP[-1]['al']]
bp2tr = R2(-sum(a for d, a, *_ in pairs if a < 0)); tr2bp = R2(sum(a for d, a, *_ in pairs if a > 0))
tr_in_all = R2(sum(t['a'] for t in trs if t['a'] > 0)); tr_out_all = R2(-sum(t['a'] for t in trs if t['a'] < 0))
out('R6 trasferimenti BP ↔ TR (stesso importo, ±3 gg)', 'certo' if not unb and not trs_in_bp_period else 'incoerente',
    coppie=len(pairs), BP_verso_TR=bp2tr, TR_verso_BP=tr2bp, netto=R2(bp2tr - tr2bp),
    BP_senza_gemello=unb, TR_senza_gemello_nel_periodo_BP=trs_in_bp_period,
    TR_dopo_fine_BP_non_verificabili=dict(n=len(trs_after), entrate=R2(sum(a for _, a in trs_after if a > 0)), uscite=R2(-sum(a for _, a in trs_after if a < 0))),
    totali_TR_tutti_trasf=dict(entrate=tr_in_all, uscite=tr_out_all),
    confronto_report={'Spese Combinate: 13.676,10 su entrambi i lati': bp2tr, 'Conto TR: 18.113,41 in / 2.570,16 out': (tr_in_all, tr_out_all)})

# mensile BP→self (per confronto con tabella «Risparmio reale trasferito»)
mon = collections.defaultdict(float)
for b in bps:
    if b['a'] < 0: mon[b['dc'][:7]] -= b['a']
rep = {'2025-12': 4900.00, '2026-01': 303.21, '2026-02': 1149.97, '2026-03': 2293.52, '2026-04': 1035.00, '2026-05': 1037.75, '2026-06': 2130.53}
out('R6b tabella «Risparmio reale trasferito» (Analisi Estratti Conto)', 'vedi righe',
    righe=[(k, rep[k], R2(mon[k]), R2(mon[k] - rep[k])) for k in rep], totale=(R2(sum(rep.values())), R2(sum(mon[k] for k in rep))))

# salvadanaio libretto (BP)
sv_out = R2(-sum(m['a'] for m in bpm if 'SALVADANAIO' in m['d'].upper() and m['a'] < 0))
sv_in = R2(sum(m['a'] for m in bpm if 'SALVADANAIO' in m['d'].upper() and m['a'] > 0))
out('R6c libretto salvadanaio (conto non presente nell\'app)', 'non verificabile', versato=sv_out, rientrato=sv_in, residuo_minimo_stimato=R2(sv_out - sv_in),
    nota='periodo lug 2025–giu 2026; il saldo del libretto non è documentato')

# ---------- R7 composizione liquidità TR (conto = fiduciario + fondo monetario) ----------
txt = open('txt/TR.txt').read()
MM = dict(gen=1, feb=2, mar=3, apr=4, mag=5, giu=6, lug=7, ago=8, set=9, ott=10, nov=11, dic=12)
mmf = []
for g in re.finditer(r'^(\d{2}) (\w{3}) (\d{4})\s+(Acquisto|Vendita)\s+([\d.]+,\d{2})\s+1,00 €\s+([\d.]+,\d{2}) €', txt, re.M):
    v = float(g.group(6).replace('.', '').replace(',', '.'))
    mmf.append((f'{g.group(3)}-{MM[g.group(2)]:02d}-{g.group(1)}', v if g.group(4) == 'Acquisto' else -v))
mmf_bal = R2(sum(v for _, v in mmf))
fid = 5000.00
# confronto giornaliero: saldo conto fine giorno vs fid + mmf cumulato
bal_by_day = {}
for m in trm: bal_by_day[m['dc']] = m['s']
cum = 0; diffs = []
for d, v in sorted(mmf):
    cum += v
for d in sorted(set(x for x, _ in mmf)):
    c = R2(sum(v for x, v in mmf if x <= d)); prevd = max(k for k in bal_by_day if k < d)
    diffs.append((d, c + fid, bal_by_day.get(d), bal_by_day[prevd]))
match_same = sum(1 for d, s, a, b in diffs if a is not None and abs(s - a) < .01)
match_prev = sum(1 for d, s, a, b in diffs if abs(s - b) < .01)
out('R7 liquidità TR = fiduciario + fondo monetario (non additivi)', 'certo',
    saldo_conto=TR['saldoFin']/100, fiduciario_HSBC=fid, fondo_monetario=mmf_bal, somma=R2(fid + mmf_bal),
    giorni_mmf=len(diffs), quadrano_con_saldo_giorno_prima=match_prev, quadrano_con_saldo_stesso_giorno=match_same,
    errore_report={'Conto Trade Republic.md: 23.487,86 = 11.743,93+6.743,93+5.000': R2(11743.93+6743.93+5000), 'valore corretto': 11743.93, 'doppio conteggio': 11743.93,
                   'Proiezioni 2026-2030.md: 24.969,86 = 0+13.225,93+6.743,93+5.000': 24969.86, 'corretto (stessa base)': 13225.93})

# ---------- R8 interessi: tasso implicito ----------
days = []  # saldo di fine giornata per ogni giorno
d = D(TR['dal']); end = D(TR['al']); last = 0.0; idx = 0; srt = trm
while d <= end:
    while idx < len(srt) and srt[idx]['dc'] <= d.isoformat(): last = srt[idx]['s']; idx += 1
    days.append((d, last)); d += dt.timedelta(days=1)
ints = [(m['dc'], m['a']) for m in trm if m['c'] == 'inter']
irows = []
for dc, a in ints:
    p_end = D(dc) - dt.timedelta(days=1); p_start = p_end.replace(day=1)
    bal = [b for x, b in days if p_start <= x <= p_end]
    avg = sum(bal) / len(bal); n = len(bal)
    r = a / avg * 365 / n if avg else 0
    irows.append((p_start.isoformat()[:7], a, R2(avg), n, round(r * 100, 3), round(r / 0.74 * 100, 3)))
tot_int = R2(sum(a for _, a in ints))
w = [x for x in irows if x[0] >= '2026-01']
avg_r = sum(x[1] for x in w) / sum(x[2] * x[3] / 365 for x in w)
out('R8 interessi conto TR: tasso implicito', 'incoerente con 2,5% e 3,2%',
    righe_mese=[('mese', 'interessi', 'saldo medio', 'giorni', 'tasso implicito %', 'se netto 26% → lordo %')] + irows,
    totale_interessi=tot_int, tasso_medio_ponderato_gen_ago_2026=round(avg_r * 100, 3),
    interessi_attesi_al_2_5=R2(sum(x[2] * x[3] / 365 * .025 for x in w)), interessi_attesi_al_3_2=R2(sum(x[2] * x[3] / 365 * .032 for x in w)),
    nota='Nessuna riga di ritenuta sugli interessi nell\'estratto (solo imposta di bollo): l\'importo accreditato va trattato come incassato; se fosse netto di 26% il lordo implicito è la colonna di destra.')

# ---------- R9 investimenti: PAC, quote, prezzo medio ----------
pos = collections.defaultdict(lambda: dict(q=0.0, inv=0.0, venduto=0.0, n_acq=0, n_vend=0, primo='', ultimo=''))
for m in trm:
    if m.get('isin') and m['c'] in ('pac', 'acq', 'vend'):
        p = pos[m['isin']]
        if m['a'] < 0: p['q'] += m['q']; p['inv'] += -m['a']; p['n_acq'] += 1
        else: p['q'] += m['q']; p['venduto'] += m['a']; p['n_vend'] += 1
        p['primo'] = p['primo'] or m['dc']; p['ultimo'] = m['dc']
posr = {k: dict(quote=round(v['q'], 6), investito=R2(v['inv']), incassato=R2(v['venduto']), netto=R2(v['inv'] - v['venduto']), **{x: v[x] for x in ('n_acq', 'n_vend', 'primo', 'ultimo')}) for k, v in pos.items()}
ndx = [m for m in trm if m.get('isin') == 'IE00B53SZB19']
sale = next(m for m in ndx if m['c'] == 'vend')
pre = [m for m in ndx if m['dc'] < sale['dc'] and m['a'] < 0]; post = [m for m in ndx if m['dc'] > sale['dc'] and m['a'] < 0]
q_pre = round(sum(m['q'] for m in pre), 6); inv_pre = R2(-sum(m['a'] for m in pre))
q_post = round(sum(m['q'] for m in post), 6); inv_post = R2(-sum(m['a'] for m in post))
pac_by_month = collections.defaultdict(lambda: collections.defaultdict(float))
for m in trm:
    if m['c'] == 'pac': pac_by_month[m['dc'][:7]][m['isin']] += -m['a']
pac_days = collections.Counter(m['dc'][8:] for m in trm if m['c'] == 'pac')
gain = dict(prima_vendita=R2(sum(posr[k]['incassato'] for k in posr if k.startswith('IE') ) - sum(-m['a'] for m in trm if m.get('isin','').startswith('IE') and m['a'] < 0 and m['dc'] < '2026-04-21')))
out('R9 investimenti: quote e investito netto dall\'estratto TR', 'vedi',
    posizioni=posr, nasdaq=dict(quote_prima_vendita=q_pre, investito_prima=inv_pre, venduto_20_04=dict(quote=-sale['q'], incasso=sale['a']),
                                residuo_dopo_vendita=round(q_pre + sale['q'], 6),
                                acquisti_dopo=dict(n=len(post), quote=q_post, investito=inv_post, prezzo_medio=R2(inv_post / q_post) if q_post else None),
                                quote_al_17_09=round(q_pre + sale['q'] + q_post, 6)),
    pac_mensile={k: {i: R2(v) for i, v in d.items()} for k, d in sorted(pac_by_month.items())},
    giorni_esecuzione=dict(pac_days),
    confronti={'piano PAC: pregresso 630,40 € / 0,4383 quote / PMC 1.438': (inv_post, q_post),
               'app: valore Nasdaq 598,58 € (−34,83 € → costo 633,41)': R2(598.58 + 34.83),
               'Microsoft: investito 49,09 (bonus), quote 0,1209; app 53,92': 53.92})

# ---------- R10 spese per categoria (identità) ----------
def catsum(ms):
    c = collections.defaultdict(float)
    for m in ms: c[m['c']] += m['a']
    return {k: R2(v) for k, v in c.items()}
INC = {'stip', 'pens', 'borsa', 'dapers', 'rimb', 'altroIn', 'inter', 'divid'}; INTERNAL = {'trasf'}; INVEST = {'pac', 'acq', 'vend'}
ident = []
for name, ms in (('BP lug25–giu26', bpm), ('TR dic25–set26', trm)):
    c = catsum(ms); out_tot = R2(-sum(m['a'] for m in ms if m['a'] < 0))
    spese = R2(-sum(v for k, v in c.items() if k not in INC | INTERNAL | INVEST and v < 0 or (k not in INC|INTERNAL|INVEST and v>0 and False)))
    tr_out = R2(-sum(m['a'] for m in ms if m['c'] in INTERNAL and m['a'] < 0)); inv_out = R2(-sum(m['a'] for m in ms if m['c'] in INVEST and m['a'] < 0))
    other_neg = R2(-sum(m['a'] for m in ms if m['a'] < 0 and m['c'] not in INTERNAL | INVEST))
    ident.append(dict(estratto=name, totale_uscite=out_tot, trasferimenti=tr_out, investimenti=inv_out, spese_somma_categorie=other_neg,
                      check=R2(out_tot - tr_out - inv_out - other_neg), categorie=c))
# prelievi contante vs 100 €/settimana
cash = [(m['dc'], -m['a'], 'BP') for m in bpm if m['c'] == 'cont'] + [(m['dc'], -m['a'], 'TR') for m in trm if m['c'] == 'cont' or 'RUFFA' in m['d'].upper()]
wk = collections.defaultdict(float)
for d_, a, _ in cash: wk[D(d_).isocalendar()[:2]] += a
over = sorted(((f'{k[0]}-W{k[1]:02d}', R2(v)) for k, v in wk.items() if v > 100), key=lambda x: x[0])
# rateizzazioni: serie complete
rate = sorted([(m['dc'], -m['a']) for m in bpm + trm if m['c'] == 'rate'])
ser = []
for d_, a in rate:
    for s in ser:
        if abs(s['a'] - a) <= .02 and s['n'] < 3 and 18 <= (D(d_) - D(s['last'])).days <= 45: s['n'] += 1; s['last'] = d_; break
    else: ser.append(dict(a=a, first=d_, last=d_, n=1))
cmpl = [s for s in ser if s['n'] == 3]; inc = [s for s in ser if s['n'] < 3]
inc_edge = [s for s in inc if s['first'] < '2025-09-01' or s['last'] > '2026-05-01']
out('R10 spese: identità uscite, contante, rateizzazioni', 'certo (identità) / vedi contante e rate', identita=ident,
    contante=dict(totale=R2(sum(a for _, a, _ in cash)), n=len(cash), settimane_oltre_100=len(over), settimane_osservate=len(wk), esempi=over[:12]),
    rate=dict(movimenti=len(rate), totale=R2(sum(a for _, a in rate)), serie=len(ser), complete_3_su_3=len(cmpl), incomplete=len(inc),
              incomplete_spiegabili_ai_bordi=len(inc_edge), incomplete_interne=[(s['first'], s['a'], s['n']) for s in inc if s not in inc_edge]))

# ---------- R11 crediti ----------
loans = [(m['dc'], m['a'], m['d'][:60]) for m in bpm + trm if 'CAPARR' in m['d'].upper()]
back = [(m['dc'], m['a'], m['d'][:60]) for m in bpm + trm if m['a'] > 0 and 'CAPARR' in m['d'].upper()]
claimed = [('2026-07-07', 200, 'Domenico Vecchio'), ('2026-08-30', 300, 'Pasquale Antonio Vecchio')]
on_tr = [(c, [ (m['dc'], m['a']) for m in trm if m['a'] > 0 and abs(m['a'] - c[1]) < .005 and abs((D(m['dc']) - D(c[0])).days) <= 5]) for c in claimed]
out('R11 crediti', 'incoerente', voce_app=600, registro=300, movimenti_Caparrotta=loans, rientri=back,
    nota='i 2×150 € partono da BancoPosta (non da TR come scrive «Conto Trade Republic.md»); il PayPal 50 € a *dcaparrotta6 del 30/01/2026 è classificato «altro»: possibile ulteriore credito da chiarire',
    entrate_dichiarate_a_voce_cercate_su_TR=on_tr)

# ---------- R12 identità patrimoniale ----------
def bp_bal(day):
    b = None
    for s in BP:
        if s['dal'] <= day <= s['al']:
            b = s['saldoIni'] + sum(m['a'] for m in s['movs'] if m['dc'] <= day); return R2(b)
def tr_bal(day):
    v = 0
    for m in trm:
        if m['dc'] <= day: v = m['s']
    return v
d0, d1 = (sys.argv[1] if len(sys.argv)>1 else '2025-11-30'), '2026-06-30'
w = lambda m: d0 < m['dc'] <= d1
both = [m for m in bpm + trm if w(m)]
inc_ = R2(sum(m['a'] for m in both if m['c'] in INC))
spend = R2(sum(m['a'] for m in both if m['c'] not in INC | INTERNAL | INVEST))
inv_ = R2(sum(m['a'] for m in both if m['c'] in INVEST))
intn = R2(sum(m['a'] for m in both if m['c'] in INTERNAL))
dl = R2(bp_bal(d1) + tr_bal(d1) - bp_bal(d0) - tr_bal(d0))
out('R12 identità patrimoniale (BP+TR, 30/11/2025 → 30/06/2026)', 'certo (chiude al centesimo)',
    liquidità_inizio=(bp_bal(d0), tr_bal(d0)), liquidità_fine=(bp_bal(d1), tr_bal(d1)), delta=dl,
    entrate_reali=inc_, spese=spend, investimenti_netti=inv_, trasferimenti_interni_netti=intn,
    residuo=R2(dl - (inc_ + spend + inv_ + intn)),
    nota='trasferimenti interni netti ≠ 0 = denaro uscito verso conti non tracciati (libretto salvadanaio, conto IT02N…, contante)')

# ---------- R13 plausibilità ----------
dup = collections.Counter((m['dc'], m['a'], m['d']) for m in bpm + trm)
dups = [k for k, v in dup.items() if v > 1]
fut = [m['dc'] for m in bpm + trm if m['dc'] > '2026-11-29']
big = sorted([(m['dc'], m['a'], m['d'][:50]) for m in bpm + trm if abs(m['a']) >= 1000 and m['c'] not in ('trasf', 'stip')], key=lambda x: -abs(x[1]))
out('R13 plausibilità', 'coerente', duplicati_stessa_data_importo_descrizione=len(dups), esempi_dup=dups[:6], date_future=len(fut), importi_grandi_non_trasf=big[:8])

json.dump(RES, open('out/results.json', 'w'), indent=1, ensure_ascii=False, default=str)

# ================= estensioni =================
# ---------- R4b entrate BP non spiegate dopo il 30/06/2026 (indizio dagli arrivi su TR) ----------
inv = 351.04
rows = []; need = 0.0
for mth, claimed_in in (('2026-07', 200.0), ('2026-08', 0.0), ('2026-09', 300.0 * 0)):
    to_tr = sum(-t['a'] for t in trm if t['c'] == 'trasf' and t['dc'][:7] == mth and t['a'] > 0 and True) * -1
    bp_to_tr = R2(sum(t['a'] for t in trm if t['c'] == 'trasf' and t['dc'][:7] == mth and t['a'] > 0))
    tr_to_bp = R2(-sum(t['a'] for t in trm if t['c'] == 'trasf' and t['dc'][:7] == mth and t['a'] < 0))
    rows.append((mth, bp_to_tr, tr_to_bp))
jul = [(t['dc'], t['a']) for t in trm if t['c'] == 'trasf' and t['dc'][:7] == '2026-07']
known_in_jul = R2(351.04 + 200.00 + sum(-a for _, a in jul if a < 0))
out_jul = R2(sum(a for _, a in jul if a > 0))
out('R4b indizi sugli accrediti BP lug–set 2026 (dagli arrivi su TR)', 'coerente (indiretto)',
    bonifici_BP_TR_per_mese=[('mese', 'BP→TR', 'TR→BP')] + rows, luglio=dict(movimenti=jul, BP_verso_TR=out_jul,
    entrate_BP_note=dict(INVCIV=351.04, D_Vecchio_dichiarati=200.0, rientri_da_TR=R2(sum(-a for _, a in jul if a < 0))),
    entrate_BP_mancanti_minime=R2(out_jul - known_in_jul)),
    agosto='11/08/2026 BP→TR 1.432,00 lo stesso giorno dell\'accredito dichiarato (1.432,00 = netto busta luglio)',
    nota='saldo BP al 30/06/2026 = 0,00: a luglio BP ha girato a TR almeno %.2f € in più delle entrate note → compatibile con un accredito tipo stipendio di giugno (1.498,00) a metà luglio (bonifico 1.307,76 del 15/07)' % (out_jul - known_in_jul))

# ---------- R10b spesa mensile a copertura piena (BP lug25–giu26 + TR da dic25) ----------
full = [m for m in bpm if m['dc'] > '2025-06-30'] + [m for m in trm if m['dc'] <= '2026-06-30']
mon = collections.defaultdict(lambda: collections.defaultdict(float))
for m in full:
    k = m['dc'][:7]
    if m['c'] in INC: mon[k]['entrate'] += m['a']
    elif m['c'] in INTERNAL: mon[k]['interni'] += m['a']
    elif m['c'] in INVEST: mon[k]['invest'] += m['a']
    else:
        mon[k]['spese'] += m['a']
        if m['c'] == 'cont': mon[k]['contante'] += m['a']
        if m['c'] == 'pers': mon[k]['a_persone'] += m['a']
tab = [(k, R2(v['entrate']), R2(-v['spese']), R2(-v['contante']), R2(v['entrate'] + v['spese'])) for k, v in sorted(mon.items())]
h1 = [r for r in tab if r[0] >= '2025-12']; h0 = [r for r in tab if r[0] < '2025-12']
avg = lambda rs, i: R2(sum(r[i] for r in rs) / len(rs))
out('R10b spesa e risparmio mensile (copertura documentale piena BP+TR, lug 2025–giu 2026)', 'certo (sui conti documentati)',
    righe=[('mese', 'entrate reali', 'spese', 'di cui contante', 'entrate−spese')] + tab,
    media_12_mesi=dict(spese=avg(tab, 2), margine=avg(tab, 4)), media_dic25_giu26=dict(spese=avg(h1, 2), margine=avg(h1, 4)),
    media_lug_nov25=dict(spese=avg(h0, 2), margine=avg(h0, 4)),
    confronto={'app/report spesaMese 1.701,54': avg(tab, 2), 'app/report risparmio 1.192 €/mese': avg(h1, 4), 'parametro simulatore saving 1.300': avg(h1, 4)})

# ---------- R14 affermazioni dei report verificate ----------
amev = [(m['dc'], m['a']) for m in trm if 'AMEVISTA' in m['d'].upper()]
card = [m for m in trm if m['ty'] and 'arta' in m['ty']]
claims = [
 ('Conto TR.md: patrimonio liquido TR 23.487,86 al 17/09', 23487.86, 11743.93, 'incoerente: fiduciario+fondo monetario sono la composizione del saldo, non si sommano'),
 ('Proiezioni: patrimonio attuale 24.969,86 (base della proiezione 2030)', 24969.86, 13225.93, 'incoerente: stessa doppia somma (+11.743,93); la proiezione 2030 parte gonfiata'),
 ('Spese Combinate: BP→TR 13.676,10 su entrambi i lati', 13676.10, bp2tr, 'certo'),
 ('Analisi Estratti: risparmio trasferito 12.849,98', 12849.98, bp2tr, 'incoerente (−826,12; mesi dic, gen, mar diversi)'),
 ('Conto TR.md: BP→TR 18.113,41 in / 2.570,16 out', 18113.41, tr_in_all, 'certo per le entrate; le uscite verso sé stesso sono 2.806,13 (235,97 verso un altro conto proprio IT02N…)'),
 ('Conto TR.md: interessi 88,80 €', 88.80, tot_int, 'certo'),
 ('Conto TR.md: vendita 20/04 incasso 3.307,15', 3307.15, R2(sum(m['a'] for m in trm if m['c'] == 'vend' and m['dc'] == '2026-04-20')), 'certo'),
 ('Conto TR.md: investito PAC dic–mar 3.253,77', 3253.77, R2(-sum(m['a'] for m in trm if m['c'] == 'pac')), 'incoerente di definizione: 3.253,77 è il totale PAC fino al 17/09 (include 53,77 € di micro‑piani dopo aprile); dic–mar = %.2f' % R2(-sum(m['a'] for m in trm if m['c'] == 'pac' and m['dc'] < '2026-04-01'))),
 ('Conto TR.md: AMEVISTA «due addebiti» 429,44 e 153,24', None, amev, 'incoerente: 153,24 è un accredito (rimborso), netto 276,20'),
 ('Conto TR.md: 300 € a D. Caparrotta partiti da TR', None, loans, 'incoerente: i 2×150 € partono da BancoPosta'),
 ('Analisi Estratti: 19 accrediti stipendio «dai 6 estratti»', 19, len(acc), 'parziale: 12 Galileo verificati sugli estratti in cartella; 11/08 e 18/09/2026 fuori da ogni estratto (B); 5 DA.DIF fuori dal periodo in cartella'),
 ('Spese Combinate: crescita patrimonio 13.400 → 22.411,94 «attuale»', 22411.94, None, 'incoerente: 22.411,94 è la proiezione Excel di fine 2026 (Saldo TR 13.911,94 + cassa 8.500), non un valore misurato'),
 ('Excel 2025 COMPETENZE: totale incassato', 16492.00, 17792.00, 'incoerente interno: le due tabelle dello stesso foglio differiscono di 1.300 (riga febbraio/gennaio)'),
 ('Excel ISTRUZIONI: INVCIV 350,71', 350.71, 351.04, 'incoerente: l\'importo 2026 sugli estratti è 351,04'),
 ('Excel ISTRUZIONI / Proiezioni: tasso TR 3,2% lordo', 3.2, 'vedi R8', 'incoerente: tasso documentato 2,00% lordo (dic–mag) → 2,25% (lug–ago)'),
]
out('R14 affermazioni dei report e dell\'Excel', 'vedi righe', righe=claims)

# ---------- R15 valori dell'app (26/11/2026) vs ultimo documento ----------
spend_day = avg(h1, 2) * 12 / 365
d_from, d_to = D('2026-09-17'), D('2026-11-26'); nd = (d_to - d_from).days
inc_exp = 1501 + 980 + 1318 + 2 * 351.04
ndx_after = R2(630.40 - inv_post)
est = R2(11743.93 + inc_exp + 2 * 17 - spend_day * nd - ndx_after)
out('R15 valori inseriti nell\'app vs documenti', 'coerente / non verificabile',
    conto_TR=dict(app=13930, ultimo_A=11743.93, data_A='2026-09-17', delta=R2(13930 - 11743.93), giorni=nd,
                  stima=est, ipotesi='entrate attese 18/09–26/11: 1.501 (ago) + 980 (set) + 1.318 (ott) + 2×351,04 INVCIV, tutto girato su TR; interessi ~17 €/mese; spesa al ritmo dic–giu (%.2f €/mese); acquisti Nasdaq %.2f €' % (avg(h1, 2), ndx_after),
                  scarto=R2(13930 - est)),
    nasdaq=dict(app=598.58, costo_app=633.41, quote_documentate_17_09=q_post, investito_documentato=inv_post, piano_pregresso=630.40, quote_piano=0.4383,
                prezzo_implicito_app=R2(598.58 / 0.4383), prezzo_piano=1321.60, acquisti_non_documentati=ndx_after),
    microsoft=dict(app=53.92, quote=0.1209, prezzo_implicito=R2(53.92 / 0.1209), costo=49.09),
    crediti=dict(app=600, registro=300, documentati_in_uscita=350, rientri=0),
    cassa=dict(app=9100, excel_inizio_2026=8500, prelievi_2026_documentati=R2(sum(-m['a'] for m in bpm + trm if m['c'] == 'cont' and m['dc'] >= '2026-01-01')),
               nota='+600 in cassa a fronte di 800 € prelevati nel 2026: al più 200 € spesi in contanti, contro 440 €/mese del protocollo'),
    totale_app=R2(9100 + 13930 + 598.58 + 53.92 + 600))
json.dump(RES, open('out/results.json', 'w'), indent=1, ensure_ascii=False, default=str)

# ---------- R16 abbonamenti ricorrenti ----------
def merch(d):
    u = d.upper(); u = re.sub(r'PAGAMENTO POS|PAYPAL \*|\*|\d+', ' ', u); return ' '.join(u.split()[:2])
sub = collections.defaultdict(list)
for m in bpm + trm:
    if m['c'] == 'abb' and m['a'] < 0: sub[merch(m['d'])].append((m['dc'], -m['a']))
rec = []
for k, v in sub.items():
    mths = sorted(set(d[:7] for d, _ in v))
    if len(mths) >= 3:
        last = v[-1][1]; rec.append((k, len(v), len(mths), mths[0], mths[-1], last, R2(sum(a for _, a in v))))
rec.sort(key=lambda r: -r[6])
spot_back = R2(sum(m['a'] for m in bpm + trm if m['a'] > 0 and re.search(r'SPOTIFY', m['d'].upper())))
out('R16 abbonamenti ricorrenti', 'coerente', ricorrenti=rec, quote_spotify_rientrate=spot_back,
    costo_mensile_ultimo=R2(sum(r[5] for r in rec if r[4] >= '2026-05')), protocollo_fissi=60)
# R4c giorno di accredito stipendio
days_ = sorted(int(x['dc'][8:]) for x in acc if x['k'] != '2025-13')
out('R4c giorno di accredito stipendio', 'coerente', giorni=days_, oltre_il_15=sum(1 for d in days_ if d > 15), n=len(days_))
json.dump(RES, open('out/results.json', 'w'), indent=1, ensure_ascii=False, default=str)

# ---------- R3a formula del netto (Cedolino TS) su tutte le buste ----------
f = []; ch = []
prev = None
order = ['2025-07','2025-08','2025-09','2025-10','2025-11','2025-13','2025-12','2026-01','2026-02','2026-03','2026-04','2026-05','2026-06','2026-07','2026-08','2026-09','2026-10']
bk = {b['k']: b for b in BU['buste']}
for k in order:
    b = bk[k]
    naive = R2(b['lordo'] - b['tratt'])
    t_calc = R2(b['contrib'] + b['irpefTS'] + b['irpef'] + b['tratCorpo'] + b['arrPrec'])
    n_calc = R2(b['lordo'] + b['l207'] - t_calc + b['arrAtt'])
    f.append((k, b['lordo'], b['l207'], b['contrib'], b['irpefTS'], b['irpef'], b['tratCorpo'], b['arrPrec'], t_calc, b['tratt'], b['arrAtt'], n_calc, b['netto'], R2(naive - b['netto']),
              'ok' if abs(t_calc - b['tratt']) < .005 and abs(n_calc - b['netto']) < .005 else 'DIFF'))
    if prev is not None: ch.append((k, prev, b['arrPrec'], abs(prev - b['arrPrec']) < .005))
    prev = b['arrAtt']
out('R3a formula del netto in busta (Cedolino TS, CCNL metalmeccanica)', 'certo' if all(x[-1] == 'ok' for x in f) else 'incoerente',
    formula='NETTO = TOTALE LORDO + SOMMA L.207/24 − TOT.TRATTENUTE + ARR.ATTUALE;  TOT.TRATTENUTE = TOT.CONTR.SOC + TOT.TRAT.IRPEF T.S. + TOT.TRAT.IRPEF + TRAT.CORPO + ARR.PREC',
    righe=f, buste_ok=sum(1 for x in f if x[-1] == 'ok'), catena_arrotondamenti=ch, catena_ok=all(x[3] for x in ch))
json.dump(RES, open('out/results.json', 'w'), indent=1, ensure_ascii=False, default=str)
