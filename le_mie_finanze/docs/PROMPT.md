# PROMPT — App «Le mie finanze» (v3)

## Obiettivo
Riscrivere da zero `/home/claude/finanze/index.html`: un'unica pagina HTML autocontenuta (CSS + JS inline, nessuna libreria esterna salvo font da fonts.googleapis.com) che sia un **cruscotto finanziario personale installabile come app desktop** (artefatto Claude con capability `desktop` + `artifact`). Lingua UI: **italiano**. Utente: Francesco, nato il 25/01/2001, obiettivo 100.000 € di patrimonio liquido (cassa + investimenti) entro i 35 anni; zero debiti; auto (~35.000 € in contanti) indicativamente a novembre 2027.

La versione attuale (v2) è in `/home/claude/finanze/index.html`: leggila per riprendere dati, logica e integrazione desktop, poi migliorala radicalmente in grafica e funzioni.

## Vincoli tecnici (obbligatori)
- Un solo file `index.html`, inizia con `<!DOCTYPE html>`, `<title>Le mie finanze</title>`.
- CSP: nessun fetch/XHR verso altri host dalla pagina. Immagini solo data:/inline SVG. Niente alert/confirm/prompt, niente `<a download>`, niente window.open.
- Capability (si accedono SOLO via `await claude.use(name)`, che può restituire `null`):
  - `artifact`: `artifact.publish(html)` salva una nuova versione del documento (stato incorporato in `<script id="state" type="application/json">`, con `<` scritto come `\u003c`). Pubblicare solo dopo un'azione dell'utente (pulsante «Salva nell'app»), mai al caricamento.
  - `desktop`: fuori dall'app installata contiene solo `install` (`state()` → "available"|"installed"|"unavailable"; `request()` solo da un click). Nell'app installata: `fs` (readFile(path,'utf8'), writeFile, mkdir({recursive}), exists, readdir, stat), `childProcess.exec(cmd,{timeout})` → {stdout,stderr,code}, `os.platform()` ("win32" su Windows), `shell.openPath`, `shell.showItemInFolder`, `notification.show({body})`, `tray.set({title,toolTip,icon?,menu:[{label,click,enabled}]})`, `app.dock.setIcon(pngDataUrl)` (disegnare un'icona 256×256 su canvas), `app.dock.setBadge(text)`, `permissions.state()`/`permissions.request([...])`/`permissions.manage()`, `window.setOptions({...})` (opzionale; se usato, passare SEMPRE le stesse opzioni), `globalShortcut.register`.
  - Manifest permessi nel HTML: `<script type="application/json" id="claude-artifacts-manifest">{"permissions":["full-access","notifications","menu-bar"]}</script>`.
  - Chiamate che chiedono permessi solo da un click (pulsante «Attiva automazioni»); al caricamento controllare `permissions.state()` e partire in automatico solo se già `granted`.
  - Ogni errore va intercettato: l'app deve funzionare (inserimento manuale) anche senza desktop, senza rete, nel browser o su mobile.
- Ogni valore esterno (rete, file) va inserito con textContent o escape HTML.
- Persistenza: localStorage (try/catch) + stato incorporato + (se desktop) file nella cartella Finanza.

## Dati iniziali (DEF)
Voci patrimonio (modificabili, con categoria):
| Voce | Valore | Categoria |
|---|---|---|
| Cassa fuori Trade Republic | 9.100 € | liquidità |
| Conto remunerato TR (2,5% lordo) | 13.930 € | liquidità |
| ETF Nasdaq-100 (IE00B53SZB19) | 598,58 € | investimenti |
| Microsoft | 53,92 € | investimenti |
| Credito prestato | 600 € | crediti |
**Nessuna card «Cassa» unica.** In Panoramica la liquidità è divisa in tre blocchi distinti:
1. **Fondo di emergenza** = «Cassa fuori Trade Republic» (9.100 €), con barra verso la soglia di 10.000 € (oggi sotto soglia: mostrare quanto manca, 900 €).
2. **Saldo** = «Conto remunerato TR» (13.930 €). Destinazione ancora da decidere: mostrare l'etichetta «Pianificazione in arrivo» (sarà programmata dopo gli investimenti), senza proporre allocazioni.
3. **Investimenti** = ETF + Microsoft (e futuri ETF del PAC). È la parte in programmazione ora.
I crediti (600 €) restano una voce a parte.

**Obiettivi (sezione dedicata in Panoramica, in quest'ordine):**
- Obiettivi dell'anno (scadenza 31 dicembre 2027): **Fondo di emergenza 10.000 €** (oggi 9.100 €) e **7.200 € investiti nel PAC** (capitale versato, oggi 630,40 € pregressi + rate spuntate + extra usati).
- Obiettivo finale: **100.000 € di patrimonio**, «prima è, meglio è»: nessuna scadenza fissa, mostrare la data stimata più vicina e cosa la anticipa.
Ogni obiettivo ha barra di avanzamento, importo mancante e stato (in linea / in ritardo rispetto al calendario). Le categorie delle voci diventano: emergenza, saldo, investimenti, crediti. Permettere aggiunta/rimozione/rinomina voci (rimozione con conferma inline nella pagina, non confirm()).

ETF del PAC (giorno 16 di ogni mese, Trade Republic):
| ETF | ISIN | Ticker Xetra/Yahoo | Peso target | Rata base 2027 |
|---|---|---|---|---|
| iShares Nasdaq-100 (Acc) | IE00B53SZB19 | SXRV.DE | 35% | 100 € |
| iShares MSCI World ex-USA (Acc) | IE000R4ZNTN3 | IXUA.DE | 45% | 140 € |
| iShares Core MSCI EM IMI (Acc) | IE00BKM4GZ66 | IS3N.DE | 20% | 60 € |
Calendario: 16 dic 2026 = 50/665/285 (1.000 €, tredicesima); 16 gen–16 nov 2027 = 100/140/60; 16 dic 2027 = 333/467/200. Pregresso Nasdaq 630,40 €. Target 7.200 € a dic 2027. Budget opportunistico 1.269,60 € (preso dalle spese personali, non accantonato).
Regola trigger unica: il giorno 15, se un ETF è ≤ −15% dal massimo a 52 settimane → +200 € su quell'ETF (rata del mese 500 €), max una attivazione al mese, sull'ETF col drawdown più profondo. Se a 15 nov 2027 resta budget → ripartirlo 35/45/20 tra nov e dic 2027.

Parametri proiezione: risparmio 1.300 €/mese, rendimento 4%/anno (modificabile), auto 35.000 € sottratta dopo 12 mesi (attivabile), obiettivo 100.000 €.

## Fonti prezzi (gratuite) — solo via `childProcess.exec` con curl (`curl.exe` su win32), mai fetch
Implementare un **provider chain** con fallback e cache (non più di una richiesta per ticker ogni 15 minuti; refresh automatico ogni 15 min durante l'orario Xetra 9–17:30 lun-ven, altrimenti ogni 6 ore):
1. **Yahoo Finance chart** (senza chiave, non ufficiale, ritardo ~15 min): `https://query1.finance.yahoo.com/v8/finance/chart/{TICKER}?range=1y&interval=1d` → prezzo (`meta.regularMarketPrice`), valuta, serie 1 anno per massimo 52 sett. e mini-grafico (sparkline). Usare header User-Agent.
2. **Tradegate** (senza chiave, tempo reale bid/ask, non ufficiale, da trattare come opzionale): `https://www.tradegate.de/refresh.php?isin={ISIN}` → JSON con campi tipo `bid`, `ask`, `last`. Se risponde, mostrare il prezzo in tempo reale (badge «tempo reale») e usarlo come prezzo corrente; il massimo 52 sett. resta da Yahoo. Parsing difensivo (numeri possono avere virgola decimale).
3. **Twelve Data** (chiave gratuita opzionale inserita dall'utente; free 800 richieste/giorno, 8/min, ma copre soprattutto mercati USA): usare solo se l'utente inserisce una chiave e un simbolo; `https://api.twelvedata.com/quote?symbol=...&apikey=...`.
4. **Frankfurter (BCE)** per EUR/USD: `https://api.frankfurter.dev/v1/latest?base=EUR&symbols=USD`.
5. Fallback finale: drawdown inserito a mano.
Mostrare per ogni prezzo la fonte e l'orario («Yahoo · 14:32, ritardato» / «Tradegate · tempo reale»). Il valore della voce Nasdaq si aggiorna da solo se l'utente inserisce le quote possedute (anche per gli altri ETF: campo quote per ciascuno, e voci investimento collegate al ticker).

## Cartella Finanza (desktop, full-access)
Percorso predefinito `~/OneDrive/Finanza` (modificabile; su Windows l'utente è `C:\Users\Rhaegal222\OneDrive\Finanza`). Regole della cartella (AGENTS.md): i report derivati stanno in `Report e Analisi\`, i valori non verificati vanno marcati «⚠️ da verificare», non modificare file esistenti dell'utente.
- Leggere/scrivere SOLO: `App/stato_finanze.json` (stato), `App/storico_patrimonio.csv` (una riga al giorno: data,totale,liquidità,investimenti), `Report e Analisi/Stato app finanze.md` (riepilogo con avviso ⚠️).
- Mostrare (sola lettura) l'elenco dei file in `Report e Analisi/` con pulsante per aprirli (`shell.openPath`).
- Pulsanti: «Apri cartella», «Apri il piano PAC» (`Report e Analisi/piano_di_accumulo_e_asset_allocation_2026_2027.md`).

## Funzioni (schede)
1. **Panoramica**: patrimonio totale grande con variazione rispetto all'ultimo snapshot; anello/barra di avanzamento verso 100k con traguardi 25/50/75%; card Liquidità vs soglia 10k, Investimenti, Crediti; data stimata obiettivo ed età; ripartizione per categoria (donut SVG); grafico storico del patrimonio (dallo storico CSV o snapshot locali); banner trigger attivo; prossimo versamento PAC con conto alla rovescia.
2. **Mercati / Trigger**: una card per ETF con prezzo, fonte, sparkline 1 anno con linea del massimo 52 sett. e soglia −15%, indicatore di drawdown (gauge/barra colorata verde→ambra→rosso), stato trigger; EUR/USD; pulsante «Aggiorna ora»; budget opportunistico residuo con storico utilizzi (data, ETF, importo) e pulsante «Registra +200 €».
3. **PAC**: calendario 13 rate con spunta «eseguito», cumulato, avanzamento verso 7.200 €, pesi attuali vs target (barre), checklist operativa (cambio importi entro 15 dic 2026, reset rate dopo 16 dic, ecc.).
4. **Obiettivo**: simulatore con slider (risparmio, rendimento, auto on/off e importo, obiettivo) e grafico proiezione con scenari pessimista/base/ottimista (rendimento −2/0/+2 punti), età al traguardo per ciascuno.
5. **Impostazioni**: voci patrimonio (CRUD), ticker/ISIN/quote per ETF, chiave Twelve Data opzionale, cartella, permessi e automazioni, salvataggio nell'app, esporta (pulsante «Copia JSON» con clipboard dopo click), ripristino.
Desktop extra: icona dock disegnata su canvas; badge dock con % obiettivo; voce nella barra dei menu/tray con % e menu (Apri, Aggiorna mercato, patrimonio); notifica quando scatta un trigger (max una al mese) e promemoria il giorno 15 se l'app è aperta.

## Grafica
Design curato e moderno, tema scuro elegante con supporto a `prefers-color-scheme: light`. Font Inter (Google Fonts) con fallback system-ui. Palette sobria: sfondo quasi nero bluastro, card con bordi sottili e leggero gradiente, un colore d'accento (indaco/viola), verde per positivo, ambra per attenzione, rosso per negativo; numeri con `font-variant-numeric: tabular-nums`. Navigazione a schede fissa in alto su desktop e barra in basso su mobile (≤640px). Grafici in SVG fatti a mano (nessuna libreria), con tooltip al passaggio del mouse. Microanimazioni discrete (transizioni 150–250ms, rispetto di `prefers-reduced-motion`). Stati vuoti, di caricamento ed errore curati. Accessibilità: contrasto AA, focus visibile, aria-label sui grafici, tutto usabile da tastiera. Formattazione italiana (it-IT, €).

## Criteri di accettazione
- `node --check` sullo script estratto passa; nessun errore in console aprendo la pagina in un browser senza `claude` (gestire `typeof claude === 'undefined'`).
- Nel browser normale l'app è completa con inserimento manuale; le funzioni desktop compaiono solo se disponibili.
- Totali corretti: con i dati iniziali totale 24.282,50 €, liquidità 23.030 €.
- Nessuna richiesta di rete dalla pagina stessa.
- Codice ordinato in sezioni commentate.

## Consegna
Sovrascrivi `/home/claude/finanze/index.html`. Fai uno screenshot di verifica con un browser headless se disponibile (es. `npx playwright` o chromium) per desktop (1280×800) e mobile (390×844) in `/home/claude/finanze/shots/`, guardali e correggi i difetti visivi. Riporta: elenco funzioni implementate, limiti noti, eventuali punti non verificati.

## AGGIORNAMENTO DESIGN (26/11, sostituisce la sezione Grafica e la direzione "libretto di risparmio")
Riferimento visivo obbligatorio: il kit Figma "E-Wallet Mobile App Design" (solo anteprima, nessun livello). Immagini in `ref/`: home.png, statistic.png, contact.png, transfer.png, success.png, all.png.
Linguaggio visivo da riprodurre fedelmente:
- Viola come colore primario: header della Home con gradiente viola scuro → viola (#2B0A6B → #4A0FC2 circa), accento #7B2FF7 / #6C1FE8, nero-viola #1A0B3B per testi forti e card scure, sfondo pagina bianco/#F7F7FB, grigi testo #8A8A99.
- Font: Inter (o Poppins come nel kit), pesi 400/500/600/700; numeri grandi chiari e leggeri sull'header.
- Home: header viola con avatar (iniziale "F" in cerchio), pulsante notifiche quadrato arrotondato con bordo trasparente, "Patrimonio disponibile" + cifra grande bianca; sotto, card bianca flottante con 4 azioni rapide con icone viola (es. Aggiorna prezzi, Segna rata, Trigger, Storico). Il corpo bianco ha angoli superiori arrotondati che si sovrappongono all'header.
- Griglia di icone in riquadri chiari arrotondati (stile "Payment List") per i conti: Fondo emergenza, Saldo, Investimenti, Crediti, ETF ecc., ognuno con icona colorata.
- Card promozionale scura (stile "Special Offer") riutilizzata per il trigger PAC / prossimo versamento.
- Statistic: titolo centrato, "Totale" grande, grafico a barre viola/nero-viola con assi leggeri e selettore "Mese" a pillola; due card affiancate (scura e viola) per Investito / Liquidità con freccia in cerchio bianco e grandi frecce decorative semitrasparenti.
- Liste stile "Contact" (avatar/icona tonda + titolo + sottotitolo grigio) per voci patrimonio e ETF; campo di ricerca grigio arrotondato.
- Pulsanti primari pieni viola con raggio ~12px e ombra viola diffusa (stile "Continue"/"Done"); schermata di conferma stile "Receipt" con cerchio verde e check quando si segna una rata eseguita o si registra un extra.
- Barra di navigazione in basso bianca con icone outline, voce attiva viola piena, pulsante centrale circolare viola sporgente (azione principale: "Aggiorna/Aggiungi").
- Mobile-first (375px) e su desktop la stessa UI centrata in una colonna ~420-480px oppure layout a due colonne che mantiene lo stile; nessun tema scuro obbligatorio (opzionale).
Mantieni TUTTE le funzioni, i dati, l'integrazione desktop, la sicurezza e i calcoli già presenti e verificati: cambia la presentazione, non la logica. Tutto in italiano.
