# Changelog — Le mie finanze

## v11 — 29/11/2026 · Refactoring a moduli (ARCHITETTURA.md, adattato alla v10)

Backup della versione precedente: `index.v10.html`. La mappa delle feature e la checklist «nessuna sovrapposizione» sono in `MAPPA_FEATURES.md`.

### Navigazione e router
- **Un solo registro di route** (`ROUTES`) e **una sola funzione** `go(route, ctx)`, che implementa la tabella dei collegamenti di §5. Hash solo `[a-z0-9-]` e nessun nome riservato (`#impostazioni`, mai `#settings`). Lo stato iniziale viene da `location.hash`; `hashchange`, Indietro e Avanti funzionano. Le route di sezione mettono il focus sulla sezione (`#pac-rata-3` va su `#pd-3`, `#fonti-tr-aggiorna` sul campo valore). `fin3_tab` viene letto una sola volta per la migrazione e poi rimosso, insieme a `fin3_tg`.
- **Barra in basso con 4 voci**: Panoramica, Entrate e spese, Investimenti (Mercati e PAC uniti in due segmenti), Obiettivi. Al centro il pulsante **Aggiungi** apre un foglio d'azioni: Importa documento, Aggiorna un valore, Segna rata PAC, Registra extra del trigger, Registra un credito, Aggiorna prezzi.
- **Menu dall'avatar**: Documenti, Fonti, Avvisi (con conteggio), Chiedi ai tuoi dati, Impostazioni, più lo stato delle automazioni e la scorciatoia Aspetto.
- **Strumenti e Profilo sciolti**. Il mese va in Entrate e spese (giorno di paga, ferie, abbonamenti, contante) e in Avvisi. Fondo auto e risparmio misurato vanno in Obiettivi. Crediti, interessi e anagrafica delle voci vanno in Fonti. Nuovi PDF, report e dati vanno in Documenti. La chat va in `#chat`. Ogni vista con sezioni ha l'indice «In questa pagina».

### Proprietari unici
- **Avvisi**: `Alert.list()` con produttori registrati dai moduli (Entrate, Investimenti, Obiettivi, Documenti, Fonti). Lo leggono campanella, Da fare (i primi 4), banner (`Alert.banner`, solo nella vista proprietaria), pallini della nav, vista `#avvisi`, notifiche desktop (`Alert.deliver`, una per tipo al mese in `S.alertSent`, migrato da `ntfSent`/`notified`/`reminded`) e barra dei menu. Il promemoria del 15 entra nell'elenco. `salaryLate()` ha una sola chiamata; il calcolo inline delle rateizzazioni in Entrate è stato rimosso.
- **Impostazioni**: un solo pannello (`#cfg`) con 7 passi, nuovo il passo Aspetto. Ogni passo ha la sua route. C'è un solo percorso per i permessi (`requestPermissions`). Ticker, ISIN, chiave, cartella e notifiche non sono più duplicati altrove.
- **Fonti**: proprietario dei valori, dell'anagrafica delle voci (il campo libero del valore sparisce: si usa «Aggiorna valore»), delle quote (in Mercati sono in sola lettura, con collegamento), del registro crediti e degli interessi.
- **Documenti**: un solo ingresso di importazione (`docImport` + `docDetect`, che riconosce il tipo dal percorso, dal testo o dal nome) che segna sempre il registro. Una sola scansione della cartella (`scanDocs`; `listDocs` e `A.docs` eliminati) e un solo criterio «già importato» (`docStatus`). La revisione della busta avviene in Documenti, senza cambiare vista. Ci sono anche l'archivio di estratti e buste, la cartella Finanza e il salvataggio dei dati con **una sola privacy degli export** (`S.exportPriv`, esclusa per default, condivisa da «Salva nell'app» e report).
- **Report**: un solo motore (`rpModel(rpOpts())`) con tre modalità: mensile, completo e stato automatico «Stato app finanze.md». C'è un solo avviso ⚠️ (`RP_W`) e una sola legenda delle fonti, quella del registro (`srcDesc`). `e1Md`, `e1Save`, `e1Free`, `reportMd` e `RPS` sono stati eliminati. Nuova sezione «Giorno di paga».

### Logica non più duplicata
- `goalStatus()` sostituisce la logica copiata in `goalsHtml` e `rpGoalsCalc`.
- Fondo auto in un solo pannello (inclusione, importo, data, voci). `carFund()` rispetta `carOn`: con l'auto esclusa non chiede accantonamenti e il report lo dice.
- Risparmio misurato in un solo pannello, con un solo «Usa il valore misurato». Ferie in un solo box. «Registra +200» compare una volta sola, nel PAC, insieme al parametro del budget opportunistico. La voce c8 della checklist del PAC va in Obiettivi › emergenza.
- Corretto un errore latente della v10: `hasF` non era definito negli elenchi «Nella cartella Finanza» di estratti BP e TR nell'app desktop.

### Persistenza
- Stati v3–v10 migrati senza perdite. Nuovi campi `alertSent` ed `exportPriv`; `notified`, `reminded` e `ntfSent` vengono convertiti.
- Lo stato reale `/tmp/st.json` (v3), incorporato nello `<script id="state">` di una copia di prova, dà un totale di 24.282,50 €. `index.html` resta consegnato con lo stato `null`.

### Test (`/home/claude/pdftest`: `test11.js`, `desk11.js`, `routes.js`, `shots11.js`, `smoke.js`; esito in `shots/v11/test-output.txt`)
- `node --check` ok. Senza `claude` la console è pulita e c'è una sola richiesta esterna (il font). Totale 24.282,50 € con lo stato iniziale, con lo stato v9 e con `/tmp/st.json`.
- `test_bp.js` (4 estratti, 443 movimenti, 0 dati sensibili) e `test_tr.js` (212 movimenti, quadratura) ok.
- Scenari v10 adattati:
  - Importazione di 4 BP e TR da Documenti: totale invariato, registro con 5 file «importato», reimportazione «0 nuovi».
  - Discrepanza TR: «Usa il valore verificato» dà 22.096,43 €, «Conferma questo valore» riporta a 24.282,50 €.
  - Manuale TR 14.250 € al 28/11: 24.602,50 €.
  - Riconciliazione: 12 mesi «Certo» dopo la conferma.
  - Busta 2025 nella cartella 2026: rifiutata.
  - Busta simulata: Verificata 1.318 €, registrata nel registro, nessun cambio di vista.
  - v9 e `fin3_tab=mkt`: si apre `#mercati`.
- Avvisi: campanella, Da fare, `#avvisi` e Menu mostrano lo stesso numero (3, poi 8). Desktop simulato: 3 notifiche consegnate due volte, senza doppioni. «Stato app finanze.md» viene scritto dalla modalità stato.
- Report: mensile di maggio 2026 e completo con periodo = maggio 2026 hanno gli stessi 109 importi.
- Route: 78 route aperte da URL, tutte riuscite, ognuna con un collegamento nell'interfaccia. Nessun nome riservato.
- Screenshot in `shots/v11/`: tutte le viste, i fogli Aggiungi e Menu, Impostazioni e Report, in chiaro e scuro, a 390×844 e 1280×800 (88 immagini).

