# Verifica incrociata dei dati: regole, risultati sui documenti reali, piano per l'app

Analisi in sola lettura del 29/11/2026. Fonti: i 4 estratti BancoPosta (30/06/2025 → 30/06/2026), l'estratto Trade Republic (01/12/2025 → 17/09/2026), le buste Galileo 2025–2026, la CU 2026, `Stipendio_corretto.xlsx`, `Salvadanaio.xlsx`, i report in `Report e Analisi/` e i valori dell'app al 26/11/2026 (`DEF` in `index.html`). `index.html` non è stato modificato.
Script in `/home/claude/verifica/`: `dump.js` riusa il parser `BP-CORE` dell'app e scrive i movimenti in `out/bp.json` e `out/tr.json`; `analyze.py` esegue le regole e scrive `out/results.json` e `out/log.txt`; `buste.json` contiene i dati delle buste riletti a vista. Per rieseguire: `node dump.js && python3 -I analyze.py`.

Come leggere gli esiti:
- **certo**: due o più fonti indipendenti coincidono al centesimo;
- **coerente**: le fonti tornano entro la tolleranza, oppure c'è un riscontro indiretto;
- **incoerente**: le fonti divergono oltre la tolleranza. Riporto importi e differenza;
- **non verificabile**: manca il documento. Indico quale servirebbe.

---

## 0. Le scoperte principali

| # | Scoperta | Numeri | Esito |
|---|---|---|---|
| 1 | **I report sommano due volte la liquidità di TR.** «Fiduciario HSBC 5.000 €» e «fondo monetario 6.743,93 €» sono il modo in cui è custodito il saldo del conto (11.743,93 €), non soldi in più. Nei 21 giorni con movimenti del fondo monetario, fondo + 5.000 coincide ogni volta con il saldo del conto del giorno prima | Conto TR.md dichiara 23.487,86 € contro 11.743,93 € reali (**+11.743,93 €**). Proiezioni 2026-2030 partono da 24.969,86 € invece che da 13.225,93 €, quindi il patrimonio 2030 (57.465,65 €) è gonfiato di oltre 11.700 € | incoerente |
| 2 | **Il tasso reale degli interessi TR è 2,00% lordo, poi 2,25%**: non 2,5% (app) né 3,2% (Excel). Interessi incassati diviso saldo medio giornaliero danno 1,48% netto in ogni mese da dic a mag, cioè esattamente 2,00% lordo con ritenuta 26%. Da giu a ago diventano 1,57 e poi 1,665% netto (2,12 → 2,25% lordo) | 88,80 € incassati (dic–ago). Con il 2,5% lordo sarebbero stati circa 102 € netti, con il 3,2% circa 131 € | incoerente |
| 3 | **Busta di giugno 2026 (1.498,00 €): l'accredito non è «mancante», è «non verificabile».** L'estratto BP finisce il 30/06/2026 e lo stipendio di giugno si incassa a luglio. Un indizio indiretto c'è: a luglio BP ha girato su TR 1.908,87 € (1.307,76 il 15/07) partendo da saldo 0. Le entrate BP note sono INVCIV 351,04 + 200 dichiarati + 362,03 rientrati da TR: mancano **almeno 995,80 €** di entrate BP non spiegate | La tesi «lavorato in nero, nessun pagamento» di report ed Excel è contraddetta dalla busta e non è provata dagli estratti. Serve l'estratto BP lug–set 2026 | non verificabile, con indizio contrario |
| 4 | **Nasdaq 598,58 €: l'estratto TR ne documenta solo 51,86 €.** Il 20/04/2026 è stato venduto tutto il Nasdaq (0,573055 quote, incasso 730,15 €). Dopo la vendita fino al 17/09 risultano 19 micro-acquisti: **0,035532 quote per 51,86 €**. Il piano PAC e l'app dicono 0,4383 quote per circa 630 € | Mancano circa 0,4028 quote e **578,54 €** di acquisti successivi al 17/09. Il dato è plausibile (prezzo implicito 1.436 €/quota) ma non documentato: serve l'estratto TR dopo il 17/09 | non verificabile |
| 5 | **Il conto remunerato TR vale 13.930 € nell'app, contro 11.743,93 € dell'ultimo estratto (17/09)**: +2.186,07 € in 70 giorni. La stima dai flussi attesi (stipendi ago–ott, 2 INVCIV, interessi, spesa al ritmo misurato, acquisto Nasdaq) dà circa 13.111 € | Scarto +819 € (6%), dentro la tolleranza di ±1.000 € per 70 giorni senza estratto | coerente, livello B |
| 6 | **Crediti: 600 € nell'app, 300 € nel registro, 350 € in uscita sugli estratti, 0 € rientrati.** Sugli estratti ci sono i 2×150 € a D. Caparrotta, partiti da **BancoPosta** (non da TR come scrive Conto TR.md), più un PayPal da 50 € a «*dcaparrotta6» del 30/01/2026, classificato «altro» | I 300 € di differenza non hanno alcun movimento a supporto | incoerente |
| 7 | **Buste e CU tornano al centesimo, e la «decurtazione» si spiega.** Il controllo «lordo − trattenute = netto» di RICONCILIAZIONE non quadra su nessuna busta (scarti da −26 a −70 €). La formula corretta del Cedolino TS (R3a) torna invece **su 17 buste su 17**: NETTO = TOTALE LORDO + SOMMA L.207/24 − TOT. TRATTENUTE + ARR. ATTUALE. Progressivo imponibile IRPEF uguale al punto 1 della CU (7.586,45 €). Ritenute 866,47 €, L.207/24 364,15 €, addizionali 131,25 + 60,69 €. La «TRAT. CORPO» di gen–mar 2026 è **500 + 500 + 400 € di «TRATT. VARIE esent.»** più le rate delle addizionali (11,93 + 5,52 + 2,02 €). I 19,47 €/mese da aprile **sono solo addizionali** (CU ÷ 11 rate), non una trattenuta del datore | RICONCILIAZIONE.md §2 punto 2 va corretto: decurtazione = 1.400 € (non 1.454,37 €) | certo |
| 8 | **Nel 2025 il 43% dei netti Galileo erano trasferte e rimborsi non imponibili** (5.335 € su 12.363 €). Per questo il reddito CU (7.586,45 €) è molto più basso di quanto incassato | Il dato serve al riepilogo fiscale (B6) e spiega il «recupero» del 2025 | certo |
| 9 | **Spesa reale misurata: 1.337,69 €/mese** su 12 mesi a copertura piena (lug 2025–giu 2026, BP + TR), **1.125,27 €/mese** da dic a giu. Risparmio misurato (entrate − spese) **964,94 €/mese** da dic a giu | L'app usa 1.701,54 €/mese di spesa (+27%), 1.192 €/mese di risparmio (+24%) e 1.300 nel simulatore (+35%) | incoerente |
| 10 | **Esistono conti non censiti nell'app**: il libretto «salvadanaio» BP (lug 2025–giu 2026: versati 997,37 €, rientrati 1.628,92 €) e un secondo conto personale `IT02N 36081…` (probabilmente PostePay) che ha ricevuto 235,97 € da TR. C'è anche il contante in monete di `Salvadanaio.xlsx` (146,75 €) | Saldi non documentati | non verificabile |

Altre incoerenze minori nei report e nell'Excel sono in §3.R14. Le principali:
- trasferimenti verso il risparmio 12.849,98 € contro 13.676,10 €;
- AMEVISTA contato come «due addebiti», ma 153,24 € è un rimborso;
- l'Excel 2025 COMPETENZE riporta due totali che differiscono di 1.300 € (16.492 contro 17.792);
- INVCIV indicata a 350,71 €, mentre sugli estratti è 351,04 €;
- la «crescita 13.400 → 22.411,94» confronta un valore misurato con una proiezione dell'Excel.

