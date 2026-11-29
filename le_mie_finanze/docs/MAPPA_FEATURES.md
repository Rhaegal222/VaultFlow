# Mappa delle feature — «Le mie finanze» v11

Ogni responsabilità ha **un solo proprietario**: la vista o il pannello che possiede i dati e la UI completa. Le altre viste mostrano solo collegamenti contestuali (`data-route`) verso il proprietario. Tutte le navigazioni passano da una sola funzione, `go(route, ctx)`, sul registro `ROUTES`. Gli hash usano solo `[a-z0-9-]`, senza nomi riservati (`settings`, `sidebar`, `customize`, `upgrade`, `downloads`, `comment-*`). Lo stato iniziale viene da `location.hash`; `hashchange`, Indietro e Avanti funzionano.

**Navigazione.** In basso ci sono 4 voci: Panoramica `#home`, Entrate e spese `#cash`, Investimenti `#investimenti`, Obiettivi `#obiettivi`. Al centro c'è il pulsante **Aggiungi** (`#aggiungi`, un foglio di azioni). L'avatar apre il **Menu** (`#menu`): Documenti, Fonti, Avvisi, Chiedi ai tuoi dati, Impostazioni. Ogni vista con sezioni ha in cima un indice «In questa pagina»: è il collegamento dall'interfaccia verso ogni route di sezione.

## Viste e pannelli