### Limiti noti
- «Cosa è cambiato» somma le importazioni solo se arrivano entro pochi secondi l'una dall'altra (come nella v10).
- L'apertura delle notifiche desktop con un clic che porta alla route dell'avviso non è verificata: il clic dipende da `notification.show`.
- Le 17 buste precaricate risultano «nuove» nella scansione finché non vengono confermate o importate, come nella v10.

## v10 — 29/11/2026 · Fonti unificate e patrimonio dinamico (FONTI.md)

Backup della versione precedente: `index.v9.html`.

### Registro delle osservazioni (una sola fonte di verità)
- `S.obs`: osservazioni salvate `{id, voce, k: val|qty, v, d (data di riferimento), src, lv, doc, n, t}` (manuali, migrate, quote a mano). Le osservazioni **derivate** non si salvano: `reg()` le ricalcola dai dati importati (saldi finali degli estratti BP/TR, quote TR per ISIN, quote × prezzo, somma del registro crediti; per le entrate buste, accrediti, report e registro competenze). Cache invalidata da `regDirty()` (persist, import, prezzi).
- Il valore di una voce non è più salvato: `a.v` è un getter non enumerabile che legge il registro; totali, Panoramica, report e export derivano tutti da qui.
- Livelli A Verificata / B Confermata / C Stimata / «Da aggiornare» (soglia `S.fresh`, default 35 giorni; 30 per il fondo di emergenza manuale). Nessuna osservazione si cancella: un nuovo valore manuale della stessa voce, data e giorno sostituisce il precedente, gli altri restano nello storico.