---

## 1. Catalogo dei dati dell'app e fonti disponibili

| Dato (app) | Valore app | Fonti primarie (A) | Fonti secondarie (B/C) | Copertura documentale |
|---|---|---|---|---|
| Cassa fuori TR (`cassa`) | 9.100 € (26/11) | nessuna possibile | manuale (B); Excel «Cassa iniziale 2026» 8.500 € (B); prelievi BP/TR come vincolo | — |
| Conto remunerato TR (`tr`) | 13.930 € (26/11) | estratto TR: saldo finale + saldo riga per riga + panoramica fiduciario/fondo monetario | manuale (B); report (B) | 01/12/2025 → 17/09/2026 |
| Conto BancoPosta | non presente (0) | estratti BP: saldo iniziale/finale, totali | — | 30/06/2025 → 30/06/2026 |
| Libretto salvadanaio BP, conto IT02N…, salvadanaio monete | **non presenti** | solo i flussi (BP, TR); `Salvadanaio.xlsx` (146,75 €) | — | saldi assenti |
| ETF Nasdaq-100 (`ndx`) | 598,58 € | estratto TR: quantità per ISIN (piani, acquisti, vendite) | app TR (B), prezzo web × quote (C), piano PAC (B) | fino al 17/09 |
| Microsoft (`msft`) | 53,92 € | estratto TR: 0,1209 quote, costo 49,09 € (bonus) | prezzo web (C) | fino al 17/09 |
| Crediti (`cred`, voce + registro) | 600 € voce / 300 € registro | bonifici in uscita e rientri su BP/TR | report Spese Combinate (B), dichiarazioni (B) | BP fino al 30/06, TR fino al 17/09 |
| Stipendi (`D.stip`, `reg`, buste importate) | 19 accrediti, registro 2025–26 | busta (netto, lordo, progressivi), accredito BP, CU | Excel COMPETENZE (B), report (B) | buste lug 2025–ott 2026; BP fino a giu 2026 |
| Pensione INVCIV (`invciv`) | 351,04 € | accredito INPS su BP | Excel (350,71 / 346,33) | BP fino a giu 2026 |
| Interessi conto TR (`d4`) | 2,5% lordo, 26% | righe «Interest payment» + saldo giornaliero TR | Excel 3,2% | dic 2025–ago 2026 |
| Spese per categoria (`D.cats`, movimenti importati) | 16 categorie, 27.074,28 € (gen 2025–set 2026) | movimenti BP/TR categorizzati | report (B) | lug 2025–set 2026 |
| Trasferimenti BP↔TR | — | movimenti su entrambi gli estratti | report | dic 2025–giu 2026 su entrambi i lati |
| PAC (`PLAN`, `pre`, `budget`) | dic 2026 50/665/285; 2027 100/140/60; pregresso 630,40 | esecuzioni sull'estratto TR (data, ISIN, importo, quote) | piano PAC (B) | fino al 17/09 |
| Rateizzazioni (`rateTot`, `plans`) | 4.935,01 € | righe «PAGA IN 3 RATE» BP/TR | report | lug 2025–set 2026 |
| Abbonamenti (C4) | rilevati | righe ricorrenti BP/TR | protocollo 60 €/mese | lug 2025–set 2026 |
| Risparmio (`risp`, `saving`) | 1.192 €/mese, 1.300 simulatore | calcolo da movimenti (entrate − spese) | report (B) | lug 2025–giu 2026 pieno |
| Proiezioni (`ret`, `goal`, report Proiezioni) | patrimonio 2030 57.465,65 € (report) | — | calcolo (C) su base B | — |

---

## 2. Regole di verifica incrociata

Tolleranze:
- importi da documento: 0,00 € (al centesimo);
- date di bonifici gemelli: ±3 giorni;
- valori manuali contro stima: ±max(5%, 1.000 €) per ogni 90 giorni senza estratto;
- tassi: ±0,10 punti.