| Modulo | Route | È proprietario di | Punti d'ingresso e scorciatoie |
|---|---|---|---|
| **Panoramica** | `#home` | Niente: solo composizione in sola lettura | Nav 1, «indietro» di ogni vista. Le tile vanno a `#fonti-categoria-*` e `#mercati-n/w/e`, «Voci e fonti» a `#fonti-voci`, «Da fare» ad `#avvisi`, gli obiettivi a `#obiettivi`, «In programma» a `#pac` e `#pac-trigger`. Azioni rapide (`SHORTCUTS`): Importa `#documenti-importa`, Segna rata `#pac-rata-N`, Aggiorna valori (prezzi nell'app desktop, `#fonti-aggiorna` nel browser), Report `#report-completo`. Il pulsante tema è una scorciatoia di Impostazioni › Aspetto. La campanella va ad `#avvisi` |
| **Entrate e spese** | `#cash`, `#cash-stipendio`, `-calendario`, `-paga`, `-riconciliazione`, `-documenti`, `-spese`, `-protocollo`, `-rate`, `-risparmio`, `-abbonamenti`, `-contante`, `-ferie`, `-movimenti`, `#cash-mese-AAAA-MM` | Stipendio B1, calendario B3, giorno di paga E4, riconciliazione stipendi (conferma buste, abbinamenti), spese C1, protocollo C2, rateizzazioni C3, tasso di risparmio C6, abbonamenti C4, contante C5, ferie B4 (un solo pannello), movimenti e categorie A4 | Nav 2. Avvisi `sal`, `rate`, `bud`, `bsa`, `pay`. Da Fonti (stipendio per mese) e da Obiettivi › risparmio («Dettaglio»). Scorciatoie in uscita: «Importa» e copertura documenti → `#documenti-importa*`, «Confronta con il simulatore» → `#obiettivi-risparmio` |
| **Investimenti › Mercati** | `#investimenti`, `#mercati`, `#mercati-n` / `-w` / `-e` | Prezzi, cache, EUR/USD, drawdown manuale, sparkline | Nav 3, tile ETF della Panoramica, Aggiungi › Aggiorna prezzi. Le quote sono in sola lettura con un collegamento a `#fonti-<voce>`. «Fonti prezzi» e «Frequenza» vanno a `#impostazioni-fonti-prezzi` e `-aggiornamento`. Il banner delle automazioni va a `#impostazioni-permessi`. Il chip del trigger va a `#pac-trigger` |
| **Investimenti › PAC** | `#pac`, `#pac-calendario`, `-trigger`, `-budget`, `-checklist`, `#pac-rata-N` | Calendario e spunte, regola del 15, budget opportunistico e parametro del budget, **unico «Registra +200»**, checklist, ripartizione finale | Segmento PAC, Aggiungi › Segna rata e Registra extra, azione rapida Segna rata, avvisi `trig` e `rem15`, Obiettivi › PAC. «Apri il piano» (app desktop) è una scorciatoia dell'azione `openplan` di Documenti |
| **Obiettivi** | `#obiettivi`, `#obiettivi-emergenza`, `-pac`, `-simulatore`, `-finale`, `-auto`, `-risparmio` | Soglia del fondo di emergenza, obiettivo finale (slider), crediti nell'obiettivo, simulatore e proiezione, **fondo auto** (un solo pannello: inclusione, importo, data, voci), **risparmio misurato** (un solo pannello, unico «Usa il valore misurato»), `goalStatus()` | Nav 4, «Prova il simulatore» e obiettivi in Panoramica, avviso `eme`, Entrate › «Confronta con il simulatore» |
| **Fonti dei dati** | `#fonti`, `#fonti-aggiorna`, `-sistemare`, `-cambiamenti`, `-voci`, `-gestione`, `-crediti`, `-interessi`, `-stipendi`, `-regola`, `#fonti-categoria-eme/sal/inv/cre`, `#fonti-<voce>`, `#fonti-<voce>-aggiorna`, `#fonti-stipendio-AAAA-MM` | Valori del patrimonio (registro delle osservazioni), anagrafica delle voci (nome, categoria, ETF, eliminazione), quote ETF, registro crediti, interessi, «Cosa è cambiato», discrepanze, freschezza, legenda unica dei livelli | Menu › Fonti, tile e ripartizione della Panoramica, chip di fonte (tutte le viste), Aggiungi › Aggiorna un valore e Registra un credito, avvisi `disc`, `stale`, `cred`, quote in Mercati, «Cosa è cambiato» dopo un'importazione |
| **Documenti** | `#documenti`, `#documenti-importa`, `#documenti-importa-bp` / `-tr` / `-busta`, `-nuovi`, `-archivio`, `-report`, `-file`, `-dati` | Importazione (un ingresso, `docImport` + `docDetect`), revisione della busta, nuovi PDF della cartella (`scanDocs`, unica scansione), criterio «già importato» (`docStatus` + registro), archivio di estratti e buste, report, cartella Finanza (Report e Analisi, Apri cartella, piano PAC), Salva nell'app, JSON, ripristino, **privacy unica `S.exportPriv`** | Menu › Documenti, Aggiungi › Importa documento, azione rapida Importa, avvisi `sal`, `mest`, `docs`, la riconciliazione (busta o estratto mancante), Fonti (estratto più recente), Entrate › copertura |
| **Report** (pannello su Documenti) | `#report-completo`, `#report-mensile-AAAA-MM`, `#report-stato` | Un motore (`rpModel` + `rpOpts`) con tre modalità, un avviso `RP_W`, il vocabolario delle fonti del registro (`srcDesc`/`SRC_KEYS`) | Documenti › Report, azione rapida Report. Lo stato automatico (`Stato app finanze.md`) è scritto da `saveFolder` con `rpModel({mode:'stato'})` |
| **Avvisi** | `#avvisi` | Elenco unico `Alert.list()` (produttori registrati dai moduli), consegne `S.alertSent` | Campanella, «Tutti gli avvisi» in Da fare, Menu (conteggio), voce della barra dei menu. Lo leggono: campanella, Da fare, banner (`Alert.banner(view)`), pallini della nav (`Alert.dot`), notifiche desktop (`Alert.deliver`), barra dei menu |
| **Chiedi ai tuoi dati** | `#chat` | Assistente (strumenti in sola lettura) | Menu › Chiedi ai tuoi dati |
| **Impostazioni** (pannello) | `#impostazioni`, `#impostazioni-installazione`, `-permessi`, `-cartella`, `-fonti-prezzi`, `-aggiornamento`, `-notifiche`, `-aspetto` | Installazione, permessi (un solo percorso: `requestPermissions`), cartella, ticker/ISIN/Twelve Data e chiave, frequenza, notifiche per tipo, tema | Menu › Impostazioni, pillola di stato in ogni intestazione, scorciatoie contestuali (Mercati, Documenti › cartella, Avvisi › notifiche, Menu › Aspetto) |
| **Aggiungi** (foglio) | `#aggiungi` | Nessun dato: solo azioni registrate | Pulsante centrale. Voci: Importa documento, Aggiorna un valore, Segna rata PAC, Registra extra del trigger, Registra un credito, Aggiorna prezzi (nel browser porta al drawdown manuale) |
| **Menu** (foglio) | `#menu` | Nessun dato: indice e stato delle automazioni (`cfgSummary`, lo stesso testo della pillola) | Avatar |

## Funzioni uniche (logica)

| Calcolo | Funzione unica | Chi la usa |
|---|---|---|
| Stato degli obiettivi | `goalStatus()` | Panoramica, Obiettivi, report (`rpSecObj`) |
| Fondo auto (rispetta `carOn`) | `carFund()` | Obiettivi, report, Chiedi |
| Risparmio misurato | `measuredSaving()` + `savePanel()` | Obiettivi (pannello), Entrate (statCard e collegamento), report |
| Nuove rateizzazioni | `newPlans()` | Solo il produttore dell'avviso `rate` |
| Stipendio in ritardo | `salaryLate()` | Solo il produttore dell'avviso `sal` |
| Avvisi e notifiche | `Alert.list()`, `Alert.deliver()` | Tutte le superfici |
| Scansione della cartella | `scanDocs()` (`A.scan.all` + `items`) | Documenti, riconciliazione («Apri PDF»), avviso `docs` |
| «Già importato» | `docStatus()` (registro per percorso; per i PDF precedenti al registro, contenuto già salvato) | `scanDocs` |
| Tipo di documento | `docDetect()` | `docImport` |
| Report | `rpModel(rpOpts(o))` → `rpMd` / `rpDoc` / `rpTables` / `rpJson` | Pannello Report, `saveFolder` (stato) |
| Permessi | `requestPermissions()` | «Concedi i permessi», «Attiva automazioni» |
| Navigazione | `go(route, ctx)` | Tutti i `data-route`, `hashchange`, scorciatoie, avvisi, barra dei menu |

## Checklist «nessuna sovrapposizione» (verificata con grep su `index.html`)

Comando usato: `grep -oF -- '<stringa>' index.html | wc -l` (con `-c` dove indicato). Esito del 29/11/2026.

| Controllo | Comando (stringa) | Atteso | Esito |
|---|---|---|---|
| Ticker ETF in un solo posto (Impostazioni) | `data-bind="etfs.${k}.tick"` | 1 | 1 ✓ |
| Un solo campo cartella | `data-bind="folder"` | 1 | 1 ✓ |
| Una sola chiave Twelve Data | `data-act="tdkey"` | 1 | 1 ✓ |
| Vecchi campi del Profilo spariti | `id="p-folder"`, `id="p-key"`, `id="p-goal"` | 0 | 0 ✓ |
| «Registra +200» una volta | `data-act="reg"` | 1 | 1 ✓ |
| «Usa il valore misurato» una volta | `data-act="usemeas"` | 1 | 1 ✓ |
| Fondo auto: un pannello, `carOn` lì | `function carBox`, `id="car-goal"`, `data-bind="carOn"` | 1, 1, 1 | 1, 1, 1 ✓ |
| Ferie: un solo box | `leaveMini` | 0 | 0 ✓ |
| Obiettivi: formula copiata eliminata | `rpGoalsCalc` | 0 | 0 ✓ (`goalStatus(` usata 6 volte, definizione inclusa) |
| `salaryLate()` solo nel produttore | `salaryLate()` | 3 (definizione, commento, una chiamata) | 3 ✓ |
| Scansioni doppie eliminate | `function listDocs`, `A.docs` | 0, 0 | 0, 0 ✓ |
| Criterio «già importato» per nome solo in `docStatus` | `fname===f.n` e `have=new Set(IMP.stmts` | 1 | 1 ✓ |
| Generatori di report separati eliminati | `function e1Md`, `function reportMd`, `e1Free` | 0 | 0 ✓ |
| Un solo avviso ⚠️ dei report | `⚠️ generato dall` | 1 (costante `RP_W`) | 1 ✓ |
| Vocabolari di fonte doppi eliminati | `RPS`, `SRCL` | 0 | 0 ✓ |
| Quote non più modificabili fuori da Fonti | `data-type="qty"` | 0 | 0 ✓ |
| Valore voce non più scrivibile da un campo libero | `data-bind="assets.${esc(a.id)}.v"`, `cralign` | 0, 0 | 0, 0 ✓ |
| Un solo percorso permessi | `D.permissions.request(` | 1 | 1 ✓ |
| Notifiche: un solo elenco di interruttori | `data-act="ntf"` | 1 | 1 ✓ |
| Tema: pillole solo in Impostazioni | `data-act="themeset"` | 2 (pillole + ACT) | 2 ✓ (in Panoramica resta la scorciatoia `data-act="theme"`) |
| Privacy unica degli export | `pubIncl`, `A.rp.mov`, `A.rp.bud` | 0 | 0 ✓ |
| Una sola importazione da file | `type="file"` | 1 | 1 ✓ |
| Viste sciolte | `vSet`, `vTools`, `TOOLS_G`, `fin3_tg` (solo rimozione) | 0, 0, 0, 1 | 0, 0, 0, 1 ✓ |
| Navigazione unica | `data-goto`, `data-g=`, `TABS` | 0 | 0 ✓ |
| Vecchi registri delle notifiche (solo migrazione) | `ntfSent`, `notified`, `reminded` | solo in `migrate` | 2+2+2, tutte in `migrate` ✓ |

Controlli dinamici (`/home/claude/pdftest/routes.js`, `test11.js`, `desk11.js`):
- 78 route del registro aperte da URL, tutte riuscite. Ognuna ha almeno un collegamento `data-route` nell'interfaccia (95 collegamenti distinti, tutti validi per `parseRoute`), nessun nome riservato.
- Campanella, «Da fare», titolo di `#avvisi` e Menu mostrano lo stesso numero (3 avvisi con lo stato iniziale, 8 dopo l'importazione degli estratti).
- Le notifiche desktop simulate, consegnate due volte, arrivano 3 volte, senza doppioni (`S.alertSent`).
- Il report mensile di maggio 2026 e il report completo con periodo = maggio 2026 hanno gli stessi 109 importi.

Tenute come scorciatoie (stessa funzione, nessuna logica propria):
- «Apri il piano PAC» nell'intestazione del PAC e in Documenti.
- «Apri cartella» in Impostazioni › Cartella e in Documenti.
- Aggiorna prezzi: pulsante in Mercati, Aggiungi, azione rapida e barra dei menu, tutti su `refreshMarket`.
- Il pulsante tema della Panoramica.
- Il trigger compare nella promo «In programma» e nell'avviso. Il banner è solo in Investimenti.