### Regola di scelta
- Data di riferimento più recente, poi livello (A > B > C), poi ora di creazione.
- Avanzamento: l'ultimo saldo A di un conto viene portato avanti con i movimenti importati dopo la fine dell'estratto (resta A, data dell'ultimo movimento).
- Discrepanza se un A più vecchio differisce dal valore in uso: testo «Estratto TR 17/09/2026 11.743,93 € vs confermata 26/11/2026 13.930,00 €: differenza +2.186,07 €, spiegata da movimenti non ancora importati». Azioni «Conferma questo valore» (`confirmValue`) e «Usa il valore verificato» (`useVerified`, valida finché non arriva un nuovo valore). Il totale non cambia senza un'azione dell'utente.
- Entrate per mese di competenza (`incObs`): busta confermata (A) > accredito su estratto (A) > report (B) > registro competenze (B) > manuale (B); avviso se busta e accredito differiscono.

### Collegamenti voce ↔ fonte
- `a.src`: `man` (manuale datato), `tr`, `bp` (saldo estratto + avanzamento + manuale), `etf` (quote × prezzo + manuale), `cred` (registro crediti, esclusivo). Si cambia dalla scheda della voce («Collega fonte»).
- Nuova voce **Conto BancoPosta** (saldo, `h0`: nascosta in Panoramica, report e fondo auto finché vale 0).
- **Quote ETF dall'estratto TR**: il PDF reale contiene ISIN e `quantity` per piani di accumulo, acquisti e vendite. Il parser TR aggiunge `isin` e `q` (con segno) ai movimenti; per i movimenti già salvati si ricavano dalla descrizione. Al 17/09/2026: Nasdaq-100 0,035532 quote (dopo la vendita del 20/04), Microsoft 0,1209, World/EM/Small Cap/Apple venduti (0). Quote = A; valore = quote × prezzo web = C, datato alla meno recente tra quote e prezzo (quindi un estratto vecchio non scavalca il valore B del 26/11).
- Crediti: la voce vale la somma dei crediti aperti (B, data dell'ultima modifica del registro). In migrazione: riga «Credito da attribuire» 300 € (nota «differenza tra voce e registro, da chiarire»), compare in «Da fare». Rimosso «Allinea la voce».

### Interfaccia
- **Chip unico** `fc()` ovunque (sostituisce i chip `estratto/report/manuale/…`): icona del livello + «Livello · fonte · data», tooltip con nota e documento; sulle voci è un pulsante che apre il dettaglio. Le chiavi storiche passano da `srcDesc()` con livello e data.
- **Panoramica**: riquadro «Affidabilità del patrimonio» (barra A/B/C, discrepanze e voci da aggiornare) e chip nelle voci; discrepanze e «da aggiornare» in «Da fare».
- **Vista «Fonti»** (`fonti`, da Profilo, Strumenti › Patrimonio, chip e «Da fare»): affidabilità, soglia di freschezza, «Da sistemare», voci con valore/fonte/data/livello, stipendio per mese, regola di scelta e legenda. Dettaglio voce: valore e chip, discrepanza con le due azioni, «Collega fonte», quote e prezzo per gli ETF, storico osservazioni, «Aggiorna valore» con data e provenienza. Nessun pulsante di importazione: solo il collegamento all'importazione esistente in Entrate e spese.
- Funzioni riutilizzabili: `openSourceDetail(voce)`, `openUpdateValue(voce)`, `addObservation(voce,v,d,opt)`, `confirmValue`, `useVerified`, `linkSource`.
- **«Cosa è cambiato»** dopo ogni importazione (estratti BP/TR, busta confermata; le importazioni in sequenza si sommano): voce, prima → dopo, fonte, nota (es. «valore invariato: vince il valore più recente, discrepanza segnalata»). In Panoramica, Entrate e spese, Strumenti e Fonti.
- Impostazioni: sotto ogni voce chip + «Fonte e storico ›»; un valore scritto lì diventa un'osservazione B di oggi; la voce crediti non è modificabile a mano. Riconciliazione busta ↔ accredito: valore in uso in grassetto, chip per cella (solo icona su mobile).

### Riconciliazione stipendi (RICONCILIAZIONE.md §1, §3, §4)
- **Regola dell'anno**: `docPeriod(percorso)` ricava anno dalla cartella «Buste Paga Galileo AAAA» e mese dal nome `N_MESE` (`12_DICEMBRE XIII` = tredicesima, `1_CU 2026` = Certificazione Unica, nome DA.DIF «… Aprile 2025» = anno e mese dal nome). Il prompt di lettura usa «MESE RETRIBUITO» (e legge anche «TRAT. CORPO» e arrotondamenti). Se cartella/nome e busta non coincidono la busta non si importa: «Il file è nella cartella 2026 ma la busta dice OTTOBRE 2025». Nel browser (senza cartella) l'anno non è verificabile: avviso.
- Chiave univoca della busta `datore + anno + mese (+13a)` (`bKey`); `App/importati.json` per **percorso completo** (le voci vecchie per percorso relativo vengono spostate); il riconoscimento «già importato» delle buste usa la chiave, mai il solo nome. `listDocs` legge tutte le cartelle «Buste Paga … AAAA»; scansione, A1 e A5 passano il percorso.
- **Buste precaricate**: le 17 buste della tabella §2 (lug 2025 – ott 2026, 13a inclusa) come dati di partenza «busta AI ⚠️», letti da Claude il 29/11/2026: livello C finché non confermi (dettaglio riga «Conferma la busta» o «Conferma le N buste lette da Claude» per anno). Confermate diventano A; se l'accredito sull'estratto quadrato coincide lo stipendio del mese è **Certo**.
- **Livello «Certo»** (S) sopra A nel registro delle fonti: chip verde pieno, usato dallo stipendio del mese, dalla vista Fonti e dal report.
- **Motore** `reconRow(c)`: busta (IMP confermata > precaricata), accredito abbinato per causale (mese esplicito in «STIP. GENNAIO '26»), altrimenti per importo uguale al netto tra il 1 e il 25 del mese successivo; più candidati → «Abbinamento da scegliere» con pulsanti «Abbina» (`S.payPick`). Esiti: Certo, Verificato da una fonte, Differenza, Busta senza accredito, Accredito senza busta, Coincide con il report (B), Non verificabile («manca estratto di MESE ANNO»), In attesa. Controllo interno lordo − trattenute ± arrotondamenti = netto. INVCIV: trovata/importo diverso/mancante/non coperta (solo BancoPosta). Estratti BancoPosta mancanti per trimestre (`bpGaps`).
- **Interfaccia**: in Entrate e spese la tabella diventa «Riconciliazione stipendi»: riepilogo per esito, avvisi (busta senza pagamento, estratto mancante con scorciatoia a Documenti), filtro per esito, gruppi per anno con linea di copertura busta/accredito mese per mese, INVCIV e somma dei netti, dettaglio riga con busta (lordo, trattenute, «TRAT. CORPO», controllo interno, percorso, «Apri PDF» nell'app desktop), accredito (data, conto, causale, metodo di abbinamento), registro e nota. In Panoramica/Da fare: «1 busta senza pagamento (giu 2026, 1.498 €)» e «Manca estratto BancoPosta lug–set 2026». Report: esito della riconciliazione nella tabella e nel CSV `stipendi`.
- Esiti con gli estratti reali (4 BP + TR): prima della conferma lug–dic 2025 e gen–mag 2026 «Verificato da una fonte» (accredito A, busta C); dopo la conferma **12 mesi Certo** (lug–nov 2025, 13a 2025, dic 2025, gen–mag 2026); giu 2026 «Busta senza accredito: 1.498,00 € da verificare» (il registro lo dice lavorato senza pagamento formale: segnalato come contraddizione); lug e ago 2026 «Coincide con il report (B)»; set 2026 «manca estratto di ottobre 2026», ott 2026 «manca estratto di novembre 2026».
- Il controllo interno non quadra per nessuna delle 17 buste con i valori della tabella §2 (es. lug 2025: 1.541,42 − 132,15 = 1.409,27 contro netto 1.442,00): mostrato come «da verificare sul cedolino» (mancano arrotondamenti o voci non lette), non blocca nulla.

### Report ed export
- Report completo: tabella patrimonio con Valore, Livello, Data, Fonte e nota (discrepanze incluse), affidabilità A/B/C; ogni fonte è «livello · fonte · data» in HTML, Markdown, JSON; legenda dei livelli. CSV `patrimonio` con livello, data, fonte, da_aggiornare e nuovo `osservazioni.csv`. Anche «Stato app finanze.md», report mensile e lo strumento `patrimonio` di «Chiedi ai tuoi dati» riportano livello e data.

### Persistenza e migrazione
- Stati v3–v9 (`toV10`): voci → B 26/11/2026; valori ETF automatici → C alla data del prezzo; quote manuali → B; estratti, buste e report restano derivati (A/B). Totale invariato 24.282,50 €.
- Desktop: `App/osservazioni.json` (salvate, conferme, scelte, derivate, valori in uso). Ha il marcatore `"app":"Le mie finanze"`: se esiste un file con lo stesso nome non scritto dall'app non viene sovrascritto (avviso nello stato di salvataggio). All'avvio le osservazioni del file vengono unite a quelle locali.

### Test (`node /home/claude/pdftest/shots10.js`, output in `shots/v10/`)
- `node --check` ok; senza `claude` console pulita, una sola richiesta esterna (font).
- Stato iniziale: 24.282,50 €, affidabilità B 100%; «Credito da attribuire 300 €» in Da fare; crediti registro 300 + 300 = 600.
- Import dei 4 estratti BP + TR nel browser: totale invariato; discrepanza TR mostrata; «Cosa è cambiato» con TR invariato + discrepanza e quote Nasdaq/Microsoft/EM; Conto BancoPosta 0 € nascosto.
- Conto remunerato 14.250 € al 28/11 → totale 24.602,50 €; un valore del 01/10 non cambia il valore in uso. «Usa il valore verificato» → 22.096,43 € (e «da aggiornare»), «Conferma questo valore» → 24.282,50 € e discrepanza chiusa.
- Busta di ottobre con `sample` simulato: stipendio di ottobre da «Confermata · registro competenze» 0 € a «Verificata · busta» 1.318 €, con «Cosa è cambiato».
- Osservazione di 40 giorni fa → «Da aggiornare · manuale · 20/10/2026» e voce in «Da sistemare».
- Stato v9 in localStorage → migrazione con totale 24.282,50 €. `App/osservazioni.json` scritto con un fs simulato; file estraneo non sovrascritto; unione al caricamento.
- Riconciliazione (stesso script, `[R1]`/`[Y]`): esiti come sopra; conferma per anno dai pulsanti; busta 2025 nella cartella 2026 rifiutata, nessun salvataggio. `desk10.js` (desktop simulato su una copia della cartella Finanza): 17 buste trovate con anno dalla cartella, CU fra gli «altri», registro per percorso completo, `App/osservazioni.json` scritto.
- `test_bp.js` (4 estratti, 443 movimenti) e `test_tr.js` (212 movimenti, quadratura, 0 dati sensibili, 0 collisioni) ok.
- Screenshot chiaro/scuro 390×844 e 1280×800: Panoramica, Fonti, dettaglio voce TR ed ETF, Riconciliazione stipendi (`*-recon*`, dettaglio riga `*-recon-detail-light`), più Impostazioni; `report.md`, `report.html`, `report-patrimonio.csv`.

### Limiti noti
- Lo storico grafico del patrimonio resta quello degli snapshot giornalieri; lo storico di ogni voce è nel dettaglio Fonti (lista, non grafico).
- La spiegazione della discrepanza («movimenti non ancora importati») è un'ipotesi: l'app non può verificarla senza l'estratto successivo.
- Microsoft non ha un ticker nella catena prezzi: le quote sono A, ma il valore resta quello manuale (B).
- Le buste lette da Claude e confermate contano come A (FONTI.md); quelle inserite a mano come B.
- Progressivi annui e CU: la somma dei netti per anno è mostrata, ma il confronto con i progressivi di dicembre e con la CU non è automatico (la CU non viene letta).
- INVCIV 2025 risulta 346,33 €/mese (692,66 a dicembre): segnalato come «importo diverso» rispetto ai 351,04 € attesi.
- Lettura reale della busta con Claude e `shell.openPath` provati solo con mock.

## v9 — 29/11/2026 · «Esporta report completo»

Backup della versione precedente: `index.v8.html`.

### Pubblicazione
- La pagina usa la capability **`downloads`**: chi pubblica deve dichiarare `capabilities:{downloads:true}` (con `declare_capabilities`, insieme a `sample:{images:true}`). Il manifest nel HTML non cambia. Senza la capability i pulsanti di download non compaiono e resta «Copia Markdown».

### Punti d'accesso
- Panoramica: riquadro «Report completo» sotto «Da fare». Profilo → Salvataggio e dati: «Report completo». Strumenti → Documenti e AI: «Esporta report completo» accanto al report mensile.
- Tutti aprono il modal `#rpm`, con lo stile e l'accessibilità di «Configura automazioni»: `role="dialog"`, `#app` inert, focus trap, Esc, clic sullo sfondo o X per chiudere, focus che torna al pulsante di partenza, bottom sheet su mobile.

### Modal
1. **Sezioni** (tutte attive per default, «Seleziona tutte» / «Nessuna»): Sintesi patrimonio, Obiettivi, PAC, Mercati e trigger, Entrate e stipendio, Spese, Risparmio e proiezioni, Fondo auto, Crediti, Interessi.
2. **Periodo**: tutto, ultimi 12 mesi, anno in corso, personalizzato (dal mese / al mese). Vale per entrate, spese, movimenti e storico. Patrimonio, obiettivi, PAC e mercati sono sempre «a oggi», e il report lo scrive.
3. **Privacy**: «Includi elenco movimenti» e «Includi dettaglio buste paga» sono disattivi per default e tornano disattivi a ogni apertura. Le altre opzioni si ricordano in `fin3_rp`. Senza dettaglio, le buste mostrano solo mese, netto e fonte.
4. **Formato**: PDF, HTML, Markdown, CSV, pacchetto .zip.
5. **Anteprima**: intestazione e prime due sezioni, uguali al file. Sotto, nome e dimensione del file che verrà creato.

### Formati
- Un solo modello (sezioni → blocchi) produce tutti i formati, quindi numeri e fonti coincidono ovunque.
- **HTML autonomo**: CSS inline, tema chiaro, nessuna risorsa esterna. Grafici SVG in bianco e nero (barre piene, vuote o tratteggiate, linee continue, tratteggiate o punteggiate): stipendio dovuto/incassato, entrate/spese per mese, strada verso l'obiettivo, storico del patrimonio, proiezione nei tre scenari. A4 con `@page`, margini, piè di pagina «Pagina N di M» e salto pagina tra le sezioni; intestazioni delle tabelle ripetute sulle pagine.
- **PDF**: nell'app desktop la vista report va in `#rpv` (`html.rp-printing` + `@media print` nasconde l'app) e si chiama `desktop.window.print()` solo dal clic. EBUSY, ENOTSUP e gli altri errori danno un messaggio; la vista si toglie a `afterprint` o alla chiusura del modal. Nel browser `window.print` è bloccato, quindi il formato PDF propone «Scarica HTML stampabile».
- **Markdown**: stesso stile dei report della cartella, con l'avviso «⚠️ generato dall'app, valori da verificare con documenti ufficiali» in testa e in fondo (AGENTS.md). Fonti tra parentesi quadre: `9.100,00 € [manuale]`.
- **CSV**: separatore `;`, decimali con la virgola, BOM UTF-8 (si apre bene in Excel italiano). I testi che iniziano con `= + - @` sono protetti con un apostrofo. Le tabelle sono patrimonio, stipendi, buste_paga, spese_per_mese, spese_per_categoria_e_mese e movimenti (solo se incluso). Se c'è una sola tabella esce un `.csv`, altrimenti `Report completo AAAA-MM-GG CSV.zip`.
- **Pacchetto .zip**: cartella `Report completo AAAA-MM-GG/` con HTML, MD, `csv/*.csv` e `dati.json` (meta, periodo, legenda, totali, tabelle con numeri grezzi, sezioni con valore e fonte).
- ZIP «store» scritto in JS (CRC-32, nomi UTF-8): nessuna libreria esterna e nessuna rete. `unzip -t` lo trova valido.

### Fonti e privacy
- Ogni numero porta la sua fonte, con gli stessi nomi dell'app: estratto, busta, report, registro, manuale, AI ⚠️, calcolato, più **web** per i prezzi. Nelle tabelle con un'unica fonte la fonte è indicata una volta nella didascalia.
- In testa al report: data di generazione, periodo, dati disponibili (copertura degli estratti, numero di buste, ora dei prezzi), privacy, legenda delle fonti, indice, avviso. I prezzi riportano fonte e orario (es. «Yahoo · 29 nov 2026 10:37 · ritardato»).
- Tutto il testo esterno passa da `rpScrub()` (`BP.clean` più IBAN generici e sequenze da 13–19 cifre) e da `esc()` nell'HTML. Questo vale per nomi delle voci, crediti, descrizioni, esercenti e avvisi delle buste.

### Salvataggio
- **Browser**: `downloads.save({filename,data})` solo da clic, una richiesta alla volta. Lo ZIP parte come Blob, il resto come stringa. Ogni codice d'errore ha il suo messaggio:
  - `declined` → «Download annullato.», senza nuovo tentativo;
  - `rate_limited` → pulsante disattivato per 10 s;
  - `too_large` → suggerisce di togliere i movimenti o accorciare il periodo;
  - `rejected_extension`, `extension_not_enabled`, `bad_request`, `transform_error`, `host_unavailable` → messaggio dedicato;
  - `unavailable`, `not_granted`, `capability_*` e i codici sconosciuti → il download viene nascosto e resta «Copia Markdown».
- **App desktop con accesso completo**: «Salva in Report e Analisi» scrive `Report e Analisi/Report completo AAAA-MM-GG.<ext>` (testo in `utf8`, ZIP in `base64`). Il file non viene mai sovrascritto: se esiste già, la pagina chiede se creare «… (2)», «(3)»…, e prima di scrivere ricontrolla `exists`. Dopo il salvataggio compaiono «Apri» (`shell.openPath`) e «Mostra nella cartella» (`shell.showItemInFolder`, se c'è).
- «Copia Markdown» funziona sempre. Se gli appunti sono bloccati, il testo appare selezionato nell'anteprima.

### Correzioni
- **Bug v8**: la regola del modal `.md{position:fixed…}` colpiva anche `pre.md`, cioè l'anteprima del report mensile, che finiva fissa sopra la vista Strumenti. Ora le regole valgono solo per `div.md`.
- «Salva nell'app» toglie dalla copia pubblicata la vista di stampa, lo stile del report e il contenuto del modal.

### Test (`node /home/claude/pdftest/shots9.js`, output in `shots/v9/`)
- `node --check` ok.
- **Senza `claude`**: console pulita, totale 24.282,50 €, una sola richiesta esterna (il font). Modal aperto da Panoramica (tastiera), Profilo e Strumenti; focus dentro dopo 60 Tab; Esc, sfondo e X chiudono; focus restituito. Download nascosti, solo «Copia Markdown».
- **`downloads` simulato** (registra nome e dimensione), con i dati importati (655 movimenti) e 2 buste:
  - HTML 71 KB, MD 23 KB, CSV.zip 8 KB, pacchetto 163 KB;
  - con movimenti e buste negli ultimi 12 mesi: pacchetto 467 KB, 9 file;
  - PDF nel browser → HTML stampabile;
  - `declined`, `rate_limited` (pulsante di nuovo attivo dopo 10 s) e `capability_removed` (download nascosto) gestiti;
  - periodo personalizzato gen–mar 2026 → solo quei mesi.
- **Desktop simulato** (fs reale su una copia di «Report e Analisi»):
  - md salvato, poi richiesta «(2)», Annulla, conferma «(2)», poi «(3)»;
  - salvati anche html, CSV.zip e zip (scritti in base64);
  - Apri e Mostra nella cartella funzionano;
  - `window.print` collegato a `page.pdf`: `app-print-1.pdf` (15 pagine) contiene solo il report, l'app è nascosta;
  - EBUSY ed ENOTSUP danno il loro messaggio.
- L'HTML generato aperto in Chromium (`report-html-*.png`) non fa richieste esterne e la console è pulita. `page.pdf` → `report.pdf` (30 pagine con i movimenti), convertito in PNG con pdftoppm (`pdf-report-*.png`, `pdf-app-*.png`): A4, salti pagina, numeri di pagina, grafici leggibili in bianco e nero.
- Scansione di tutti gli MD, HTML, CSV e JSON prodotti: 0 IBAN, 0 codici fiscali, 0 numeri di carta. Una voce di prova «IT60X054… carta 4111 1111 1111 1111» esce come «[IBAN] carta [carta]».
- `test_bp.js`: i 4 estratti BancoPosta quadrano ancora (443 movimenti, 0 dati sensibili). Totale Panoramica invariato: 24.282,50 €.

### Limiti noti
- `desktop.window.print()` e `fs.writeFile(path, base64, 'base64')` sono provati solo con il mock: il comportamento reale dell'app (finestra di stampa, scrittura binaria) è da verificare nell'app installata.
- I numeri di pagina usano i margini `@page` (Chromium recente). Su motori più vecchi la stampa funziona, ma senza «Pagina N di M».
- Il PDF non si salva direttamente in «Report e Analisi»: si salva dalla finestra di stampa, con «Salva come PDF».
- Abbonamenti e serie di rate in corso si calcolano su tutti i movimenti importati, non solo sul periodo scelto (le rate in corso compaiono sempre).

## v8 — 26/11/2026 · Modal «Configura automazioni»

Backup della versione precedente: `index.v7.html`.

### Header
- `#hstat` ora è un `<button>` vero (`aria-haspopup="dialog"`, `aria-label` con lo stato, freccia ›). Mostra sempre gli stessi testi di `paintHeader()` («Inserimento manuale» / «Automazioni spente» / «Automazioni attive» / «Prezzi aggiornati alle…») e apre il modal.

### Modal (`#cfg`, fuori da `#app`)
- Desktop: dialog centrato (max 720 px). Mobile (≤640 px): bottom sheet con maniglia. Temi chiaro e scuro con le variabili esistenti, animazione disattivata con `prefers-reduced-motion`.
- Accessibilità: `role="dialog"`, `aria-modal`, titolo e descrizione collegati, `#app` diventa `inert`, focus trap su Tab/Shift+Tab, chiusura con Esc, clic sullo sfondo o X; il focus torna al pulsante che l'ha aperto (header, Profilo o Mercati). Ogni stato ha anche il testo, non solo il colore.
- Barra di avanzamento a 6 segmenti e numero del passo colorati: verde = pronto, ambra = da sistemare, grigio = non disponibile o non ancora verificato.
  1. **Dove gira l'app**: app installata, oppure browser/anteprima con spiegazione e istruzioni. Se `install.state()==='available'` compare «Installa come app desktop» (`install.request()` solo da clic).
  2. **Permessi**: full-access, notifications e menu-bar con lo stato reale da `permissions.state()` (riletto a ogni apertura, senza richieste) e una riga sull'uso di ciascuno. «Concedi i permessi» (`permissions.request`, solo da clic) e, se qualcuno è negato, «Apri i permessi dell'app» (`permissions.manage`). Se l'accesso completo viene concesso e l'utente non le aveva spente, le automazioni partono.
  3. **Cartella Finanza**: percorso modificabile (stesso `S.folder` del Profilo), «Verifica» (`fs.exists` sulla cartella e su `Report e Analisi`) con esito e orario, «Apri cartella».
  4. **Fonti prezzi**: per ogni ETF ticker Yahoo, ISIN (Tradegate), simbolo Twelve Data. Chiave Twelve Data mascherata, con mostra/nascondi, salvata solo in locale. «Prova le fonti» chiama davvero `fetchYahoo`, `fetchTradegate`, `fetchTwelve` e `fetchFx` (curl, senza cache): tabella con OK/errore, prezzo e orario per ogni fonte, poi l'esito complessivo. Verde se ogni ETF ha almeno una fonte funzionante e il cambio EUR/USD è disponibile.
  5. **Aggiornamento automatico**: nuovo `S.auto` = `{on, open: 15|30|60, closed: '6h'|'never', boot}`, con migrazione. `refreshEvery()` lo usa (a borsa chiusa con «Mai» non aggiorna); con «Aggiorna all'apertura» spento l'avvio non scarica i prezzi e il timer riparte da quel momento. Mercati mostra la frequenza scelta.
  6. **Notifiche**: gli stessi interruttori E2 (`ntfList()`, condivisa con il riquadro in Strumenti) e «Invia notifica di prova».
- In fondo: riepilogo «N di 6 passi pronti. Prossimo: …», oppure **«Tutto pronto»** (anche come banner in alto) quando tutto è verde. Pulsante principale «Attiva automazioni» (`activate()`) o «Disattiva automazioni» (nuovo `deactivate()`: ferma timer e salvataggi, `A.mode='off'`, `S.auto.on=false`; finché l'utente non le riattiva, all'avvio le automazioni restano spente anche con i permessi concessi).
- I campi del modal usano gli stessi gestori della pagina (`onBind`, `tdkey`, `ntf`). Dopo una modifica si aggiornano solo stati e riepilogo, così il focus resta dov'è.

### Profilo e Mercati
- Le impostazioni esistenti restano. Il riquadro «App desktop e automazioni» ha in più il pulsante «Configura automazioni», che apre lo stesso modal. Anche il banner «Automazioni spente» in Mercati apre il modal.

### Test (`node /home/claude/pdftest/shots8.js`)
- `node --check`: ok. Senza `claude`: console pulita, totale 24.282,50 €. Il modal si apre da tastiera, il focus resta dentro dopo 40 Tab, Esc / sfondo / X chiudono e il focus torna a `#hstat` o `#cf-open-set`.
- Desktop non installato (`install.state` 'available'): passo 1 ambra, poi «Installa» → `install.request` → «Già installata: aprila dall'app desktop».
- Installato con permessi 'prompt': nessuna richiesta al caricamento. «Concedi i permessi» → request → granted → automazioni attive. Verifica cartella ok. Prova fonti simulata: Yahoo ok, Tradegate in timeout, IS3N 404, Twelve Data non provata (senza chiave), Frankfurter ok → «Con errori». Notifica di prova inviata. Le frequenze cambiano `refreshEvery()`. Disattiva e Attiva funzionano. Con tutte le fonti ok compare «Tutto pronto».
- Un permesso negato (notifiche): «Apri i permessi dell'app» → `permissions.manage`, notifica di prova disabilitata. Prova fonti con **curl vero**: qui il proxy risponde 403, quindi tutte le fonti danno «errore HTTP», mostrato correttamente.
- `test_bp.js`: i 4 estratti BancoPosta quadrano ancora (443 movimenti, 0 dati sensibili).
- Screenshot chiaro/scuro 390×844 e 1280×800 in `shots/v8/`: `inst`, `prompt`, `granted`, `denied` (+ `denied-test`), `ready`, più `*-fine` con la parte bassa del modal.

### Limiti noti
- In questo ambiente la rete passa da un proxy che blocca le fonti: una prova con risposte vere arriverà solo nell'app installata.
- `permissions.manage()` non avvisa quando l'utente chiude le impostazioni di sistema: lo stato si rilegge subito dopo la chiamata e a ogni apertura del modal.

## v7 — 26/11/2026 · Fase 2 di FEATURES.md (sezione «Strumenti»)

Backup della versione precedente: `index.v6.html`.

### Navigazione
- Nuova vista **Strumenti** (`tools`), divisa in tre gruppi a pillola: **Il mese** (Da fare, notifiche, giorno di paga, ferie/permessi, abbonamenti, contante), **Patrimonio** (fondo auto, interessi, crediti), **Documenti e AI** (nuovi documenti, report mensile, chiedi ai tuoi dati). Si apre dal Profilo (riquadro con tre scorciatoie), dalla campanella della Panoramica e dal riquadro «Da fare». Nella nav resta evidenziato Profilo.
- Panoramica: un solo riquadro in più, **Da fare** (max 4 voci: documenti nuovi, rateizzazioni, budget, fondo di emergenza, crediti da riconciliare, checklist di paga). Stipendio in ritardo e trigger non si ripetono perché hanno già il banner. Totale invariato: 24.282,50 €.

### A3 · Estratto Trade Republic
- Parser `TR` nel blocco `/*<BP-CORE>*/` (logica pura). Legge il testo posizionato di pdf.js: intestazione delle colonne IN ENTRATA / IN USCITA / SALDO per ogni pagina, blocco di ±6 pt attorno alla riga degli importi (data «gg mmm» + anno sotto, tipo, descrizione su più righe).
- Quadratura obbligatoria: Σ entrate = 22.065,69 € e Σ uscite = 10.321,76 € (riepilogo «Conto corrente»), 0,00 + E − U = 11.743,93 €, **saldo progressivo coerente su tutte le 212 righe**. In più, a titolo informativo, conto fiduciario 5.000 € + fondo monetario 6.743,93 € = saldo finale.
- Categorie: bonifici a/da sé stesso = trasferimento (anti-doppio conteggio con BancoPosta: nelle statistiche mensili il trasferimento conta una sola volta, dal lato BancoPosta), bonifici a terzi = persone; carta TR con le regole BancoPosta (rimborsi carta = rimborsi; «L GO RUFFA», Cashzone = prelievi); nuove categorie `inter` (interessi), `divid` (dividendi), `pac` (piano di accumulo), `acq` (acquisti titoli), `vend` (vendite) — le ultime tre sono di tipo **investimento**: né spesa né entrata. Imposte di bollo = commissioni.
- Un PDF TR scelto nel riquadro BancoPosta viene riconosciuto e importato come TR. Nuovo riquadro «Estratto Trade Republic» in Entrate e spese (file, cartella desktop, riepilogo carta/interessi/PAC/vendite, rimozione). Id con prefisso `TR|`: nessuna collisione con BancoPosta.
- I movimenti hanno `acc` (`bp`/`tr`), `ty` (tipo TR) e `s` (saldo progressivo). I mesi «interi» delle statistiche restano quelli coperti da BancoPosta; nei mesi coperti anche da TR la spesa con carta TR entra in C1/C2/C6/D1.
- Regole aggiunte anche per BancoPosta: Prima Assicurazioni → auto, Moonshot/Google Play → abbonamenti, bistrot/birra/lido → ristorazione, Telecom → telefonia, «FARMA» → salute.

### A5 · Nuovi documenti (desktop)
- All'avvio (e con «Controlla ora») l'app percorre `Buste Paga e Contratti/**` e `Conti e Investimenti/**` (max 4 livelli) e confronta i PDF con il registro `App/importati.json` (percorso, nome, dimensione, mtime). Un PDF già importato con lo stesso nome viene registrato in automatico al primo controllo. Elenco «nuovo/modificato» con Importa / Leggi / Ignora; «Importa tutti gli estratti» (BP e TR in sequenza, solo se quadrano); le buste aprono la revisione in Entrate e spese e vengono registrate solo dopo «Conferma e salva». La CU e gli altri PDF finiscono in «non importabili» con «Segna come visto».

### B4 · Ferie, permessi, malattia
- Schema busta esteso con `ferieG` e `permG` (ore godute nel mese), anche nel prompt di A1. Vista con residui (ore e ≈ giorni), malattia dell'anno, tabella per busta; inserimento manuale dei residui (`S.leave`) se mancano. Riepilogo compatto anche in Entrate e spese.

### C4 · C5
- **Abbonamenti**: stesso esercente (chiave normalizzata, PayPal/SumUp tolti), importo entro ±15%, cadenza ~30 giorni (≥3 addebiti, 2 per abbonamenti/telefonia) o ~1 anno; costo annuo, prossimo addebito stimato, «forse disdetto» se l'estratto del conto relativo copre la data attesa senza addebito. Con i dati reali: Spotify, Telecom, Fastweb… costo annuo ≈ 660 €.
- **Contante**: prelievi per settimana lun–dom contro 100 €, barre con tacca sul limite, settimane oltre il limite, media.

### D2 · D3 · D4
- **Fondo auto**: 35.000 € entro novembre 2027 (stessi `S.car`/`S.carDate` del simulatore, modificabili), voci assegnate dall'utente (`S.carIds`, vuoto per default; le voci «emergenza» non sono selezionabili), coperto, mancante, quota al mese, confronto con la riserva auto del protocollo.
- **Registro crediti** (`S.cred`): chi, importo, rientrato, data, stato (aperto / rientrato in parte / chiuso), note; aggiunta, modifica in linea, eliminazione con conferma nella pagina. Default: 300 € D. Caparrotta, maggio 2026, aperto. La differenza con la voce «Credito prestato» (600 €) è mostrata; la voce cambia solo con il pulsante «Allinea la voce».
- **Interessi**: 2,5% lordo, ritenuta 26% (modificabili) sul saldo → 21,48 €/mese, 257,71 €/anno netti. Con l'estratto TR: interessi accreditati per mese di maturazione (88,80 € in totale) contro la stima sul saldo medio giornaliero ricavato dal saldo progressivo, tasso implicito e lordo equivalente (≈ 2%).

### E1 · Report mensile
- Markdown con intestazione «⚠️ generato dall'app, valori da verificare con documenti ufficiali»: entrate (competenza, accrediti, busta), spese/categorie/semaforo se il mese è coperto, contante, abbonamenti, impegni, patrimonio, obiettivi, fondo auto, crediti, interessi, checklist di paga. Anteprima e «Copia» ovunque; nel desktop «Salva in Report e Analisi» crea `Report mensile AAAA-MM.md` e, se esiste, chiede nella pagina se creare `… (2).md` (mai sovrascritto).

### E2 · Notifiche
- Tipi: stipendio non arrivato, nuova rateizzazione, budget superato (solo per mesi recenti), trigger PAC, fondo di emergenza sotto soglia. Massimo una per tipo al mese (`S.ntfSent`), on/off per tipo (`S.ntf`). Il promemoria del 15 segue l'interruttore del trigger.

### E3 · Chiedi ai tuoi dati
- Chat con `sample(messaggi,{tools,cache:false,signal,onText})`. Strumenti: `patrimonio`, `entrate_per_mese`, `spese_per_categoria`, `movimenti` (max 50 righe + conteggio e somma di tutti i filtrati), `buste_paga`, `obiettivi`. Istruzioni: italiano, citare i numeri dei tool con la fonte, dichiarare i dati mancanti, nessun consiglio d'investimento personalizzato. Invio solo con pulsante o Invio; «Interrompi»; `not_granted` disattiva la chat, `rate_limited` blocca per 60 s. Testo di Claude solo via `textContent`.

### E4 · Giorno di paga
- Collegata all'accredito Galileo rilevato nel mese: riserva auto 155,36 € → budget 500 € → bonifico TR (stipendio + INVCIV − riserva − budget, o 1.256,34 € se lo stipendio non c'è ancora) → rata PAC del 16 (con trigger, «non prevista» prima di dicembre 2026). Stato per mese in `S.pay`, riepilogo dei due mesi precedenti.

### Test
- `node --check` su tutti gli script: ok.
- `node /home/claude/pdftest/test_tr.js index.html "<PDF TR>" "" "<cartella BP>"`: quadratura ok (vedi sopra), id stabili e unici, 0 dati sensibili nelle descrizioni, nessuna collisione con gli id BP, i 4 PDF BP rifiutati dal parser TR e il PDF TR rifiutato dal parser BP.
- `test_bp.js`: i 4 estratti BancoPosta quadrano ancora (443 movimenti).
- `node /home/claude/pdftest/shots7.js`: console pulita senza `claude`, una sola richiesta esterna al caricamento (font), totale 24.282,50 € prima e dopo l'import; import BP+TR nel browser; mock `claude` con desktop (fs reale su una copia della cartella Finanza, niente rete) e `sample` con tools: A5 (18 PDF trovati, 5 estratti importati e registrati, busta guidata registrata dopo conferma, CU fra i non importabili), E1 (file creato, secondo salvataggio → richiesta → «(2).md»), E3 (tools chiamati, `cache:false`, risposta e `rate_limited` gestito), E2 (3 notifiche, nessun doppione al secondo controllo).
- Screenshot chiaro/scuro 390×844 e 1280×800 in `shots/v7/`.

### Limiti noti
- E3 e la lettura buste da A5 sono provati con un `sample` simulato, non con Claude vero; la qualità delle risposte dipende dal modello.
- Il parser TR è tarato sull'unico estratto disponibile (formato «Estratto conto movimenti», Italia, 2026): un layout diverso viene rifiutato dalla quadratura, non importato a metà.
- Abbonamenti e rateizzazioni sono stime da regole; «forse disdetto» può sbagliare se un addebito passa da un conto non importato.
- Interessi: non è noto se TR accrediti al lordo o al netto; il confronto mostra entrambe le letture (tasso implicito e lordo equivalente).
- `fs.stat`/`readdir` del desktop reale non verificati: il codice accetta le varianti (`isDirectory` booleano o funzione, `mtimeMs` o `mtime`).

## v6 — 26/11/2026 · Fase 1 di FEATURES.md (sezione «Entrate e spese»)

Backup della versione precedente: `index.v5.html`.

### Navigazione
- Nuova sezione **Entrate e spese** (`cash`). La barra in basso passa a 3 voci + pulsante centrale + 3 voci: Panoramica, Entrate e spese, Mercati | Aggiorna | PAC, Obiettivo, Profilo. Obiettivo, prima raggiungibile solo dalle azioni rapide, ora ha anche una sua icona. Due nuove icone (`nCash`, `nGoal`) nello stesso stile delle altre. Quando lo stipendio è in ritardo compare un pallino rosso su Entrate e spese.

### A6 · Dati di partenza verificati
- La costante `D0` contiene solo **aggregati** presi dai report verificati del 18/09/2026: 19 stipendi accreditati (data, mese di competenza, importo, datore), il registro competenze 2025–2026 (dovuto contro incassato, ottobre e novembre 2026 a 0, luglio 2026 «nero»), INVCIV 351,04 €/mese, i parametri del protocollo (riserva auto 155,36, budget 500 = 60 + 440, contante 100 €/settimana, residuo verso TR 1.256,34), la spesa reale media di 1.701,54 €/mese, le 16 categorie di spesa (totale 27.074,28 €), le rateizzazioni (4.935,01 €) e il margine (8.509,12 € su 35.583,40 €).
- Nell'interfaccia tutti questi valori portano il chip «report» (tooltip: «report verificato 18/09/2026»). Non ci sono IBAN, codici fiscali, indirizzi o numeri di carta.

### A2 · Import degli estratti BancoPosta
- Il parser (blocco `/*<BP-CORE>*/`) è logica pura. Usa il testo posizionato di pdf.js: righe con DATA CONT + DATA VAL + importo e la descrizione su più righe, che si ferma a SALDO FINALE. Per capire se un importo è un'uscita o un'entrata guarda la colonna, cioè la posizione x confrontata con quella di TOTALE USCITE e TOTALE ENTRATE.
- La quadratura è obbligatoria, al centesimo, su tre controlli: Σ uscite = TOTALE USCITE, Σ entrate = TOTALE ENTRATE, saldo iniziale + E − U = saldo finale. Se uno non torna, compare l'errore e non viene importato nulla. Anche un PDF che non è BancoPosta (per esempio l'estratto TR) viene rifiutato con un messaggio.
- I movimenti sono deduplicati con un id stabile (date + importo + descrizione + numero di occorrenza nell'estratto): reimportare lo stesso estratto o estratti sovrapposti non crea doppioni.
- Dalle descrizioni vengono tolti IBAN, codici fiscali, numeri di carta, telefoni, codici TRN/Op., BIC e identificativi lunghi. La categoria si calcola sul testo grezzo, che però non viene mai salvato.
- pdf.js 3.11.174 si carica da cdnjs **solo al primo import**, come `<script>` (pdf.min.js + pdf.worker.min.js). Il worker gira nella pagina tramite `window.pdfjsWorker`, quindi non servono né `new Worker` né fetch. Nel browser i file si scelgono con un input; nell'app desktop si legge l'elenco dei PDF in `Conti e Investimenti/Estratto Conto BancoPosta` (sola lettura) e i file si aprono con `fs.readFile(path,'base64')`.

### A4 · Categorie
- Ci sono 21 categorie con regole a parole chiave.
- Regola anti-doppio conteggio: bonifici e P2P a/da «Francesco Vecchio»/«Vecchio Francesco», salvadanaio/libretto e Trade Republic sono **trasferimenti propri**, cioè né entrate né spese. GALILEO / DA.DIF valgono come stipendio; INVCIV / INPS come pensione. I rimborsi riducono la spesa, non contano come reddito.
- La categoria si può cambiare a mano, movimento per movimento: la scelta manuale vince sulle regole.
- «Chiedi a Claude» compare solo se la capability `sample` è disponibile e parte solo con un clic. Usa `sample.json` con `modelTier:'quick'` e manda al massimo 120 movimenti non categorizzati, con le descrizioni già ripulite. I suggerimenti di Claude restano marcati AI ⚠️ finché non premi «Conferma tutte» (oppure «Scarta»).
- L'elenco movimenti ha ricerca, filtri per categoria e mese e pagine da 40 righe.

### A1 · Buste paga
- Su clic: il PDF viene trasformato in immagini con pdf.js (fino a 2 pagine, JPEG di circa 1600 px). Si controlla `(await sample.limits()).images` (incluso maxCount), poi `sample.json(prompt,{images})` con un prompt che chiede un JSON rigoroso (anno, mese, tredicesima, lordo, trattenute, netto, INPS, IRPEF, addizionali, giorni, ore, ferie, permessi, malattia) e vieta i dati personali. Se `json` manca si usa il testo con parse difensivo. C'è il pulsante «Interrompi» (AbortController).
- Validazione: lordo − trattenute ≈ netto (±2 €), netto ≤ lordo, mese e anno plausibili, mese confrontato con il nome del file (es. `10_OTTOBRE.pdf`), avviso se il mese esiste già.
- Si apre sempre un modulo di revisione modificabile; il salvataggio avviene solo con «Conferma e salva» e mostra una ricevuta. Le buste lette da Claude restano marcate AI ⚠️.
- Se `sample` non c'è, o non può inviare immagini, si usa l'inserimento manuale di netto e lordo, con fonte «manuale».

### Persistenza
- I dati importati stanno in `localStorage` (`fin3_imp`). Nell'app desktop vengono scritti anche in `App/movimenti.json` e `App/buste_paga.json`: sono file dell'app, si scrive solo dentro `App/` e i PDF dell'utente non si toccano mai. Al caricamento i file vengono uniti ai dati locali senza perdere nulla.
- «Salva nell'app» ha la casella **«Escludi buste paga e movimenti»**, attiva per default. Togliendo la spunta, `imp` entra nello stato incorporato.
- Si può rimuovere un estratto con conferma nella pagina; il PDF resta dov'è.

### B1 · Stipendio
- Grafico a barre con dovuto e incassato per mese di competenza, da luglio 2025, tredicesima inclusa. Indicatori: ultimo accredito, media degli ultimi 6 mesi (con e senza i mesi non pagati), scostamento cumulato incassato − dovuto (oggi −1.535 €).
- Il dovuto mensile si può modificare (`S.inc.dov`, default 1.500). Per giugno 2026 il dovuto è 0, come nel registro.

### B2 · Riconciliazione
- Tabella per competenza: netto in busta, accredito (report o estratto) e registro Excel riportato dal mese di incasso al mese di competenza. Stati possibili: coincide, diverso di X, nessun accredito, senza accredito formale, busta da importare, in attesa.

### B3 · Calendario entrate
- Mostra INVCIV il 1° del mese, lo stipendio al giorno medio di accredito (oggi il 13) e la tredicesima a dicembre.
- **Avviso «Stipendio non ancora arrivato»** se dopo il 15 del mese manca l'accredito del mese precedente. Compare in Entrate e spese, in Panoramica (banner) e sulla nav (pallino). Oggi è attivo: manca ottobre 2026, e l'ultimo dato disponibile è del 18/09/2026.

### C1 · C2 · C3 · C6 · D1
- **C1**: spese per categoria, come media mensile o per un mese scelto, con una tacca sulla media; principali esercenti. Senza estratti importati mostra le categorie del report.
- **C2**: semaforo mensile del protocollo. Vita quotidiana contro 500 € (verde, giallo fino a +20%, rosso oltre); gestione auto; bonifici netti verso TR contro il target (stipendio + INVCIV − 155,36 − 500); contante contro 100 €/settimana. Senza estratti: spesa reale 1.701,54 € contro spese vive 655,36 €.
- **C3**: rileva le rateizzazioni PayPal «PAGA IN 3 RATE» e Klarna dai movimenti: tre rate uguali (±2 cent) a 18–45 giorni l'una dall'altra. Per ogni serie: stato in corso / conclusa / non verificabile, residuo, prossima rata. Banner per una nuova rateizzazione e chip «zero impegni».
- **C6**: grafico mensile del tasso di risparmio (entrate reali − spese) / entrate reali, con la sua media, confrontato con il 23,9% del report.
- **D1**: risparmio mensile medio misurato. Con almeno 3 mesi interi di estratti è la media degli ultimi 12; altrimenti si usano i 1.192 €/mese del report. Viene confrontato con il valore manuale del simulatore (differenza e data stimata dell'obiettivo con il valore misurato) e c'è il pulsante «Usa il valore misurato». Il riquadro compare anche in Obiettivo.

### Fonti
- Accanto a ogni numero c'è un chip con la fonte: `busta`, `estratto`, `report`, `registro`, `manuale`, `calcolato`, `AI ⚠️`. Hanno colori leggibili in entrambi i temi e un tooltip.

### Vincoli verificati
- `node --check` passa su tutti gli script.
- Senza `claude` la console è pulita e il totale in Panoramica resta 24.282,50 €.
- All'apertura la pagina fa una sola richiesta esterna, il font Google già presente prima. pdf.js viene richiesto solo all'import.
- Niente alert/confirm/prompt/window.open/`<a download>`/fetch.
- I permessi e `sample` partono solo da un clic.
- Tutti i testi esterni (descrizioni, nomi file, output AI) passano per `esc()`.
- Il manifest dichiara `"capabilities":{"sample":{"images":true}}`.

### Test
- `node /home/claude/pdftest/test_bp.js index.html <cartella estratti>` estrae il blocco BP-CORE da `index.html` e lo esegue con pdfjs-dist 3.11.174 sui 4 PDF reali. Tutti e 4 quadrano (vedi sotto). 443 movimenti unici, 0 dati sensibili rimasti, ids stabili alla reimportazione.
- `node /home/claude/pdftest/shots.js` usa Chrome headless e serve pdf.js da npm al posto di cdnjs. Verifica:
  - console e totale;
  - import reale dei 4 PDF nel browser, reimport senza doppioni e rifiuto del PDF TR;
  - flusso busta con `sample` simulato: 1 immagine JPEG inviata, controlli superati, conferma, ricevuta;
  - screenshot in `shots/v6/`.

| Estratto | Movimenti | Uscite = TOTALE USCITE | Entrate = TOTALE ENTRATE | Saldo iniziale → finale |
|---|---|---|---|---|
| settembre 2025 | 110 | 4.116,42 | 5.390,03 | 304,81 → 1.578,42 |
| dicembre 2025 | 120 | 10.721,49 | 9.327,49 | 1.578,42 → 184,42 |
| marzo 2026 | 111 | 6.873,93 | 6.689,51 | 184,42 → 0,00 |
| giugno 2026 | 102 | 6.858,05 | 6.858,05 | 0,00 → 0,00 |

### Limiti noti
- Lettura delle buste con Claude: provata solo con un `sample` simulato, non con Claude vero. L'esattezza dei valori estratti va verificata, per questo restano AI ⚠️.
- La capability va dichiarata anche lato piattaforma (`declare_capabilities` con `sample:{images:true}`) prima di pubblicare.
- `fs.readFile(path,'base64')` nell'app desktop non è stato verificato. Il codice accetta sia una stringa base64 sia byte.
- Non è stato possibile scaricare pdf.js da cdnjs in questo ambiente, quindi lo script è senza SRI. Nel browser serve rete verso cdnjs.cloudflare.com.
- Le statistiche dagli estratti coprono solo BancoPosta: la carta TR non c'è finché non arriva A3.
- Le rateizzazioni sono una stima (tre rate uguali a circa 30 giorni); le serie iniziate prima del periodo importato risultano «non verificabili».