| Regola | Dati coinvolti | Controllo / formula | Tolleranza | Esiti possibili | Azione suggerita |
|---|---|---|---|---|---|
| **R1** Quadratura estratto | movimenti, totali stampati, saldi | Σuscite = TOTALE USCITE; Σentrate = TOTALE ENTRATE; saldo iniziale + E − U = saldo finale; per TR anche saldo progressivo riga per riga (s<sub>i−1</sub> + a<sub>i</sub> = s<sub>i</sub>) | 0,00 € | certo / incoerente (import rifiutato) | Se fallisce: non importare, mostrare le tre differenze |
| **R2** Continuità e copertura | estratti consecutivi | saldo finale(n) = saldo iniziale(n+1) e data «al» = data «dal»; elenco dei periodi scoperti per ogni conto | 0,00 € / 0 giorni | certo / incoerente / buco | «Manca estratto X dal… al…» con link a Documenti › Importa |
| **R3a** Formula del netto (Cedolino TS) | TOTALE LORDO, SOMMA L.207/24 (cod. 9824), TOT. CONTR. SOC., TOT. TRAT. IRPEF T.S., TOT. TRAT. IRPEF, TRAT. CORPO, ARR. PREC., TOT. TRATTENUTE, ARR. ATTUALE, NETTO | (a) TOT. TRATTENUTE = CONTR. SOC. + IRPEF T.S. + IRPEF + TRAT. CORPO + ARR. PREC.; (b) NETTO = LORDO + L.207 − TOT. TRATTENUTE + ARR. ATTUALE; (c) ARR. PREC.(m) = ARR. ATTUALE della busta elaborata prima (13a prima di dicembre) | 0,00 € | certo / incoerente (busta resta C) | Se fallisce: mostrare quale campo è stato letto male (di solito una cifra OCR) |
| **R3** Busta: coerenza interna, progressivi, CU | busta (lordo, L.207, trattenute, arrotondamenti, imponibile IRPEF, IRPEF, progressivi), CU | netto secondo R3a. Progressivo(m) = progressivo(m−1) + imponibile(m). Dicembre: prog. imponibile IRPEF = CU p.1; Σ IRPEF + conguaglio = CU p.21; CU 361 − 374 = 375; Σ cod. 9824 = CU 725; IRPEF + addizionali = «IRPEF pagata»; addizionali CU ÷ rate = rate in busta anno + 1 | 0,00 € (±0,02 sulle rate) | certo / incoerente | Se fallisce: la busta resta C («da verificare»), mostrare la riga che non torna |
| **R4** Busta ↔ accredito ↔ registro | netto busta, accredito GALILEO (causale «STIP. MESE AA»), registro Excel | abbinamento per causale, poi per importo uguale nella finestra 1–25 del mese successivo. La finestra deve essere **coperta** da un estratto, altrimenti l'esito è «non verificabile» e non «mancante» | 0,00 € | certo / differenza / busta senza accredito / accredito senza busta / non verificabile | Esiti come RICONCILIAZIONE §3 |
| **R4b** Indizi fuori copertura | bonifici BP→TR visti su TR quando BP non è coperto | entrate BP minime = bonifici BP→TR − (INVCIV + rientri da TR + entrate dichiarate) a partire dall'ultimo saldo BP noto | > 0 € = indizio | coerente (indiretto) / nessun indizio | «Probabile accredito di X € nel mese M: importa l'estratto BP» |
| **R4c** Giorno di paga | date accrediti | distribuzione del giorno; soglia dell'avviso «stipendio non arrivato» = massimo storico + 1 | — | coerente | Tarare B3 (oggi 15) |
| **R5** INVCIV | accrediti INPS | esattamente 1 accredito per mese coperto; importo costante nell'anno; dicembre = 2× (13a); variazione annua = rivalutazione | 0,00 € | certo / mese mancante / importo diverso | Avviso «INVCIV di MESE non trovata»; aggiornare `invciv` se cambia l'importo |
| **R6** Trasferimenti BP↔TR | uscite «BENEF. Francesco Vecchio» su BP, «Incoming transfer from FRANCESCO VECCHIO (IBAN BP)» su TR | ogni uscita ha un gemello di segno opposto con stesso importo e data ±3 giorni; contare solo il periodo coperto da **entrambi** gli estratti | 0,00 € / ±3 gg | certo / orfano / non verificabile | Orfano su TR verso un IBAN diverso = **conto proprio non censito** → proporre la voce |
| **R6c** Conti satellite | movimenti SALVADANAIO, IBAN propri diversi | Σversato − Σrientrato per conto | — | non verificabile (saldo) | «Aggiungi il libretto salvadanaio come voce, con saldo datato» |
| **R7** Composizione liquidità TR | saldo conto, panoramica «Conti fiduciari», «Fondi del mercato monetario» | fiduciario + fondo monetario = saldo del conto (stesso giorno o giorno prima). **Mai sommare** le tre cifre | 0,01 € | certo / incoerente | Bloccare la doppia somma in Fonti; avviso sui report che la contengono |
| **R8** Interessi | «Interest payment» del giorno 1, saldi giornalieri TR | tasso netto implicito = interessi(M) ÷ saldo medio(M−1) × 365 ÷ giorni; lordo = netto ÷ 0,74; confronto con `d4.rate` | ±0,10 punti | coerente / incoerente | «Il tasso reale è X%: aggiorna il parametro» (un tocco) |
| **R9** PAC e quote | esecuzioni «Savings plan execution ISIN, quantity», acquisti, vendite, piano PAC | per ISIN: quote = Σ quantità; investito netto = acquisti − vendite; prezzo medio dopo l'ultima vendita totale; esecuzioni previste il 16 (o il primo giorno lavorativo successivo) con gli importi del piano; valore dichiarato ÷ quote documentate = prezzo implicito, confrontato con il prezzo di mercato | quote: 0,000001; prezzo ±5% | certo / coerente / non verificabile / incoerente | «Valore Nasdaq non supportato da quote: importa l'estratto TR dopo il 17/09» |
| **R10** Spese | movimenti categorizzati | Σcategorie spesa = totale uscite − trasferimenti − investimenti (per estratto); contante: media mensile contro 100 €/settimana (433 €/mese); rateizzazioni: serie di 3 rate uguali (±0,02) a 18–45 giorni, serie incomplete interne al periodo = da rivedere | 0,00 € (identità) | certo / da rivedere | Lista «rate non riconosciute in serie» da confermare a mano |
| **R10b** Spesa e risparmio misurati | mesi a copertura piena di tutti i conti | entrate reali − spese per mese; medie su 12 mesi e sugli ultimi 6; confronto con i parametri `spesaMese`, `risp`, `saving` | ±10% | coerente / incoerente | «Usa il valore misurato» (D1) |
| **R11** Crediti | voce, registro, uscite verso persone, rientri | voce = Σ registro aperti; ogni riga del registro ha un movimento in uscita (A) o è marcata «dichiarata» (B); rientri = entrate dalla stessa controparte | 0,00 € | certo / incoerente | «Credito da attribuire 300 €» (FONTI §7) + collega il movimento |
| **R12** Identità patrimoniale | saldi di inizio e fine, movimenti | Δ(liquidità BP+TR) = entrate reali + spese + investimenti netti + trasferimenti interni netti. Δpatrimonio (al costo) = entrate − spese + plusvalenze realizzate + bonus; trasferimenti interni netti ≠ 0 = flussi verso conti non tracciati | 0,00 € | certo / residuo | Residuo ≠ 0 = movimento perso o doppio |
| **R13** Plausibilità | tutti | date future, duplicati (data, importo, descrizione), importi fuori scala, segni anomali (es. rimborso contato come spesa) | — | coerente / da rivedere | Coda «da rivedere» |
| **R14** Affermazioni dei report | numeri dei `.md` e dell'Excel | ogni cifra citata ricalcolata dai documenti | come la fonte | certo / incoerente / non verificabile | Marcare il report «superato» per quella cifra; il valore B scende a C |
| **R15** Valori manuali contro documenti | voci dell'app (B) e ultimo A | stima = ultimo A + flussi attesi − spesa misurata × giorni; scarto contro valore manuale | ±max(5%, 1.000 €) ogni 90 giorni | coerente / incoerente / non verificabile | Discrepanza in Fonti |
| **R16** Abbonamenti | righe «abb» | stesso esercente in ≥ 3 mesi distinti; costo mensile corrente contro 60 € del protocollo | ±5% | coerente | Elenco in C4 |

---

## 3. Applicazione ai dati reali (risultati)

### R1 Quadratura estratti: **certo**
| Estratto | Periodo | Mov. | Uscite calc. = stampate | Entrate calc. = stampate | Saldo calc. = finale |
|---|---|---|---|---|---|
| BP settembre 2025 | 30/06/25–30/09/25 | 110 | 4.116,42 = 4.116,42 | 5.390,03 = 5.390,03 | 1.578,42 = 1.578,42 |
| BP dicembre 2025 | 30/09/25–31/12/25 | 120 | 10.721,49 = 10.721,49 | 9.327,49 = 9.327,49 | 184,42 = 184,42 |
| BP marzo 2026 | 31/12/25–31/03/26 | 111 | 6.873,93 = 6.873,93 | 6.689,51 = 6.689,51 | 0,00 = 0,00 |
| BP giugno 2026 | 31/03/26–30/06/26 | 102 | 6.858,05 = 6.858,05 | 6.858,05 = 6.858,05 | 0,00 = 0,00 |
| TR movimenti | 01/12/25–17/09/26 | 212 | 10.321,76 = 10.321,76 | 22.065,69 = 22.065,69 | 11.743,93 = 11.743,93; **0 righe** con saldo progressivo errato |

### R2 Continuità e copertura: **certo** (catena), con buchi
La catena BP è continua: 1.578,42 → 1.578,42 → 184,42 → 184,42 → 0,00 → 0,00, con date contigue.

| Conto | Coperto | Buchi | Documento che servirebbe |
|---|---|---|---|
| BancoPosta | 30/06/2025 → 30/06/2026 | prima del 30/06/2025 (i report citano 6 estratti da gen 2025, in cartella ce ne sono 4); **dal 01/07/2026 a oggi** | Estratti BP marzo 2025, giugno 2025, settembre 2026; poi dicembre 2026 |
| Trade Republic | 01/12/2025 → 17/09/2026 | **dal 18/09/2026 a oggi**; nessun estratto titoli | Estratto conto TR 18/09 → oggi; rendiconto titoli/«Estratto del deposito» |
| Buste Galileo | lug 2025 → ott 2026 (+13a 2025) | nov 2026 (normale: si paga a dicembre) | — |
| CU | redditi 2025 | — | — |

### R3a Formula del netto in busta: **certo su 17 buste su 17**
Il modello è il Cedolino TS (Teamsystem), CCNL Metalmeccanica ANPIT, livello C2. Le buste sono scansioni senza testo: i 17 cedolini sono stati renderizzati e riletti a vista campo per campo (`buste.json`).

Perché «lordo − trattenute» non torna:
1. **TOTALE LORDO esclude la «SOMMA ART.1 C.4 L.207/24»** (cod. 9824). È la somma esente del cuneo fiscale: compare tra le competenze, ma non nel lordo, ed entra nel netto. Si ritrova nella CU al punto 725.
2. **ARR. ATTUALE si aggiunge** al netto. ARR. PREC. è già compreso in TOT. TRATTENUTE.
3. Le righe L.199/25 «INCREM. ASSOG. 5%» e «IMPONIBILE 5%» stanno nella colonna statistiche e **non** sono competenze. Nel netto entra solo l'«IMPOSTA SOST. 5%», tramite TOT. TRAT. IRPEF T.S.
4. A dicembre TOT. TRAT. IRPEF contiene il **conguaglio** di fine anno (135,11), non la ritenuta del mese.

```
TOT.TRATTENUTE = TOT.CONTR.SOC + TOT.TRAT.IRPEF T.S. + TOT.TRAT.IRPEF + TRAT.CORPO + ARR.PREC
NETTO BUSTA    = TOTALE LORDO + SOMMA L.207/24 − TOT.TRATTENUTE + ARR.ATTUALE
TRAT.CORPO     = trattenute nel corpo: rata add. regionale (1800) + rata add. comunale (1802) + acconto add. comunale (1173) + TRATT. VARIE esent. (208)
ARR.PREC(m)    = ARR.ATTUALE della busta precedente (ordine: … nov, 13a, dic, gen …)
```

| Busta | Totale lordo | L.207 | Contr. soc. | IRPEF T.S. | IRPEF | Trat. corpo | Arr. prec. | Trattenute calc. = stampate | Arr. att. | Netto calc. = busta | «lordo − tratt.» − netto |
|---|---|---|---|---|---|---|---|---|---|---|---|
| lug 2025 | 1.541,42 | 32,58 | 85,53 | 0 | 46,62 | 0 | 0 | 132,15 = 132,15 | 0,15 | 1.442,00 = 1.442,00 | −32,73 |
| ago 2025 | 2.024,70 | 69,70 | 201,32 | 0 | 136,43 | 0 | 0,15 | 337,90 = 337,90 | 0,50 | 1.757,00 = 1.757,00 | −70,20 |
| set 2025 | 2.458,63 | 68,06 | 201,32 | 0 | 134,69 | 0 | 0,50 | 336,51 = 336,51 | 0,82 | 2.191,00 = 2.191,00 | −68,88 |
| ott 2025 | 2.579,70 | 62,99 | 201,32 | 0 | 135,80 | 0 | 0,82 | 337,94 = 337,94 | 0,25 | 2.305,00 = 2.305,00 | −63,24 |
| nov 2025 | 2.501,84 | 65,95 | 201,32 | 0 | 155,32 | 0 | 0,25 | 356,89 = 356,89 | 0,10 | 2.211,00 = 2.211,00 | −66,05 |
| 13a 2025 | 586,54 | 25,56 | 53,95 | 0 | 122,50 | 0 | 0,10 | 176,55 = 176,55 | 0,45 | 436,00 = 436,00 | −26,01 |
| dic 2025 | 2.317,70 | 39,31 | 201,32 | 0 | 135,11 (conguaglio) | 0 | 0,45 | 336,88 = 336,88 | 0,87 | 2.021,00 = 2.021,00 | −40,18 |
| gen 2026 | 1.687,56 | 59,39 | 201,32 | 0 | 29,71 | 517,45 (500 + 17,45) | 0,87 | 749,35 = 749,35 | 0,40 | 998,00 = 998,00 | −59,79 |
| feb 2026 | 1.723,63 | 61,12 | 201,32 | 0 | 64,32 | 517,45 (500 + 17,45) | 0,40 | 783,49 = 783,49 | 0,74 | 1.002,00 = 1.002,00 | −61,86 |
| mar 2026 | 1.729,84 | 65,45 | 201,32 | 0 | 64,23 | 419,47 (400 + 19,47) | 0,74 | 685,76 = 685,76 | 0,47 | 1.110,00 = 1.110,00 | −65,92 |
| apr 2026 | 1.702,63 | 61,12 | 201,32 | 0 | 51,07 | 19,47 | 0,47 | 272,33 = 272,33 | 0,58 | 1.492,00 = 1.492,00 | −61,70 |
| mag 2026 | 1.717,70 | 62,54 | 207,79 | 0 | 50,16 | 19,47 | 0,58 | 278,00 = 278,00 | 0,76 | 1.503,00 = 1.503,00 | −63,30 |
| giu 2026 | 1.733,71 | 63,45 | 207,79 | 8,26 | 63,08 | 19,48 | 0,76 | 299,37 = 299,37 | 0,21 | 1.498,00 = 1.498,00 | −63,66 |
| lug 2026 | 1.652,10 | 61,63 | 207,79 | 8,17 | 46,16 | 19,46 | 0,21 | 281,79 = 281,79 | 0,06 | 1.432,00 = 1.432,00 | −61,69 |
| ago 2026 | 1.679,66 | 56,42 | 188,81 | 7,53 | 19,68 | 19,49 | 0,06 | 235,57 = 235,57 | 0,49 | 1.501,00 = 1.501,00 | −56,91 |
| set 2026 | 1.163,16 | 40,61 | 198,30 | 6,09 | 0,00 | 19,46 | 0,49 | 224,34 = 224,34 | 0,57 | 980,00 = 980,00 | −41,18 |
| ott 2026 | 1.438,66 | 55,58 | 139,56 | 7,21 | 10,11 | 19,49 | 0,57 | 176,94 = 176,94 | 0,70 | 1.318,00 = 1.318,00 | −56,28 |

Risultati:
- (a) e (b) tornano al centesimo su 17 buste su 17.
- (c) la catena degli arrotondamenti è continua su 16 passaggi su 16.
- Lo scarto del controllo ingenuo è sempre uguale a −(L.207 + arr. attuale): per esempio lug 2025 −(32,58 + 0,15) = −32,73 e ott 2026 −(55,58 + 0,70) = −56,28. Non è un errore delle buste, è la formula sbagliata in RICONCILIAZIONE §3: va sostituita con R3a.

Dati minimi da estrarre per ogni busta: i 10 campi della tabella, più imponibile IRPEF e progressivi per R3.

### R3 Buste, progressivi e CU 2026: **certo**
I valori CU sono stampati come grafica alle pagine 2 e 4.

| Controllo | Calcolato | Documento | Esito |
|---|---|---|---|
| Netto secondo R3a | 17 su 17 identici | — | certo |
| Progressivo imponibile IRPEF lug → dic 2025 | 458,89 → 1.773,99 → 3.058,22 → 4.370,56 → 5.744,48 → 6.277,07 → 7.586,45 | uguale in ogni busta | certo |
| Σ imponibile IRPEF = CU punto 1 | 7.586,45 | 7.586,45 | certo |
| Σ IRPEF mensile (731,36) + conguaglio dicembre 135,11 = CU punto 21 | 866,47 | 866,47 | certo |
| CU 361 − 374 = 375 | 1.744,88 − 878,41 = 866,47 | 866,47 | certo |
| Σ «Somma art.1 c.4 L.207/24» = CU punto 725 | 364,15 | 364,15 | certo |
| IRPEF + add. regionale + add. comunale = progressivo «IRPEF pagata» di dicembre | 1.058,41 | 1.058,41 | certo |
| Addizionale regionale CU ÷ 11 rate | 11,93 | 11,93 in busta (cod. 1800) | certo |
| Addizionale comunale saldo ÷ 11 rate | 5,52 | 5,52 (cod. 1802) | certo |
| Acconto addizionale comunale ÷ 9 rate (mar–nov) | 2,02 | 2,02/2,03 (cod. 1173) | certo |

Cosa emerge:
- **«TRAT. CORPO» di gen 2026 = 500,00 (cod. 208 «TRATT. VARIE esent.») + 11,93 + 5,52.** Mar 2026 = 400,00 + 11,93 + 5,52 + 2,02. Da aprile la «TRAT. CORPO» (19,47 €) è **solo addizionali**. Feb 2026 = 500,00 + 17,45. La decurtazione effettiva è quindi 500 + 500 + 400 = **1.400 €**, non 1.454,37 € come dice RICONCILIAZIONE §2 punto 2.
- I netti Galileo 2025 (12.363,00 €) contengono **5.335,00 € di voci non imponibili**: trasferte Italia, rimborsi chilometrici e rimborsi spese documentate, pari al 43%. Il «recupero» del 2025 è passato da qui.
- Retribuzione giornaliera 2026: 61,22 € in ott 2026 contro 54,14 € in gen 2026. Aumento contrattuale da verificare sulle buste di mezzo.

### R4 Busta ↔ accredito: 12 **certo**, 5 **non verificabili**
| Competenza | Netto busta | Accredito BP | Esito |
|---|---|---|---|
| lug 25 … mag 26 (12 righe, 13a compresa) | 1.442 … 1.503 | stessa cifra, causale «STIP. MESE AA» | **certo** (12/12) |
| giu 2026 | 1.498,00 | — | **non verificabile**: la finestra (lug 2026) non è coperta. RICONCILIAZIONE la segna «busta senza accredito»: **va corretto** |
| lug 2026 | 1.432,00 | (report: 11/08 1.432) | non verificabile su BP. **Indizio coerente**: l'11/08 arriva su TR un bonifico BP→TR di 1.432,00 lo stesso giorno |
| ago 2026 | 1.501,00 | (report: 18/09 1.501) | non verificabile: è dopo l'estratto TR |
| set 2026 | 980,00 | — | non verificabile |
| ott 2026 | 1.318,00 | — | non verificabile |

Nessun accredito Galileo è senza busta. Le 5 righe DA.DIF (feb–giu 2025) dei report sono **fuori dal periodo in cartella** (fonte B).

### R4b Indizi su lug–set 2026: **coerente (indiretto)**
| Mese | BP→TR (visto su TR) | TR→BP | Nota |
|---|---|---|---|
| lug 2026 | 1.908,87 (01/07 301,04 · 15/07 1.307,76 · 17/07 200 + 100,07) | 362,03 | Saldo BP al 30/06 = 0. Entrate BP note: 351,04 + 200 (dichiarati) + 362,03. **Mancano almeno 995,80 €** di entrate BP → compatibile con un accredito della busta di giugno (1.498 €) a metà luglio |
| ago 2026 | 2.110,60 (con 1.432,00 l'11/08) | 525,00 | coerente con lo stipendio di luglio |
| set 2026 (fino al 17) | 417,84 (351,04 INVCIV l'01/09) | 186,97 | — |

### R4c Giorno dell'accredito: **coerente**
I giorni osservati sono 8, 10, 11, 11, 13, 13, 14, 14, 15, 16, 17. In 2 casi su 11 l'accredito arriva **dopo il 15**, quindi l'avviso B3 «non arrivato entro il 15» darebbe un falso allarme nel 18% dei mesi. Proposta: soglia al **18**.

### R5 INVCIV: **certo**
- 12 accrediti in 12 mesi coperti (giorno 1–3);
- 346,33 € × 5 (lug–nov 2025), poi 692,66 € a dic 2025 (rata + 13a = 2 × 346,33);
- 351,04 € × 6 (gen–giu 2026), +1,36%.
- `invciv: 351.04` nell'app: **certo**.
- Excel ISTRUZIONI 350,71: **incoerente**, non compare su nessun estratto.
- 13a attesa a dic 2026: 702,08 € (non ancora verificabile).

### R6 Trasferimenti BP ↔ TR: **certo**, con 2 orfani spiegati
| Voce | Valore |
|---|---|
| Coppie abbinate (stesso importo, ±3 gg; quasi tutte lo stesso giorno) | 37 |
| BP → TR | **13.676,10 €** (= Spese Combinate: **certo**) |
| TR → BP | 1.582,13 € |
| Uscite BP verso sé stesso senza gemello su TR | 0 |
| Uscite TR senza gemello su BP (02/02/2026: −100, −50) | vanno all'IBAN **IT02N 36081…**, un altro conto personale non censito. In tutto il periodo TR: 235,97 € |
| Movimenti TR dopo il 30/06 (BP non coperto) | 24: +4.437,31 / −1.074,00, non verificabili su BP |

**R6b. La tabella «Risparmio reale trasferito» (Analisi Estratti Conto) è incoerente**: il totale è 12.849,98 € contro 13.676,10 € (−826,12 €).

| Mese | Report | Estratti | Differenza |
|---|---|---|---|
| dic 2025 | 4.900,00 | 5.200,00 | +300,00 (manca «Io stesso sono» 300 del 23/12) |
| gen 2026 | 303,21 | 1.603,38 | +1.300,17 (manca «Versamento» del 16/01) |
| feb 2026 | 1.149,97 | 1.245,12 | +95,15 |
| mar 2026 | 2.293,52 | 1.314,23 | −979,29 |
| apr 2026 | 1.035,00 | 1.035,00 | 0 |
| mag 2026 | 1.037,75 | 1.098,72 | +60,97 |
| giu 2026 | 2.130,53 | 2.179,65 | +49,12 |

Il commento «gennaio 303 € molto sotto il target» del report è sbagliato: a gennaio sono stati trasferiti 1.603,38 €.

**R6c. Libretto salvadanaio: non verificabile.** Da lug 2025 a giu 2026 sono stati versati 997,37 € e ne sono rientrati 1.628,92 €. Il libretto esisteva già prima e il suo saldo non è documentato.

### R7 Liquidità TR: **certo**, e la doppia somma nei report è **incoerente**
- Al 17/09 il saldo del conto è 11.743,93 €, cioè fiduciario HSBC 5.000,00 + fondo monetario 6.743,93.
- Su 23 giorni con movimenti del fondo monetario, in 21 «5.000 + fondo cumulato» coincide al centesimo con il saldo del conto del giorno prima. Esempio: 05/08 acquisto di 6.077,93 + 5.000 = 11.077,93 = saldo del 04/08.
- L'acquisto del fondo **non** compare tra i movimenti del conto: è uno spostamento interno, non un'uscita.

| Report | Dichiarato | Corretto | Differenza |
|---|---|---|---|
| Conto Trade Republic.md: «patrimonio liquido TR 23.487,86» | 23.487,86 | 11.743,93 | **+11.743,93** |
| Proiezioni 2026-2030.md: «patrimonio attuale 24.969,86» (base della proiezione) | 24.969,86 | 13.225,93 (+ titoli, + cassa) | +11.743,93. La proiezione 2030 va rifatta |
| Conto TR.md: «circa 24.989 dopo il 18/09», «la realtà supera la proiezione» | — | — | la conclusione non regge |

### R8 Interessi: **incoerente** con il 2,5% (app) e con il 3,2% (Excel)
| Mese di maturazione | Interessi | Saldo medio | Giorni | Tasso netto implicito | Lordo (÷0,74) |
|---|---|---|---|---|---|
| dic 2025 | 2,82 | 2.245,16 | 31 | 1,479% | 2,00% |
| gen 2026 | 5,68 | 4.515,69 | 31 | 1,481% | 2,00% |
| feb 2026 | 6,43 | 5.664,29 | 28 | 1,480% | 2,00% |
| mar 2026 | 7,61 | 6.054,29 | 31 | 1,480% | 2,00% |
| apr 2026 | 8,87 | 7.286,09 | 30 | 1,481% | 2,00% |
| mag 2026 | 12,10 | 9.622,80 | 31 | 1,481% | 2,00% |
| giu 2026 | 13,11 | 10.168,81 | 30 | 1,569% | 2,12% |
| lug 2026 | 15,44 | 10.924,65 | 31 | 1,664% | 2,25% |
| ago 2026 | 16,74 | 11.839,52 | 31 | 1,665% | 2,25% |

- Totale incassato: 88,80 €, uguale al report (**certo**).
- La costanza al millesimo (1,480–1,481%) indica che l'importo accreditato è **già netto della ritenuta del 26%** su un lordo del 2,00%. Il tasso sale al 2,25% da luglio, con giugno a metà mese.
- Sui saldi gen–ago: con il 2,5% lordo l'app stimerebbe circa 102 € netti (+19%) contro 85,98 € incassati; con il 3,2% dell'Excel circa 131 € (+52%).
- **Azione:** portare `d4.rate` a 2,25 e trattare l'accredito come netto. Il rendimento della proiezione Excel (3,2%) va rivisto.

### R9 Investimenti e PAC
| ISIN | Acquisti | Investito | Vendite | Incassato | Quote al 17/09 | Esito |
|---|---|---|---|---|---|---|
| IE00B53SZB19 Nasdaq-100 | 26 | 753,77 | 1 (20/04) | 730,15 | **0,035532** | certo |
| IE00B4L5Y983 MSCI World | 4 | 2.130,00 | 2 | 2.194,68 | 0 | certo |
| IE00BKM4GZ66 EM IMI | 3 | 185,00 | 1 | 191,91 | 0 | certo |
| IE00BF4RFH31 World Small Cap | 3 | 185,00 | 1 | 190,41 | 0 | certo |
| US0378331005 Apple | 1 (bonus) | 50,20 | 1 (12/05) | 53,24 | 0 | certo |
| US5949181045 Microsoft | 1 (bonus) | 49,09 | 0 | — | **0,1209** | certo |

- **Vendita del 20/04:** incasso 3.307,15 € (= report, certo). Plusvalenza realizzata circa +105 € sugli ETF e +3,04 € su Apple.
- **Nasdaq dopo la vendita:** 19 micro-piani per 51,86 € e 0,035532 quote, prezzo medio 1.459,53 €.
- **Piano e app:** pregresso 630,40 €, 0,4383 quote, PMC 1.438. App: 598,58 € (−34,83 €, quindi costo 633,41 €).
- **Non verificabile:** mancano 0,4028 quote e circa 578,54 € di acquisti dopo il 17/09. Tra le cifre dichiarate c'è coerenza interna: 598,58 ÷ 0,4383 = 1.365,69 €/quota, 579,22 ÷ 0,4383 = 1.321,5 (prezzo del piano). Il costo dell'app (633,41) differisce dal pregresso del piano (630,40) di 3,01 €.
- **Microsoft:** 53,92 ÷ 0,1209 = 446 €/azione, coerente (livello C finché non c'è un prezzo ufficiale).
- **Esecuzioni PAC:** 18 delle esecuzioni sono il giorno 16. Le altre sono arrotondamenti o micro-piani (giorni 2, 9, 23…). I mesi dic–mar seguono gli importi del vecchio piano (dic 350/750; gen–feb 50/190/30/30; mar 250/1.000/125/125). Il nuovo piano parte il 16/12/2026: R9 diventerà verificabile con il prossimo estratto.
- **Conto TR.md** chiama «investito dic–mar» 3.253,77 €, ma è il totale PAC fino al 17/09. Dic–mar vale 3.200,00 €.

### R10 Spese: identità **certo**, contante e rate da rivedere
| Estratto | Uscite | − trasferimenti | − investimenti | = Σ categorie di spesa | Residuo |
|---|---|---|---|---|---|
| BP lug 25–giu 26 | 28.569,89 | 14.683,47 | 0 | 13.886,42 | 0,00 |
| TR dic 25–set 26 | 10.321,76 | 2.806,13 | 3.353,06 | 4.162,57 | 0,00 |

**Contante.** Nel periodo documentato (BP lug 2025–giu 2026 e TR fino al 17/09) ci sono 11 prelievi per 2.490 €, compresi i 3 «L GO RUFFA 3» e Cashzone su TR, circa 172 €/mese. È ben sotto il limite di 433 €/mese (100 €/settimana). I prelievi però sono concentrati: 8 settimane su 10 con prelievi superano 100 €, con punte di 600 € in una settimana. Il limite «per settimana» non è il modo in cui l'utente preleva.

**Il protocollo dice 440 €/mese in contanti, ma nel 2026 risultano 850 € prelevati in tutto.** La cassa cresce da 8.500 € (Excel, inizio 2026) a 9.100 € (app), quindi nel 2026 sono stati spesi in contanti al massimo 250 €. Le «spese vive 655,36 €/mese» sono un parametro, non una misura.

I 6.750 € di prelievi BP del report (gen 2025–giu 2026) sono verificabili solo per 1.690 €. Gli altri 5.060 € cadono in gen–giu 2025: manca l'estratto.

**Rateizzazioni.**
- Documentati: 33 addebiti «PAGA IN 3 RATE» per 3.245,76 € (lug 2025–set 2026). L'app indica 4.935,01 € su gen 2025–set 2026: i 1.689,25 € di gen–giu 2025 non sono verificabili.
- Serie riconosciute: 23, di cui solo **4 complete 3/3**. 8 sono incomplete perché tagliate dai bordi del periodo; **11 incomplete stanno dentro il periodo** (es. 300,00 il 16/09/2025, 191,03 il 17/10/2025, 65,97 il 23/04 e il 24/04/2026). Il riconoscimento per importo uguale non basta: servono l'export PayPal o una conferma manuale.

**R10b. Spesa e risparmio misurati: certo sui conti documentati, incoerente con l'app.** Da lug 2025 a giu 2026 la copertura è piena, perché TR è nato il 01/12/2025 con saldo 0.

| Periodo | Spese/mese | Entrate − spese/mese |
|---|---|---|
| 12 mesi (lug 25–giu 26) | **1.337,69** | 774,41 |
| lug–nov 2025 | 1.635,09 | 507,67 |
| dic 2025–giu 2026 | **1.125,27** | **964,94** |
| App/report | 1.701,54 | 1.192 (risp), 1.300 (simulatore) |

Le spese includono prelievi (a volte finiti in cassa), prestiti (300 € Caparrotta a maggio) e AMEVISTA. Restano fuori il libretto e il conto IT02N.

### R11 Crediti: **incoerente**
| Fonte | Importo |
|---|---|
| Voce dell'app | 600 € |
| Registro crediti | 300 € (D. Caparrotta, mag 2026) |
| Uscite sugli estratti | 01/05/2026 −150 e 14/05/2026 −150 (bonifici **BP** «A Domenico Caparrotta»), più 30/01/2026 −50 PayPal «*dcaparrotta6» (categoria «altro») |
| Rientri dalla stessa controparte | 0 (BP fino al 30/06, TR fino al 17/09) |

I 300 € in più della voce non hanno alcun movimento. Il PayPal da 50 € può essere un altro credito o una spesa: va chiesto all'utente.

Le entrate «dichiarate a voce», 200 € (D. Vecchio, 07/07) e 300 € (P. A. Vecchio, 30/08), **non sono su TR**: se sono arrivate, sono su BP lug–set, che manca.

### R12 Identità patrimoniale: **certo** (chiude al centesimo), ma rivela flussi verso conti non tracciati
| Periodo | Liquidità BP+TR inizio → fine | Δ | Entrate reali | Spese | Investimenti netti | Interni netti | Residuo |
|---|---|---|---|---|---|---|---|
| 30/11/2025 → 30/06/2026 | 3.044,72 → 10.218,32 | +7.173,60 | +14.631,46 | −7.876,87 | +149,01 | +270,00 | 0,00 |
| 30/06/2025 → 30/06/2026 | 304,81 → 10.218,32 | +9.913,51 | +25.345,29 | −16.052,34 | +149,01 | +471,55 | 0,00 |

«Interni netti» positivo vuol dire che è entrato denaro da conti fuori dall'app: rientri dal libretto salvadanaio meno le uscite verso IT02N.

Patrimonio documentato al costo, da dic a giu: +7.173,60 € di liquidità + 60,47 € di titoli rimasti (Nasdaq 11,38 + Microsoft 49,09), cioè circa **1.033 €/mese**.

Il report Spese Combinate scrive «13.400 € (fine 2025) → 22.411,94 € (attuale) = +9.011,94 € in ~9 mesi». Ma 22.411,94 è la **proiezione Excel di fine 2026** (Saldo TR 13.911,94 + cassa 8.500), non un valore misurato: **incoerente**.

### R13 Plausibilità: **coerente**
- 1 coppia identica: 10/12/2025, due PayPal BETFLAG da −10 €. Hanno id distinti nel PDF: plausibili due giocate, da confermare.
- Nessuna data futura.
- Importi ≥ 1.000 € fuori dai trasferimenti: solo la vendita World (2.185,38) e il PAC di marzo (1.000).
- Segno anomalo trovato nel report: **AMEVISTA 153,24 € è un accredito** (rimborso dell'11/06), non un «secondo addebito». Il netto è 276,20 €.

### R14 Affermazioni dei report e dell'Excel
| Affermazione | Dichiarato | Ricalcolato | Esito |
|---|---|---|---|
| Spese Combinate: BP→TR 13.676,10 «su entrambi i lati» | 13.676,10 | 13.676,10 | certo |
| Conto TR.md: interessi 88,80 € | 88,80 | 88,80 | certo |
| Conto TR.md: vendita del 20/04, incasso 3.307,15 | 3.307,15 | 3.307,15 | certo |
| Conto TR.md: BP→TR 18.113,41 in / 2.570,16 out | 18.113,41 / 2.570,16 | 18.113,41 / 2.570,16 verso BP + 235,97 verso IT02N | certo (manca il conto IT02N) |
| Conto TR.md: patrimonio liquido 23.487,86 | 23.487,86 | 11.743,93 | **incoerente** |
| Proiezioni: patrimonio attuale 24.969,86 | 24.969,86 | 13.225,93 + titoli | **incoerente** |
| Analisi Estratti: risparmio trasferito 12.849,98 | 12.849,98 | 13.676,10 | **incoerente** |
| Analisi Estratti: «giugno lavorato in nero» | — | busta regolare di 1.498 €, estratto di luglio assente, indizio di 995,80 € entrati su BP a luglio | **non verificabile, indizio contrario** |
| Conto TR.md: 300 € a Caparrotta partiti da TR | TR | BP | **incoerente** |
| Conto TR.md: AMEVISTA, due addebiti | −429,44, −153,24 | −429,44, **+153,24** | **incoerente** |
| Spese Combinate: crescita patrimonio 13.400 → 22.411,94 | misurata | proiezione Excel | **incoerente** |
| Spese Combinate: spesa BP 22.975,74 (tabella) contro 23.250,41 («verifica bancaria») | due cifre nello stesso report | differenza 274,67, non spiegata dai documenti | **incoerente interno** |
| Excel 2025 COMPETENZE: totale incassato | 16.492 (tabella) | 17.792 (registro date) | **incoerente interno** (−1.300) |
| Excel ISTRUZIONI: INVCIV 350,71; tasso TR 3,2% | 350,71 / 3,2% | 351,04 / 2,00→2,25% | **incoerente** |
| RICONCILIAZIONE §2: giugno «busta senza accredito»; decurtazione 1.454,37 €; «trattenuta fissa 19,47» | — | non verificabile; 1.400 € + addizionali; addizionali CU | **da correggere** |

### R15 Valori dell'app (26/11/2026) contro documenti
| Voce | App (B) | Ultimo A | Verifica | Esito |
|---|---|---|---|---|
| Conto TR | 13.930,00 | 11.743,93 (17/09) | Stima = 11.743,93 + entrate attese 4.501,08 (1.501 + 980 + 1.318 + 2×351,04) + interessi circa 34 − spesa 70 gg × 1.125,27 €/mese − acquisti Nasdaq 578,54 = **13.110,81**. Scarto **+819,19** | coerente (tolleranza ±1.000) |
| Nasdaq | 598,58 | 0,035532 quote, 51,86 € | 578,54 € di acquisti e 0,4028 quote dopo il 17/09 non documentati | non verificabile |
| Microsoft | 53,92 | 0,1209 quote | prezzo implicito 446 € | coerente (C) |
| Crediti | 600 | — | registro 300, movimenti 350, rientri 0 | incoerente |
| Cassa | 9.100 | — | Excel 8.500 a inizio 2026; prelievi 2026 = 850 € | non verificabile; compatibile |
| **Totale** | **24.282,50** | — | — | — |

### R16 Abbonamenti: **coerente**
| Abbonamento | Addebiti | Periodo | Ultimo importo | Totale |
|---|---|---|---|---|
| Spotify | 12 | ago 25–set 26 | 20,99 | 248,88 (rientrati 10,50 € di quote condivise) |
| Aruba | 6 | lug 25–mag 26 | 5,08 | 106,54 |
| Claude.ai | 4 | lug 25–mar 26 | 21,96 | 87,84 |
| OpenAI ChatGPT | 4 | ago 25–mag 26 | 23,00 | 79,68 |

Costo mensile corrente circa 49 €, sotto i 60 € del protocollo: coerente.

### Documenti che sbloccherebbero più verifiche
1. **Estratto BancoPosta lug–set 2026.** Risolve R4 giu/lug/ago, l'origine dei 995,80 € di luglio, le entrate dichiarate da 200 e 300 € e il bonifico da 1.501 € del 18/09.
2. **Estratto Trade Republic dal 18/09 a oggi**, più il rendiconto titoli. Risolvono il conto TR 13.930 € (B → A), le quote Nasdaq (0,4383?), il tasso di ott–nov e le prime esecuzioni del nuovo piano.
3. **Estratto BP ott–dic 2026** (a gennaio): stipendi di set e ott (980 e 1.318 €), INVCIV 13a 702,08 €.
4. Saldo del libretto salvadanaio e del conto IT02N… (anche solo uno screenshot datato, livello B).

---

## 4. Piano di implementazione nell'app: `Verify`

### 4.1 Modello
Ogni regola è un oggetto registrato:
```js
Verify.register({
  id:'R8', nome:'Tasso interessi TR', dati:['d4.rate','IMP.movs(tr,inter)'],
  quando:['import:tr','open'], tolleranza:{punti:0.10},
  run(ctx) → [{id:'R8:2026-08', esito:'certo'|'coerente'|'incoerente'|'nonverif',
               voce:'tr'|'invciv'|null, mese:'2026-08', atteso, trovato, diff,
               fonti:[obsId|docId...], msg, azione:{t:'Aggiorna tasso a 2,25%', route:'#fonti-interessi', act:'d4rate', v:2.25},
               manca:'Estratto TR dal 18/09/2026'}]
})
```
- `Verify.run({scope})` esegue le regole del perimetro: `'all'`, `'import:bp'`, `'import:tr'`, `'busta'`, `'manuale:<voceId>'`, `'open'`. Restituisce gli esiti e li salva in `S.verify = {ts, esiti:{[id]:esito}}`.
- Le regole sono **pure** (niente DOM): leggono IMP, S.obs, S.cred, D e PLAN. Così lo stesso codice si estrae nel test Node come il blocco BP-CORE: blocco `/*<VERIFY-CORE>*/ … /*</VERIFY-CORE>*/`, con test `test_verify.js` sugli estratti reali.
- `Verify.byVoce(voceId)`, `Verify.byMese(k)`, `Verify.byDoc(docId)` sono viste filtrate per chip, Fonti e Documenti.

### 4.2 Quando gira
| Evento | Regole |
|---|---|
| Dopo l'import di un estratto BP | R1 (blocca se KO), R2, R4, R4b, R4c, R5, R6, R10, R10b, R11, R12, R13, R14, R15 |
| Dopo l'import di un estratto TR | R1 (incluso il saldo riga per riga), R2, R6, R7, R8, R9, R10, R11, R12, R13, R15 |
| Dopo la lettura di una busta, prima della conferma | R3a (blocca la conferma se non torna) |
| Dopo la conferma di una busta | R3, R4, R14 (righe sugli stipendi) |
| All'import della CU | R3 (progressivi di dicembre e rate delle addizionali dell'anno dopo) |
| Inserimento di un valore manuale (`Src.observe` livello B) | R15 sulla voce, R7 (blocca la somma fiduciario/fondo come nuove voci), R11 se la voce è Crediti |
| All'apertura (al massimo 1 volta al giorno, o se `S.verify.ts` è più vecchio dell'ultimo import) | tutte, in modo incrementale: si ricalcolano solo le regole i cui input hanno cambiato hash |
| Il giorno 17 di ogni mese | R9 (esecuzione PAC del 16 presente sull'ultimo estratto?) |

### 4.3 Dove si vede l'esito
- **Chip di fonte** (FONTI.md §6). Il livello può diventare **Certo** (✓✓, se una regola lo conferma con due fonti) oppure portare un segno d'esito: ⚠ incoerente, ? non verificabile. Il tooltip mostra le regole che toccano quel numero: «R8: tasso reale 2,25%, non 2,5%».
- **Vista «Verifiche»** = segmento di `#fonti`: route `#fonti-verifiche`, e `#fonti-verifiche-R8` per la singola regola.
  - Testata: «41 controlli · 28 certi · 6 coerenti · 5 incoerenti · 2 non verificabili», con barra a 4 colori.
  - Elenco raggruppato per esito. Ogni riga ha: regola, dato, atteso / trovato / differenza, documenti sorgente (aprono `#documenti`) e azione in un tocco («Aggiorna tasso», «Collega movimento», «Importa estratto lug–set 2026»).
  - Filtro per voce e per mese.
- **Documenti** (`#documenti`): nell'archivio ogni estratto mostra il badge R1 «quadrato al centesimo». La sezione «Copertura» (R2) mostra una linea temporale per conto con i buchi in rosso, e ogni buco ha «Importa ›».
- **Avvisi** (`Alert.register('verify', …)`): un avviso per ogni esito `incoerente` con impatto ≥ 50 € o ≥ 0,1 punti, e uno solo per ogni documento mancante. Livelli: `ko` per incoerente su un valore del patrimonio, `wa` per incoerente altrove o per indizio, `mu` per non verificabile. Owner: `fonti` (patrimonio), `entrate` (stipendi, INVCIV, spese), `investimenti` (R9).
- **Report** (`Report.build`): nuova sezione `ver`, «Verifiche e limiti dei dati», con le stesse righe. Ogni cifra del report porta l'esito accanto al livello.

### 4.4 Effetto sul livello del dato (integrazione con FONTI)
| Esito della regola sull'osservazione | Effetto |
|---|---|
| certo (due fonti indipendenti coincidono) | livello **Certo** (sopra A) |
| coerente | livello invariato; il chip mostra ✓ |
| incoerente su un'osservazione A | resta A, ma con avviso `disc` e chip ⚠. Il valore corrente non cambia: un documento quadrato non si declassa per colpa di un dato B |
| incoerente su un'osservazione B o C | **scende di un livello** (B → C, C → «da rivedere»). Il valore corrente passa all'osservazione coerente più recente se esiste, altrimenti resta con ⚠. Esempi: crediti 600 (B) → C finché non si attribuiscono i 300 €; tasso 2,5% (B) → C, con il valore misurato 2,25% proposto |
| incoerente su un dato di report (B) | l'osservazione da report diventa C con la nota «superata da R7/R14»; il report compare in «Report da aggiornare» |
| non verificabile | livello invariato, nota «manca X», e la voce conta come «scoperta» nell'indice di affidabilità |

Un'osservazione declassata torna al livello originale solo se la regola, rieseguita, dà certo o coerente, oppure se l'utente la conferma con «Confermo questo valore». In quel caso si registra `ack:{regola, data}` e la regola non riapre l'avviso finché i dati in ingresso non cambiano.

### 4.5 Criteri di accettazione (testabili)
1. `test_verify.js` sui PDF reali:
   - R1: 5/5 estratti quadrano, 0 righe di saldo TR errate;
   - R2: catena BP continua, 2 buchi segnalati (prima del 30/06/2025 e dal 01/07/2026), più TR dopo il 17/09;
   - R6: 37 coppie, 13.676,10 / 1.582,13; 2 orfani TR (02/02/2026 −100, −50) con IBAN diverso da BP;
   - R7: fiduciario + fondo = 11.743,93; 21 giorni su 23 quadrano con il saldo del giorno prima;
   - R8: tasso lordo implicito 2,00 ± 0,01% in dic–mag e 2,25 ± 0,01% in lug–ago;
   - R9: Nasdaq 0,035532 quote al 17/09, investito dopo la vendita 51,86 €; Microsoft 0,1209;
   - R10: identità con residuo 0,00 per BP e per TR;
   - R12: residuo 0,00 su 30/11/2025 → 30/06/2026 con Δ 7.173,60;
   - R3a (con i dati di `buste.json`): 17/17 buste con trattenute e netto al centesimo, catena degli arrotondamenti 16/16. Una busta con un campo alterato di 0,01 € dà «incoerente» e resta al livello C.
2. Con i dati di partenza dell'app (senza import), la vista Verifiche mostra almeno:
   - **incoerente**: crediti 600/300, tasso 2,5% contro 2,25%, spesa 1.701,54 contro 1.337,69, risparmio 1.192 contro 964,94;
   - **non verificabile**: Nasdaq 598,58 (quote 0,0355 contro 0,4383), busta di giugno 2026, stipendi lug–ott 2026.
   Il numero sulla campanella, il titolo di `#avvisi` e la testata di Verifiche coincidono.
3. Dopo «Aggiorna tasso a 2,25%», R8 diventa coerente, l'avviso sparisce e la stima degli interessi in Fonti cambia (circa 22 €/mese netti su 13.930 €).
4. Inserire «Conto TR = 23.487,86» come somma di conto, fondo e fiduciario fa scattare R7 incoerente, con il messaggio «fondo monetario e fiduciario sono già nel saldo».
5. Importare l'estratto BP lug–set 2026: R4 giu 2026 passa da «non verificabile» a uno tra certo / busta senza accredito / differenza, e R4b si chiude. Nessun esito «busta senza accredito» compare mai per un mese non coperto (test con l'estratto giugno 2026 come ultimo).
6. Un esito incoerente su un'osservazione B la declassa a C. Il totale in Panoramica non cambia (24.282,50 €), cambia solo la barra di affidabilità. «Confermo» la riporta a B con `ack`, e l'avviso non riappare al riavvio.
7. Prestazioni: `Verify.run('all')` con 655 movimenti in meno di 50 ms (`performance.now` nel test). Le regole sono pure: nessun accesso al DOM (grep su `document.` nel blocco VERIFY-CORE = 0).
8. Nessun dato sensibile negli esiti. Negli esiti salvati in `S.verify` gli IBAN compaiono solo mascherati (`IT02N…`): il test grep non trova `IT\d{2}[A-Z]\d{10,}` nel JSON esportato.

### 4.6 Ordine di lavoro consigliato
1. VERIFY-CORE con R1, R2, R6, R7, R8 e R10 (dipendono solo dai movimenti già importati) e test Node.
2. Esiti nel chip e vista `#fonti-verifiche`. Produttore `verify` negli Avvisi.
3. R3, R4, R4b, R5 (busta, CU, INVCIV), con il calendario di copertura in Documenti.
4. R9, R11, R15 con il declassamento dei livelli (richiede `S.obs` di FONTI).
5. R14 sui report: cifre dei report come osservazioni B con `doc`, superate dalle regole.
