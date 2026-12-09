# Architettura di «Le mie finanze»: inventario, sovrapposizioni e proposta a moduli

Analisi in sola lettura di `index.v9.html` (4.458 righe, v9 del 29/11/2026), con il contesto di PROMPT.md, FEATURES.md, FONTI.md e CHANGELOG.md. I numeri di riga indicano l'inizio della funzione in `index.v9.html`. `index.html` non è stato letto né toccato.

Convenzioni: **S** = stato persistito (`localStorage fin3`, `App/stato_finanze.json`, stato incorporato), **IMP** = dati importati (`fin3_imp`, `App/movimenti.json`, `App/buste_paga.json`), **A** = stato di sessione non persistito, **REG** = registro dei PDF (`fin3_reg`, `App/importati.json`).

---

## 1. Inventario delle feature

### 1.1 Guscio e infrastruttura

| id | Feature | Cosa fa | Dove (funzione · riga) | Dati letti / scritti | Punti d'ingresso |
|---|---|---|---|---|---|
| X1 | Guscio, nav, render | Crea `#app`, la barra in basso con 6 voci e il FAB, il render per vista e il soft render | `shell` 2608, `paintNav` 2614, `render` 2638, `softRender` 2653, `go` 3344, `TABS` 2605, `NAV` 2607 | A.tab (`fin3_tab`), A.toolsG (`fin3_tg`) | Nav, `data-goto` (19 punti), `data-tab` |
| X2 | Header di pagina e stato | Barra viola con «indietro», titolo e pillola di stato delle automazioni | `pageHead` 2655, `HSTAT` 2654, `paintHeader` 2623 | A.mode, A.last, A.loading | Ogni vista. La pillola apre `#cfg` |
| X3 | Persistenza | Carica, migra e salva lo stato, crea uno snapshot giornaliero | `DEF` 1035, `migrate` 1083, `loadInitial` 1123, `persist` 1153, `snap` 1146, `exportState` 1159 | S (`fin3`, `#state`, `fin26`), S.snaps | Automatico |
| X4 | Tema | Automatico, chiaro o scuro | `applyTheme` 1065, `setTheme` 1074 | `fin3_theme`, S.theme | Pulsante `#thm` in Panoramica (`theme`), pillole in Profilo (`themeset`) |
| X5 | Fonti dei numeri (chip) | Etichetta di fonte accanto ai numeri | `SRCL`/`srcChip` 1543/1546 (UI), `RPS` 3878 (report), colonna «Nota» di `reportMd` 3604 | Nessuno | In tutte le viste |
| X6 | Ricevuta | Conferma a schermo intero (modal `#rcpt` 882) | `showReceipt` 3322, `receiptRata` 3337, ACT `reg` 3353, ACT `bustaok` 3408 | Nessuno | Rata spuntata, extra registrato, busta salvata |
| X7 | Toast, tooltip, grafici | Componenti SVG fatti a mano | `toast` 2633, `lineChart` 1231, `donut` 1291, `gauge` 1298 | Nessuno | Ovunque |

### 1.2 Viste

| id | Vista (tab) | Contenuto | Funzione · riga | Dati letti | Ingressi |
|---|---|---|---|---|---|
| V1 | **Panoramica** (`home`) | Header con avatar, tema, campanella e patrimonio con variazione · 4 azioni rapide · banner trigger e stipendio · griglia «I tuoi conti» (4 categorie, 3 ETF, «Tutte le voci») · «Da fare» compatto · «Report completo» · strada verso 100k · Obiettivi (3) · «In programma» (prossimo PAC, regola del 15) · Statistiche (Investito/Liquidità) · storico · ripartizione · elenco voci con ricerca | `vHome` 2669, `goalsHtml` 2775, `drawRoad` 2752, `roadNotes` 2746, `nextPacHtml` 2814, `histChart` 2829, `lateBanner` 2078, `todoBox(false)` 2402 | S.assets, S.snaps, A.hist, S.etfs, A.mkt, PLAN, S.done, S.extras, todo() | Nav 1, «indietro» di ogni vista |
| V2 | **Entrate e spese** (`cash`) | Entrate medie · Spesa e Risparmio medi · banner stipendio e nuova rateizzazione · B1 stipendio · B3 calendario · D1 risparmio misurato · B2 riconciliazione · «Documenti»: estratti BP, estratto TR, buste, ferie (mini) · C1 · C2 · C3 · C6 · A4 movimenti | `vCash` 1861, `d1Box` 1923, `bpBox` 1935, `trBox` 2587, `bustaBox` 1947, `leaveMini` 2569, `c1Box` 1972, `c2Box` 2008, `c3Box` 2020, `c6Box` 2030, `mvBox` 2038 | IMP, D0, S.inc, S.saving | Nav 2, banner, «Da fare», Obiettivo (`d1Mini`), scanBox (browser) |
| V3 | **Mercati e trigger** (`mkt`) | Banner automazioni · barra Xetra/aggiornamento/EUR-USD/frequenza · card ETF (prezzo, fonte, sparkline, drawdown, drawdown manuale, **quote**) · regola del 15 · budget opportunistico con «Registra +200» | `vMkt` 2856, `etfCard` 2876, `ddBlock` 2901, `sparkChart` 2906, `trigBox` 2917, `budgetBox` 2929 | A.mkt, A.fx, S.etfs (dd, qty), S.extras, S.budget | Nav 3, azione rapida «Trigger», banner trigger, promo «Regola del 15», tile ETF, FAB nel browser |
| V4 | **PAC** (`pac`) | Totale versato · grafico delle rate · Versato e Da versare · avanzamento verso 7.200 € · pesi attuali e target · calendario delle 13 rate con spunta · checklist operativa (8 voci, c8 = fondo di emergenza) · budget residuo a fine piano | `vPac` 2960, `pacBars` 3022, `CHECK` 2950 | PLAN, S.done, S.chk, S.pre, S.extras, S.etfs.qty, A.mkt | Nav 4, «Segna rata», tile Investimenti, «Vedi tutto» |
| V5 | **Obiettivo** (`goal`) | Slider di risparmio, rendimento, auto (on/off e importo) e obiettivo · D1 mini · proiezione con 3 scenari · età al traguardo | `vGoal` 3063, `d1Mini` 3085, `paintGoal` 3091, `onSlider` 3244 | S.saving, S.ret, S.car, S.carOn, S.goal | Nav 5, azione rapida «Simulatore», «Prova il simulatore», `d1Box` |
| V6 | **Profilo / Impostazioni** (`set`) | Riquadro Strumenti con 3 scorciatoie · CRUD delle voci · ETF (ticker, ISIN, Twelve Data, **quote**) · Parametri (obiettivo, soglia emergenza, budget, crediti nell'obiettivo) · chiave Twelve Data · Aspetto · App desktop e cartella (permessi, percorso, apri cartella, piano PAC, ricarica, elenco di Report e Analisi) · Salvataggio e dati (Salva nell'app, escludi importati, Report completo, Copia JSON, Ripristina, Importa JSON) | `vSet` 3116, `deskBox` 3175, `cfLink` 3201, `sumLine` 3115 | S intero, A.perm, A.reports, A.tdKey | Nav 6, avatar, «Modifica» e tile (Emergenza, Saldo, Crediti, Tutte le voci), avviso `eme` (go:'set') |
| V7 | **Strumenti** (`tools`, fuori dalla nav: è evidenziato Profilo) | Tre gruppi. **Il mese**: Da fare, Notifiche, Giorno di paga, Ferie, Abbonamenti, Contante. **Patrimonio**: Fondo auto, Interessi, Crediti. **Documenti e AI**: Nuovi documenti, Report mensile, Chiedi ai tuoi dati | `vTools` 2383, `TOOLS_G` 2382 | Vedi le singole feature | Campanella, «Da fare», Profilo (4 pulsanti), `leaveMini` «Dettaglio» |

### 1.3 Feature funzionali (FEATURES.md e PROMPT.md)

| id | Feature | Logica · riga | UI · riga (vista) | Dati | Ingressi |
|---|---|---|---|---|---|
| P1 | Totali e categorie | `totals` 1164, `goalPct` 1172 | V1 header e tile, V6 `sumLine`, report | S.assets | Ovunque |
| P2 | Voci del patrimonio (CRUD) | ACT `addasset`/`delasset`/`delok` 3345+, `onBind` 3221 | V6 (modifica), V1 (elenco in sola lettura) | S.assets | «Modifica voci», tile |
| P3 | Quote → valore voce | `applyQuotes` 3549 | Quote in V3 `etfCard` **e** in V6 ETF | S.etfs.qty, A.mkt → S.assets[].v, .auto | Campi `qty` (2 punti) |
| M1 | Prezzi (Yahoo, Tradegate, Twelve Data, BCE) | `getQuote` 3538, `fetch*` 3508–3536, `cached` 3499, `refreshMarket` 3553 | V3 | A.mkt, A.fx, A.cache (`fin3_mkt`) | FAB `center`, `refresh` in V3, tray, timer in `startAuto` |
| M2 | Drawdown e trigger del 15 | `effDD` 1191, `triggerState` 1193, `next15` 1189 | V3 `trigBox`, V1 banner, promo pm2 e tile ETF, `nextPacHtml`, `payday` | A.mkt, S.etfs.dd, S.extras | Vedi §3 |
| M3 | Budget opportunistico | `used`/`residuo` 1173, ACT `reg` 3353, `delx` | V3 `budgetBox`, V4 (2 punti), V1 promo | S.budget, S.extras | V3 |
| C1p | PAC: rate e avanzamento | `pacStats` 1176, `nextPac` 1184 | V4, V1 (obiettivo, promo, roadNotes), `payday` | PLAN, S.done, S.pre | «Segna rata» (`gorata`), spunta `done` |
| G1 | Obiettivi 2027 e finale | Inline in `goalsHtml` 2775 **e** copiata in `rpGoalsCalc` 3936 | V1, report | S.cashTarget, S.emeStart, PAC_TARGET, S.goal | — |
| G2 | Simulatore e proiezione | `simulate` 1200, `projectAll` 1205, `carIdx` 1199 | V5, V1 (data stimata, «cosa la anticipa») | S.saving, S.ret, S.car, S.carOn, S.carDate | V5 |
| A1 | Buste paga (Claude o manuale) | `importBusta` 1816, `validateBusta` 1804, `bustaFromForm` 2084, ACT `bustaok` 3408 | V2 `bustaBox`, con il form di revisione **inline** | IMP.buste | `bufile`, `budesk`, `buman`, `scanimp` |
| A2 | Estratti BancoPosta | `BP` 1312, `importBP` 1758, `mergeStmts` 1601 | V2 `bpBox` | IMP.stmts, IMP.movs | `bpfile`, `bpdesk`, `scanimp`, `scanall` |
| A3 | Estratto Trade Republic | `TR` 1441, `importTR` 1774 (anche da `importBP`) | V2 `trBox` | IMP | `trfile`, `trdesk`, `scanimp`, `scanall`, `bpfile` (se il PDF è TR) |
| A4 | Categorie, AI e movimenti | `movs` 1610, `aiCategorize` 1836 | V2 `mvBox` | IMP.ovr, IMP.ai | `mcat`, `aicat`, `aiok`, `aino` |
| A5 | Nuovi documenti | `scanDocs` 2247, `docKind` 2234, `REG`/`regLoad`/`regSave`/`regMark` 2238–2246, `importScanItem` 2271 | V7 `scanBox` 2518 | REG (`fin3_reg`, `App/importati.json`) | `scan`, all'avvio (`loadFolder`), avviso `docs` |
| A5b | Elenco PDF «Nella cartella Finanza» | `listDocs` 3586 → `A.docs.{bp,tr,bu}` | `bpBox`, `trBox`, `bustaBox` | Cartelle fisse, sola lettura | Automatico in `loadFolder` |
| A6 | Dati verificati di partenza | `D0` 1520 | Chip «report» | — | — |
| B1–B3 | Stipendio, riconciliazione, calendario | `stipList` 1661, `salary` 1673, `salaryLate` 1693, `incomeCal` 1700 | V2 | D0, IMP, S.inc.dov | — |
| B4 | Ferie, permessi, malattia | `leave` 2183 | V7 `leaveBox` 2431 **e** V2 `leaveMini` 2569 | IMP.buste, S.leave | `leavesave`, `leavedel` |
| C2 | Semaforo del protocollo | `protocol` 1713 | V2 `c2Box` | IMP, D0.prot | — |
| C3 | Rateizzazioni | `BP.plans`, inline in `vCash` 1863 **e** in `newPlans` 2193 | V2 `c3Box` e banner | IMP | — |
| C4 / C5 | Abbonamenti / contante | `subs` 2123 / `cashWeeks` 2145 | V7 `subsBox` 2447 / `cashBox` 2461 | IMP | — |
| C6 / D1 | Tasso di risparmio / risparmio misurato | `monthStats` 1636, `measuredSaving` 1720 | V2 `c6Box` e `d1Box`, V5 `d1Mini` | IMP, S.saving | `usemeas` (2 punti) |
| D2 | Fondo auto | `carFund` 2158 | V7 `carBox` 2474 (importo, data, voci) **e** V5 (importo, on/off) | S.car, S.carDate, S.carIds, S.carOn | — |
| D3 | Registro crediti | `credStats` 2167, `credEdit` 2576, ACT `cradd`/`crdel*`/`cralign` | V7 `credBox` 2499 | S.cred, voce `cat:'cre'` | Avviso `cred` |
| D4 | Interessi | `interest` 2170 | V7 `d4Box` 2487 (+ interessi in `trBox`) | S.d4, IMP (TR) | — |
| E1 | Report mensile | `e1Md` 2283, `e1Save` 2313, `e1Free` 2320 | V7 `e1Box` 2535 | Tutto | `e1k`, `e1copy`, `e1save`, `e1ok` |
| E2 | Avvisi e notifiche | `alerts` 2212, `todo` 2222, `checkNotify` 3672, `notify` 3671, `NTF_T` 2109 | `todoBox` (V1, V7), `ntfBox` (V7), passo 6 di `#cfg` | S.ntf, S.ntfSent, S.notified, S.reminded | Timer da 60 s, `refreshMarket` |
| E3 | Chiedi ai tuoi dati | `askTools` 2329, `askSend` 2357 | V7 `askBox` 2546, `paintChat` 2558 | Sola lettura | `ask`, `askex`, `askstop`, Invio |
| E4 | Giorno di paga | `payday` 2196 | V7 `payBox` 2422 | S.pay | `pay`, avviso `pay` |
| R1 | **Report completo** (modal `#rpm` 884) | `rpModel` 4117, `rpSec*` 3949–4108, `rpMd` 4184, `rpTables` 4209, `zipStore` 4237, `rpFile` 4257, `rpDownload` 4345, `rpWrite` 4357, stampa ACT `rpprint` 4386 | `rpHtml` 4281, `rpOpen` 4330 | A.rp (`fin3_rp`) → `Report e Analisi/Report completo AAAA-MM-GG.*`, downloads | `rpmodal` da V1 2709, V6 3165, V7 2542 |
| R2 | **Stato app finanze.md** | `reportMd` 3604 | Nessuna (scritto in automatico) | → `Report e Analisi/Stato app finanze.md` | `saveFolder` 3631 dopo ogni `persist` |
| R3 | Storico CSV | `writeHist` 3625, `parseCSV` 3570, `histData` 2825 | V1 grafico, report | A.hist ↔ `App/storico_patrimonio.csv`, S.snaps | Automatico |
| R4 | Stato su file | `saveFolder` 3631, `loadFolder` 3574 | Nessuna | `App/stato_finanze.json` | Automatico |
| R5 | Elenco Report e Analisi | `listReports` 3593 | V6 `deskBox` (apri file) | A.reports | `openfile`, `reload` |
| R6 | Salva nell'app (artefatto) | ACT `publish` 3379 | V6 | S + IMP facoltativo (`pubex`) → `#state` | V6 |
| R7 | Copia / importa JSON, ripristino | ACT `copy` 3369, `import` 3374, `reset` 3365 | V6 | S | V6 |
| R8 | Apri cartella / piano PAC | ACT `openfolder` 3394, `openplan` 3395 | V6 `deskBox`, header di V4, passo 3 di `#cfg` | — | 3 + 2 punti |
| K1 | **Configura automazioni** (modal `#cfg` 883) | `cfgSteps` 3699, `cfgHtml` 3734, `cfgOpen` 3811, ACT `cf*` 3826+, `startAuto` 4415, `activate` 4427, `deactivate` 4433 | 6 passi: dove gira, permessi, cartella, fonti prezzi (ticker, ISIN, Twelve Data, chiave), frequenza, notifiche | S.folder, S.etfs, A.tdKey, S.auto, S.ntf, A.perm | Pillola `#hstat` (ogni vista), `cfLink` V6, banner V3 |
| K2 | Desktop: icona, badge, tray | `drawIcon` 3649, `updateDesk` 3662 | Dock, badge con la % dell'obiettivo, tray (patrimonio, %, Apri, Aggiorna mercato) | totals | Automatico dopo `persist` |
| K3 | Installazione | ACT `install` | V6 `deskBox` **e** passo 1 di `#cfg` (`cfinstall`) | A.install | 2 punti |

### 1.4 Azioni rapide e scorciatoie attuali

| Elemento | Riga | Effetto |
|---|---|---|
| FAB centrale (`center`) | 2612, 3349 | Aggiorna i prezzi. Nel browser apre V3 e mette il focus sul drawdown manuale |
| Q1 «Aggiorna prezzi» | 2684 | Uguale al FAB |
| Q2 «Segna rata» (`gorata`) | 2685, 3351 | Apre V4 con il focus sulla prossima rata |
| Q3 «Trigger» | 2686 | Apre V3 |
| Q4 «Simulatore» | 2687 | Apre V5, che è anche la voce 5 della nav |
| Campanella | 2679 | Apre V7 › Il mese. Il pallino si accende con `todo()` senza `eme`, oppure con il trigger |
| Avatar | 2676 | Apre V6 |
| Pillola di stato | 2654 | Apre `#cfg` |

---

## 2. Gestione dei documenti: dove sta oggi

Le operazioni sui documenti sono sparse in **4 viste, 2 modal e 4 scritture automatiche**, con **3 meccanismi di elenco** e **3 generatori di report**.

| Operazione | Dove si fa oggi | Funzione · riga |
|---|---|---|
| Scegliere un PDF BancoPosta dal dispositivo | V2 › Estratti BancoPosta | `bpfile` → `importBP` 1758 |
| Scegliere un PDF Trade Republic | V2 › Estratto TR (anche da `bpfile`) | `trfile` → `importTR` 1774 |
| Scegliere una busta in PDF o inserirla a mano | V2 › Buste paga | `bufile`/`buman` → `importBusta` 1816 |
| Rivedere e confermare una busta | Form inline in `bustaBox` 1947 (V2). Da V7 si arriva con `go('cash')` | `bustaFromForm` 2084, ACT `bustaok` 3408 |
| Elencare i PDF della cartella, prima lista | `bpBox`/`trBox`/`bustaBox`, «Nella cartella Finanza» | `listDocs` 3586 (cartelle fisse, buste solo dell'anno in corso e del precedente) |
| Elencare i PDF della cartella, seconda lista | V7 › Nuovi documenti | `scanDocs` 2247 (ricorsiva fino a 4 livelli, con REG) |
| Capire se un PDF è «già importato» | Liste di V2: per nome file (`have=new Set(IMP.stmts.map(s=>s.fname))`) · V7: con REG (nome, dimensione, mtime) | 1936, 1948, 2588 contro 2247 |
| Importare dalla cartella | V2: `bpdesk`/`trdesk`/`budesk` (non aggiornano REG) · V7: `scanimp`/`scanall` (aggiornano REG) | 3402–3404, 3449–3455 |
| Ignorare o segnare come visto | Solo V7 | ACT `scanign` |
| Elenco degli estratti importati e rimozione | V2 (BP e TR separati) | `delst`/`delstok` |
| Elenco delle buste salvate ed eliminazione | V2 | `delbu` |
| Report mensile (anteprima, copia, salva .md) | V7 › Documenti e AI | `e1Md` 2283, `e1Save` 2313 |
| Report completo (PDF, HTML, MD, CSV, ZIP) | Modal `#rpm`, aperto da V1, V6 e V7 | `rpModel` 4117 … `rpWrite` 4357 |
| Stato app finanze.md | Scritto a ogni `persist`, invisibile | `reportMd` 3604, `saveFolder` 3631 |
| Storico CSV | Scritto in automatico, letto per V1 | `writeHist` 3625, `parseCSV` 3570 |
| `App/*.json` (stato, movimenti, buste, importati) | Automatico | `saveFolder`, `saveImpFolder` 1584, `regSave` 2240, `loadFolder` 3574, `loadImpFolder` 1591, `regLoad` 2239 |
| Elenco di Report e Analisi e apertura | V6 › Cartella Finanza | `listReports` 3593, `openfile` |
| Apri cartella | V6 e passo 3 di `#cfg` | `openfolder` 3394 |
| Apri il piano PAC | V6 e header di V4 | `openplan` 3395 |
| Salva nell'app, Copia JSON, Importa JSON, Ripristina | V6 › Salvataggio e dati | 3369–3393 |
| Privacy dell'export | Due interruttori indipendenti: `pubex` (Salva nell'app, default «escludi») e `rp.mov`/`rp.bud` (report, default «escludi») | `A.pubIncl`, `A.rp` |

**Dove la dispersione fa danni:**
1. **Due scansioni della cartella** (`listDocs` e `scanDocs`) con regole diverse: profondità, filtro CU, anni delle buste. Lo stesso PDF può risultare «da importare» in una lista e «importato» nell'altra.
2. **Due criteri di «già importato»**: nome file contro REG. Un import da `bpdesk` non chiama `regMark`, quindi il file torna in REG solo al prossimo `scanDocs`, per nome. Se due file hanno lo stesso nome in cartelle diverse, il criterio per nome sbaglia.
3. **Sette punti d'ingresso per tre pipeline** (`bpfile`, `trfile`, `bufile`, `bpdesk`, `trdesk`, `budesk`, `scanimp`/`scanall`). Il riconoscimento del tipo è sparso tra `importBP`, che passa a TR, e `docKind`, che decide in base al percorso.
4. **La revisione della busta è legata a V2.** Da V7 l'import di una busta cambia vista (`go('cash')` in `importScanItem` 2271) e lo stato di collegamento sta in `A.pendBu`.
5. **Tre generatori di report** (`e1Md`, `rpModel` con `rpMd`, `reportMd`) ricalcolano ciascuno patrimonio, obiettivi, PAC e crediti. Usano tre avvisi diversi (`W` in `e1Md`, `RP_W`, `'⚠️ da verificare'` in `reportMd`) e tre vocabolari di fonte (`SRCL`, `RPS`, testo libero). Due funzioni di nome libero quasi identiche: `e1Free` 2320 e `rpFree` 4356.
6. **I file prodotti sono in un'altra vista.** Per aprire un report appena creato bisogna andare in V6 › Report e Analisi (`listReports` si aggiorna da `e1Save` e `rpWrite`), mentre il report si crea in V7 o nel modal.
7. `leaveMini` (ferie) sta dentro la sezione «Documenti» di V2, anche se non è un documento.

---

## 3. Matrice delle sovrapposizioni

Gravità: **L** = logica duplicata (calcoli o regole riscritti), **U** = UI duplicata (stesso campo o controllo in più punti), **I** = solo informativa (lo stesso dato mostrato più volte, una sola sorgente). Rischio: probabilità che due punti mostrino valori diversi o che una modifica ne aggiorni uno solo.

| # | Cosa | Dove compare | Gravità | Rischio di incoerenza |
|---|---|---|---|---|
| O1 | Ticker, ISIN, simbolo Twelve Data | V6 `vSet` 3141 e passo 4 di `#cfg` 3755 | U | Basso per i dati (stesso `data-bind`), alto per la manutenzione: validazioni e testi da tenere allineati in due punti |
| O2 | Chiave Twelve Data e mostra/nascondi | V6 (`p-key`, `showkey`) e `#cfg` (`cf-key`, `cfshowkey`) | U | Basso. Due ACT diverse per lo stesso compito |
| O3 | Percorso della cartella | V6 `deskBox` (`p-folder`) e passo 3 di `#cfg` (`cf-folder`, con «Verifica») | U | Medio: la verifica c'è solo nel modal, «Ricarica» solo in V6 |
| O4 | Permessi, attivazione, installazione | V6 `deskBox` (`activate`, `manage`, `install`), passo 1–2 di `#cfg` (`cfreq`, `cfman`, `cfinstall`), link in `ntfBox` | U + L | Medio: `activate` 4427 e `cfreq` 3827 sono due percorsi di richiesta permessi con esiti e messaggi diversi |
| O5 | Interruttori delle notifiche | V7 `ntfBox` e passo 6 di `#cfg` (stessa `ntfList`) | U | Basso |
| O6 | Apri cartella / piano PAC | V6, `#cfg` passo 3, header di V4 | U | Basso |
| O7 | Quote possedute per ETF | V3 `etfCard` (`mq-k`) e V6 ETF (`eq-k`) | U | Medio: con FONTI.md la quantità diventa un'osservazione (A da estratto TR, B manuale): due campi liberi la scavalcano |
| O8 | Valore delle voci | V6 CRUD, `applyQuotes` (automatico), `cralign` (dal registro crediti) | L | **Alto**: tre scrittori di `S.assets[].v` senza data né fonte. È il problema che FONTI.md risolve |
| O9 | Crediti: voce contro registro | Voce `cat:'cre'` in V6 (600 €), `S.cred` in V7 (300 €), avviso `cred`, `cralign` | L | **Alto**: due verità, riallineate solo a mano |
| O10 | Report mensile contro report completo | `e1Md` 2283 contro `rpModel` 4117 (+`rpMd`). Pulsanti separati in `e1Box` | L | **Alto**: stessi blocchi (entrate, spese, patrimonio, obiettivi, fondo auto, crediti, interessi) calcolati due volte, con formati e avvisi diversi |
| O11 | Stato app finanze.md | `reportMd` 3604, terzo generatore | L | Alto: non usa né le fonti né le sezioni del report completo |
| O12 | Stato degli obiettivi | `goalsHtml` 2775 (inline) e `rpGoalsCalc` 3936 (copia) | L | **Alto**: stesse formule (eExp, due, lateN, adv) copiate. Una correzione in un punto non arriva all'altro |
| O13 | Avvisi: elenco e filtri | `alerts` 2212 → `todo` 2222 → `todoBox(false)` filtra `sal` e `trig`; campanella `todo().filter(k!=='eme')` 2670; Profilo `todo().length` 3120; notifiche `alerts()` con filtro `recent` 3676 | L | **Alto**: tre conteggi diversi per lo «stesso» numero di avvisi |
| O14 | Stipendio non arrivato | `alerts`, banner in `vCash` 1870 (testo proprio), `lateBanner` 2078 (V1), pallino in `paintNav` 2620, notifica | L + U | Medio: il banner di V2 e il pallino ricalcolano `salaryLate()` invece di leggere l'avviso |
| O15 | Nuova rateizzazione | Calcolo inline in `vCash` 1863 e `newPlans` 2193, che lo dice nel commento: «stessa regola» | L | Medio |
| O16 | Trigger PAC | Banner V1 2689, promo pm2 V1 2719, tile ETF V1, `trigBox` V3, stato in `etfCard`, pallino nav (mkt), pallino campanella, `nextPacHtml`, `payday`, checklist c3/c4, notifica, promemoria del 15, `reportMd`, `rpSecMkt` | I (la logica è una, `triggerState`) + U | Basso per i valori, alto il rumore: in V1 lo stesso trigger compare 3 volte (banner, promo, tile) |
| O17 | Trigger e budget tra Mercati e PAC | Registrazione dell'extra in V3 `budgetBox`. Residuo e ripartizione in V4. Rata maggiorata in V1 e `payday` | U | Medio: l'azione sul piano (extra) sta nella vista dei prezzi |
| O18 | Aggiorna prezzi | FAB, Q1, `refresh` in V3, tray | I (una funzione) | Basso. Q1 e FAB sono lo stesso comando |
| O19 | Simulatore | Q4 e voce 5 della nav | U | Basso: occupa uno slot di navigazione |
| O20 | Fondo auto contro auto del simulatore | V7 `carBox` (importo `car-goal`, data `car-date`, voci) e V5 (slider `sl-car`, `carOn`) sugli stessi `S.car`/`S.carDate` | U | Medio: la data si cambia solo in V7, l'on/off solo in V5; `carFund` ignora `carOn` |
| O21 | Risparmio misurato | V2 `d1Box` 1923 (con simulazione) e V5 `d1Mini` 3085; `usemeas` in entrambe; statCard «Risparmio medio» in V2 | U | Basso per i valori, ma la simulazione «con il valore misurato» c'è solo in V2 |
| O22 | Ferie e permessi | V2 `leaveMini` e V7 `leaveBox` | U | Basso |
| O23 | Interessi TR | V7 `d4Box` e riepilogo interessi in `trBox` | I | Basso |
| O24 | Parametro obiettivo | V6 `p-goal` e slider in V5 | U | Basso |
| O25 | Fondo di emergenza | Tile V1, obiettivo V1, avviso `eme` (porta a V6), checklist PAC c8, soglia in V6 | I + U | Medio: la soglia sta in V6, lo stato in V1, la «cosa da fare» in V4 |
| O26 | Voci del patrimonio | Griglia e elenco con ricerca in V1, CRUD in V6, report | I | Basso, ma V1 ha due rappresentazioni della stessa lista |
| O27 | Strumenti contro Profilo | Il riquadro Strumenti in V6 duplica i gruppi di V7; con V7 aperta la nav evidenzia Profilo | U | Medio per l'orientamento |
| O28 | Accesso al report completo | 3 pulsanti (V1, V6, V7) | U | Basso |
| O29 | Infrastruttura dei modal | `cfgOpen`/`cfgClose`/`cfStep` contro `rpOpen`/`rpClose`/`rpStep`; focus trap condivisa solo in parte | L | Medio: due implementazioni dello stesso pattern |
| O30 | Conferme inline | `A.del`, `A.delSt`, `A.delCr`, `A.resetAsk`, `e1Ask`, `rp.ask` | L | Basso |
| O31 | Vocabolario delle fonti | `SRCL` 1543, `RPS` 3878, testo di `reportMd` | L | **Alto** rispetto a FONTI.md: tre etichettature da sostituire con il chip unico |
| O32 | Privacy dell'export | `pubex` (Salva nell'app) e `rp.mov`/`rp.bud` (report) | U | Medio: due politiche per gli stessi dati sensibili |
| O33 | Doppia lista dei PDF | `listDocs` contro `scanDocs` (§2) | L | **Alto** |
| O34 | Dati della cartella in V6 | Elenco di Report e Analisi in V6, ma i report si creano in V7 e `#rpm` | U | Medio |

---

## 4. Architettura proposta

Principio: **ogni dato ha un solo modulo proprietario**, l'unico che lo scrive. Ogni responsabilità ha una sola UI completa. Le altre viste mostrano un riassunto in sola lettura e un collegamento con contesto (§5). I moduli restano sezioni dello stesso file, con un oggetto namespace (`Doc`, `Alert`, `Src`…) al posto delle funzioni globali sparse.

```
                ┌───────────── Nav / Router (#route) ─────────────┐
 Panoramica ──► sola lettura + scorciatoie (nessun calcolo proprio)
                │
  ┌──────────┬──┴───────┬───────────┬────────────┬─────────────┐
  Fonti    Entrate    Investimenti  Obiettivi    Documenti     Assistente
 (valori)  e spese   (Mercati+PAC)  (+fondo auto) (hub file)    (chat AI)
  └────┬─────┴────┬──────┴─────┬───────┴──────┬─────┘
     Avvisi (centro unico) ◄── tutti producono avvisi, nessuno li disegna da solo
     Impostazioni (modal) ◄── tutti leggono, solo il modal scrive la configurazione
     Report (motore unico) ◄── Documenti lo espone; tutti forniscono sezioni
```

### 4.1 Documenti (hub) · route `#documenti`

- **Responsabilità.** Tutto ciò che entra nell'app da un file o ne esce come file:
  1. **Importa**: un solo ingresso (file dal dispositivo o dalla cartella) con riconoscimento automatico del tipo: estratto BP, estratto TR, busta o altro.
  2. **Nuovi documenti**: scansione unica della cartella, con REG come unico criterio di «importato».
  3. **Revisione della busta**: diventa un modal `#rev`, fuori da V2.
  4. **Archivio importati**: estratti BP e TR con periodo, numero di movimenti, quadratura e rimozione; buste con mese, netto, stato dei controlli ed eliminazione; ignorati e visti.
  5. **Report**: un solo motore con modalità `mensile`, `completo` e `stato`.
  6. **File della cartella**: Report e Analisi con apri e mostra, apri cartella, apri il piano PAC.
  7. **Dati**: Salva nell'app, Copia JSON, Importa JSON, Ripristina, con **una sola politica di privacy**.
- **Dati di proprietà.** IMP (`stmts`, `movs` grezzi, `buste`) e la scrittura di `App/movimenti.json` e `App/buste_paga.json`. REG (`App/importati.json`). A.docs e A.scan, unificati. A.reports. A.rp, che diventa `Doc.reportOpts`. La privacy dell'export (`S.exportPriv = {movs:false, buste:false}`, unico per publish e report). I file `Report e Analisi/Report * .*` e `Stato app finanze.md`.
- **API interne.**
  - `Doc.scan({manual})`: unisce `listDocs` 3586 e `scanDocs` 2247. Restituisce `[{rel, n, kind, status:'nuovo'|'modificato'|'importato'|'ignorato'|'visto', size, mt}]`.
  - `Doc.list({kind?, status?})`, per i riassunti delle altre viste.
  - `Doc.import(src, {kindHint?})`, con `src` = `File` o `{path}`. Fa `detectKind` (un solo punto: testo pdf.js con `TR.isTR`/BP, oppure percorso con `docKind`) e chiama `importBP`/`importTR` o apre `Doc.reviewBusta`. Chiama **sempre** `regMark` e, dopo FONTI, `Src.observe(...)` e `Src.changes()` per il riquadro «Cosa è cambiato».
  - `Doc.reviewBusta(bytes|null, fname)`: apre il modal `#rev` (oggi inline in `bustaBox` 1947).
  - `Doc.archive()`: estratti, buste e REG per l'elenco. `Doc.removeStatement(id)`, `Doc.removeBusta(id)`.
  - `Doc.coverage()`: periodi coperti per conto, per le note («dati fino al…») in V2 e nei report.
  - `Report.build({mode, month?|period?, secs?, priv})` → modello (`rpModel` 4117). `Report.render(model, fmt)` → md, html, csv, zip, json (`rpFile` 4257). `Report.save(name, file)` (`rpWrite` 4357 + `rpFree` 4356; sparisce `e1Free`). `Report.open(opts)` apre il modal con un preset.
    - `mode:'mensile'` = `period:{f:k,t:k}` + sezioni `inc, exp, pat, obj, car, cred, int` + checklist di paga. Sostituisce `e1Md` 2283.
    - `mode:'stato'` = sezioni `pat, mkt, pac, sav` in Markdown, scritto da `saveFolder` 3631. Sostituisce `reportMd` 3604.
  - `Doc.openFolder(sub?)`, `Doc.openFile(rel)`, `Doc.openPlan()`.
  - `Doc.exportJSON()`, `Doc.importJSON(txt)`, `Doc.publish()`, `Doc.reset()`.
- **Nelle altre viste.** Solo un collegamento con contesto. V2: riga «Estratti fino al 30/06/2026 · Importa estratto ›» al posto di `bpBox`/`trBox`/`bustaBox`. V1: voce «N documenti nuovi» negli Avvisi. Obiettivo, Investimenti e Fonti: «Esporta» → `Report.open` con un preset.

### 4.2 Avvisi (centro unico) · route `#avvisi`

- **Responsabilità.** Un solo elenco di avvisi. Ogni superficie è una vista filtrata dello stesso elenco, senza calcoli propri.
- **Dati di proprietà.** `S.ntfSent`, `S.notified`, `S.reminded`, uniti in `S.alertSent[k]=YYYY-MM`. La regola di consegna «max 1 per tipo al mese». Le preferenze `S.ntf` restano nel modal Impostazioni, che le scrive; Avvisi le legge.
- **Modello.** `Alert.list()` → `[{id, k, lv:'ko'|'wa'|'ac'|'mu', t, b, route, owner, banner:bool, notify:bool, month}]`. Lo alimentano i **produttori** dei moduli:
  - Entrate: `sal` (da `salaryLate`), `rate` (da `newPlans`; si elimina il calcolo inline in `vCash` 1863), `bud`, `pay`;
  - Investimenti: `trig` e `rem15`, il promemoria del 15, oggi fuori elenco in `checkNotify` 3681;
  - Obiettivi: `eme`, che oggi porta a V6 e porterà a `#obiettivi-emergenza`;
  - Documenti: `docs`;
  - Fonti: `stale` (voce da aggiornare), `disc` (discrepanza A contro B/C), `cred` (diventa una discrepanza di Fonti).
- **Superfici** (tutte leggono `Alert.list()`):
  - **Da fare** in V1: le prime 4, ordinate per livello. Nessuna esclusione ad hoc, perché il banner non esiste più come elemento separato (vedi sotto).
  - **Campanella**: conteggio = `Alert.list().length`, lo stesso numero ovunque (Profilo, campanella, titolo di `#avvisi`, tray).
  - **Banner**: un solo componente `Alert.banner(route)`, che mostra in cima alla vista proprietaria l'avviso `banner:true` di livello più alto con `owner === route`. Sostituisce il banner trigger di `vHome` 2689, `lateBanner` 2078 e i due banner in `vCash` 1870–1873. In V1 niente banner: c'è «Da fare».
  - **Pallini della nav**: `Alert.dot(navId)` = esiste un avviso `ko|ac` con `owner` in quella voce. Sostituisce la logica in `paintNav` 2614.
  - **Notifiche desktop**: `Alert.deliver()` = `checkNotify` 3672 su `Alert.list().filter(a=>a.notify && S.ntf[a.k])`. Il filtro `recent` di `bud` entra nel produttore (`notify:false` se il mese non è recente).
  - **Tray**: una riga «N avvisi» nel menu di `updateDesk` 3662, facoltativa.
- **API.** `Alert.register(k, producerFn)`, `Alert.list()`, `Alert.count()`, `Alert.banner(route)`, `Alert.dot(navId)`, `Alert.deliver()`.
- **Vista `#avvisi`.** L'elenco completo, con «Apri» sulla route di ciascun avviso e il link «Notifiche: gestisci › `#impostazioni-notifiche`». Al posto dei due riquadri di V7 (`todoBox(true)` e `ntfBox`).

### 4.3 Impostazioni (unica sede) · modal `#cfg`, route `#impostazioni`

- **Responsabilità.** Tutta la configurazione tecnica, in un posto solo: dove gira e installazione, permessi, cartella, fonti prezzi (ticker, ISIN, Twelve Data, chiave), aggiornamento automatico, notifiche (on/off per tipo e prova), **aspetto** (tema) come passo 0 o sezione finale «Preferenze».
- **Dati di proprietà.** `S.folder`, `S.etfs[k].tick/isin/td`, A.tdKey (`fin3_td`), `S.auto`, `S.ntf`, `S.theme` (`fin3_theme`), A.perm, A.install.
- **API.** `Cfg.open(step?)`, dove `step` è `'permessi'|'cartella'|'fonti-prezzi'|'aggiornamento'|'notifiche'|'aspetto'` e porta lo scroll e il focus sul passo. `Cfg.status()`, cioè `cfgSteps` 3699, per la pillola `#hstat`. `Cfg.requestPermissions()`: un solo percorso che unisce `activate` 4427 e `cfreq` 3827. `Cfg.setTheme(m)`.
- **Da togliere altrove.** In V6: ETF ticker/ISIN/Twelve Data (3141–3146), chiave (3150–3153), cartella e permessi di `deskBox` 3175, `install`. In V7: `ntfBox`. Al loro posto un riepilogo in sola lettura («Automazioni attive · prezzi alle 10:37 · Configura ›»). Il pulsante `#thm` della Panoramica resta come **scorciatoia** registrata (§5) che chiama `Cfg.setTheme`.

### 4.4 Fonti (proprietario dei valori del patrimonio) · route `#fonti`

- **Responsabilità** (FONTI.md): registro delle osservazioni, regola del valore corrente, livelli A/B/C, freschezza, discrepanze, collegamento voce ↔ fonte, CRUD delle voci (nome, categoria, collegamento), **quote ETF**, **registro crediti** (fonte della voce Crediti), interessi del conto remunerato (calcolo C sulla voce Saldo), riepilogo «Cosa è cambiato».
- **Dati di proprietà.** `S.obs` (nuovo), `S.assets` (anagrafica delle voci: il valore diventa derivato), `S.etfs[k].qty`, che diventa un'osservazione di quantità, `S.cred`, `S.d4`.
- **API.**
  - `Src.current(voceId)` → `{v, lv, src, date, obs, stale, disc}`;
  - `Src.totals()`, che sostituisce `totals` 1164 per tutti, report compresi;
  - `Src.observe({voce, valore, data_riferimento, fonte, livello, documento?, nota})`;
  - `Src.history(voceId)`, `Src.reliability()` (barra A/B/C della Panoramica), `Src.stale()` e `Src.discrepancies()` (producono avvisi);
  - `Src.chip(meta)`: **chip unico**, sostituisce `srcChip` 1546, `RPS` 3878 e la colonna «Nota» di `reportMd`;
  - `Src.creditOpen()`, cioè `credStats` 2167; `Src.interest()`, cioè `interest` 2170.
- **Scrittori ammessi di valori.** Solo `Src.observe`, chiamato da `Doc.import` (A), da «Aggiorna valore» (B), da `applyQuotes` 3549 (C, quote × prezzo) e dal registro crediti (B). Spariscono `cralign` e l'input libero `assets.*.v` di V6.

### 4.5 Ruoli delle viste esistenti

| Modulo / vista | Responsabilità (proprietario di…) | Cosa perde | Cosa mostra degli altri (sola lettura + link) | API esposte |
|---|---|---|---|---|
| **Panoramica** `#home` | Nulla di proprio: solo composizione | La logica inline di `goalsHtml` 2775 (passa a `Goal.status()`), `lateBanner`, il banner trigger, l'elenco voci con ricerca (va in `#fonti`), la CTA Report (diventa scorciatoia), una delle due rappresentazioni del trigger | Patrimonio (`Src.totals`, affidabilità A/B/C), Da fare (`Alert.list` top 4), tile categorie (→ `#fonti-categoria-*`), strada e obiettivi (`Goal.status`), prossimo PAC (`Pac.next`), storico (`Src.history`) | Nessuna |
| **Entrate e spese** `#entrate` | Stipendio B1–B3, protocollo C2, rateizzazioni C3, abbonamenti C4, contante C5, tasso di risparmio C6, categorie e movimenti A4 (le scelte `IMP.ovr`/`IMP.ai`), giorno di paga E4, ferie B4, calcolo `measuredSaving` | Le card documenti (`bpBox`, `trBox`, `bustaBox`), il banner inline, `d1Box` (passa a Obiettivi) | Copertura documenti (`Doc.coverage` + «Importa ›»), riga «Risparmio misurato 1.192 €/mese · Usa nel simulatore ›» | `Cash.salary()`, `Cash.monthStats()`, `Cash.measuredSaving()`, `Cash.plans()`, `Cash.payday(k)`, `Cash.leave()`, produttori `sal`, `rate`, `bud`, `pay` |
| **Investimenti** `#investimenti` (unisce Mercati e PAC in due segmenti `#mercati`, `#pac`) | **Mercati**: prezzi, cache, drawdown manuale, frequenza effettiva. **PAC**: calendario, rate eseguite, checklist, **regola del 15**, budget opportunistico e registrazione dell'extra, ripartizione finale | V3 perde `budgetBox` e «Registra +200» (passano al segmento PAC), il campo quote (va in Fonti) e i campi ticker. V4 perde la checklist c8 (fondo di emergenza, va negli Obiettivi) | Valore investito (`Src`), «Configura fonti prezzi ›» (`Cfg.open('fonti-prezzi')`) | `Mkt.quote(k)`, `Mkt.refresh()`, `Mkt.dd(k)`, `Pac.stats()`, `Pac.next()`, `Pac.trigger()` (= `triggerState` 1193), `Pac.registerExtra()`, produttori `trig`, `rem15` |
| **Obiettivi** `#obiettivi` | Obiettivi 2027 (fondo di emergenza con soglia `S.cashTarget` e `S.emeStart`, PAC 7.200 € letto da `Pac.stats`), obiettivo finale (`S.goal`, `S.goalCre`), simulatore (`S.saving`, `S.ret`), **fondo auto** (`S.car`, `S.carDate`, `S.carOn`, `S.carIds`: un solo pannello), confronto risparmio misurato e simulatore (ex `d1Box` + `d1Mini`) | V6 «Parametri» (obiettivo, soglia, crediti nell'obiettivo), V7 `carBox` | Risparmio misurato (`Cash.measuredSaving`), valori (`Src.totals`) | `Goal.status()` (unisce `goalsHtml` e `rpGoalsCalc` 3936), `Goal.project()` (= `projectAll` 1205), `Goal.car()` (= `carFund` 2158, che rispetta `carOn`), produttore `eme` |
| **Fonti** `#fonti` | §4.4 | — | — | §4.4 |
| **Documenti** `#documenti` | §4.1 | — | — | §4.1 |
| **Avvisi** `#avvisi` | §4.2 | — | — | §4.2 |
| **Assistente** `#chiedi` | Chiedi ai tuoi dati (E3), con strumenti che chiamano solo le API pubbliche (`Src.totals`, `Cash.*`, `Goal.*`) | V7 `askBox` | — | `Ask.open(q?)` |
| **Profilo / Menu** `#menu` | Identità e indice delle sezioni secondarie: Documenti, Fonti, Avvisi, Chiedi, Impostazioni. Nessun campo proprio | Tutti i campi (§4.3, §4.4, §4.1) | Riepilogo automazioni (`Cfg.status`) | Nessuna |
| ~~**Strumenti**~~ | **Si scioglie**: Il mese va in Avvisi, Entrate (giorno di paga, ferie, abbonamenti, contante) e Impostazioni (notifiche). Patrimonio va in Obiettivi (fondo auto) e Fonti (crediti, interessi). Documenti e AI va in Documenti (nuovi PDF, report) e nell'Assistente | Tutto | — | — |

---

## 5. Collegamenti e scorciatoie

### 5.1 Registro delle route (hash)

Regola degli artefatti: solo `#nome` con lettere, cifre e trattini. Quindi **niente `/`**: `#fonti/voce-x` diventa `#fonti-voce-x`. Il router legge `location.hash` (`hashchange`) e lo divide in `[modulo]-[sotto]-[parametro]` con una **tabella esplicita**, non con uno split generico, perché i parametri contengono trattini (id delle voci, date). Gli id dinamici passano per `slug()`: minuscole, `[a-z0-9-]`.

| Route | Modulo › sezione | Parametro |
|---|---|---|
| `#home` | Panoramica | — |
| `#entrate` · `#entrate-stipendio` · `#entrate-riconciliazione` · `#entrate-spese` · `#entrate-protocollo` · `#entrate-rate` · `#entrate-abbonamenti` · `#entrate-contante` · `#entrate-paga` · `#entrate-ferie` · `#entrate-movimenti` | Entrate e spese › sezione | — |
| `#entrate-mese-AAAA-MM` | Entrate e spese › C1 sul mese | mese |
| `#investimenti` · `#mercati` · `#mercati-n` / `-w` / `-e` | Investimenti › Mercati › card ETF | chiave ETF |
| `#pac` · `#pac-rata-N` · `#pac-trigger` · `#pac-budget` · `#pac-checklist` | Investimenti › PAC | numero della rata (0–12) |
| `#obiettivi` · `#obiettivi-emergenza` · `#obiettivi-pac` · `#obiettivi-finale` · `#obiettivi-simulatore` · `#obiettivi-auto` · `#obiettivi-risparmio` | Obiettivi › sezione | — |
| `#fonti` · `#fonti-voce-ID` · `#fonti-voce-ID-aggiorna` · `#fonti-categoria-eme` / `-sal` / `-inv` / `-cre` · `#fonti-crediti` · `#fonti-interessi` · `#fonti-discrepanze` · `#fonti-cambiamenti` | Fonti | id della voce, categoria |
| `#fonti-oss-ID` | Fonti › osservazione (dal chip) | id dell'osservazione |
| `#documenti` · `#documenti-importa` · `#documenti-importa-bp` / `-tr` / `-busta` · `#documenti-nuovi` · `#documenti-archivio` · `#documenti-file` · `#documenti-dati` | Documenti | tipo suggerito |
| `#report-mensile-AAAA-MM` · `#report-completo` · `#report-completo-SEZ` | Documenti › modal Report con preset | mese, sezione preselezionata |
| `#avvisi` · `#avvisi-K` | Avvisi (con evidenza) | tipo di avviso |
| `#impostazioni` · `#impostazioni-permessi` / `-cartella` / `-fonti-prezzi` / `-aggiornamento` / `-notifiche` / `-aspetto` | Modal `#cfg` al passo | passo |
| `#chiedi` | Assistente | — |
| `#menu` | Profilo / Menu | — |

Le route dei modal (`#impostazioni-*`, `#report-*`, revisione busta) aprono il modal sopra la vista corrente e chiuderlo riporta l'hash precedente con `history.back` o `replaceState`. `data-goto` + `data-g` (19 punti) diventano `data-route="…"`. `go(tab)` 3344 diventa `Route.go(hash, {focus})`, con il focus sul primo elemento della sezione (come fa oggi `gorata`).

### 5.2 Mappa dei collegamenti: da → a → contesto

| Da (vista › elemento) | A (modulo › azione) | Parametro / contesto |
|---|---|---|
| Panoramica › tile Emergenza | Fonti › categoria | `#fonti-categoria-eme` (oggi V6) |
| Panoramica › tile Saldo / Investimenti / Crediti | Fonti › categoria | `#fonti-categoria-sal` / `-inv` / `-cre` |
| Panoramica › tile ETF | Investimenti › Mercati › card | `#mercati-n` (w, e) |
| Panoramica › «Tutte le voci» / «Modifica» | Fonti › elenco | `#fonti` |
| Panoramica › barra di affidabilità A/B/C | Fonti › filtro per livello | `#fonti` + filtro C/da aggiornare |
| Qualsiasi chip di fonte | Fonti › osservazione | `#fonti-oss-ID` (tooltip o tap = anteprima, clic = dettaglio) |
| Voce del patrimonio (qualsiasi elenco) | Fonti › dettaglio voce | `#fonti-voce-ID` |
| Voce «da aggiornare» (avviso `stale`) | Fonti › Aggiorna valore, oppure Documenti › importa | `#fonti-voce-ID-aggiorna`; se la fonte preferita è un estratto, `#documenti-importa-tr` |
| Discrepanza (avviso `disc`) | Fonti › voce con confronto | `#fonti-voce-ID` (con «Conferma questo valore» / «Usa il valore verificato») |
| Crediti da riconciliare (`cred`) | Fonti › crediti | `#fonti-crediti` |
| Da fare / Avvisi › stipendio in ritardo (`sal`) | Documenti › importa estratto | `#documenti-importa-bp` + nota «manca la competenza AAAA-MM» |
| Avviso nuova rateizzazione (`rate`) | Entrate › rateizzazioni | `#entrate-rate` |
| Avviso budget superato (`bud`) | Entrate › protocollo | `#entrate-mese-AAAA-MM` |
| Avviso trigger (`trig`) e promemoria del 15 | Investimenti › PAC › regola del 15 | `#pac-trigger` |
| Avviso fondo di emergenza (`eme`) | Obiettivi › emergenza | `#obiettivi-emergenza` (oggi V6) |
| Avviso documenti nuovi (`docs`) | Documenti › nuovi | `#documenti-nuovi` |
| Avviso giorno di paga (`pay`) | Entrate › giorno di paga | `#entrate-paga` |
| Campanella | Avvisi | `#avvisi` |
| Notifica desktop (clic) | Route dell'avviso | `a.route` (se `notification.show` supporta il clic, altrimenti `showWin` + route) |
| Tray › Aggiorna mercato / Apri | `Mkt.refresh()` / `showWin()` | — |
| Pillola `#hstat` | Impostazioni | `#impostazioni`, al primo passo non verde |
| Mercati › «Automazioni spente» | Impostazioni | `#impostazioni-permessi` |
| Mercati › errore di una fonte su un ETF | Impostazioni › fonti prezzi | `#impostazioni-fonti-prezzi` |
| Mercati › card ETF › quote | Fonti › voce collegata all'ETF | `#fonti-voce-ID` (campo in sola lettura in Mercati) |
| Mercati › chip «trigger» sulla card | PAC › regola del 15 | `#pac-trigger` |
| PAC › header «Apri il piano» | Documenti › apri file | `Doc.openPlan()` |
| PAC › checklist «registra l'utilizzo» | PAC › budget | `#pac-budget` |
| Entrate › riga copertura documenti | Documenti › importa | `#documenti-importa` (tipo dedotto dal conto mancante) |
| Entrate › B2 «busta da importare» (riga) | Documenti › revisione busta | `#documenti-importa-busta`, con il mese di competenza precompilato |
| Entrate › ferie «inserisci a mano» | Entrate › ferie | `#entrate-ferie` (unico pannello) |
| Entrate › «Usa nel simulatore» | Obiettivi › risparmio | `#obiettivi-risparmio` |
| Obiettivi › risparmio misurato › «dettaglio» | Entrate › tasso di risparmio | `#entrate-spese` |
| Obiettivi › fondo auto › voci | Fonti › voce | `#fonti-voce-ID` |
| Qualsiasi vista › «Esporta» | Documenti › Report | `#report-completo-SEZ` (preset sulla sezione della vista) |
| Documenti › report salvato | `Doc.openFile` / mostra nella cartella | percorso |
| Documenti › importazione completata | Fonti › Cosa è cambiato | `#fonti-cambiamenti` |
| Menu › Impostazioni / Documenti / Fonti / Avvisi / Chiedi | Modulo | route |

### 5.3 Azioni rapide (Panoramica) e pulsante centrale

Ogni scorciatoia è registrata in `SHORTCUTS = [{id, label, icon, run}]`. `run` chiama un'API pubblica, mai una logica locale.

| Azione rapida | Esegue | Note |
|---|---|---|
| **Importa** | `Route.go('#documenti-importa')` | Nuova: è l'operazione mensile più frequente |
| **Segna rata** | `Route.go('#pac-rata-'+Pac.next().i)` | Come oggi `gorata` |
| **Aggiorna valori** | Nell'app: `Mkt.refresh()`. Nel browser: `Route.go('#fonti')` filtrato su «da aggiornare» | Sostituisce «Aggiorna prezzi», doppione del FAB |
| **Report** | `Report.open({mode:'completo'})` | Toglie il riquadro CTA dalla Panoramica e i 3 pulsanti sparsi |

Pulsante centrale della nav (FAB, `data-act="center"`): apre un **foglio d'azione «Aggiungi»** con Importa documento, Aggiorna un valore (Fonti), Segna rata, Registra extra trigger, Aggiorna prezzi (solo nell'app). Oggi esegue solo `refreshMarket`, e Q1 fa la stessa cosa.

«Trigger» e «Simulatore» escono dalle azioni rapide: il trigger arriva dagli Avvisi o dalla promo «In programma», il simulatore è nella nav (Obiettivi).

---

## 6. Navigazione proposta

**Barra in basso: 4 voci + pulsante centrale**

| 1 | 2 | (centro) | 3 | 4 |
|---|---|---|---|---|
| **Panoramica** `#home` | **Entrate e spese** `#entrate` | **＋ Aggiungi** (foglio d'azione) | **Investimenti** `#investimenti` (segmenti Mercati / PAC) | **Obiettivi** `#obiettivi` |

**Menu secondario.** Lo apre l'avatar «F» della Panoramica, che oggi porta a V6; su desktop sta anche in un menu nell'header. Contiene **Documenti**, **Fonti**, **Avvisi** (con conteggio), **Chiedi ai tuoi dati**, **Impostazioni** (apre `#cfg`) e, in fondo, Aspetto come scorciatoia a `#impostazioni-aspetto`. La campanella resta nell'header come accesso diretto ad Avvisi.

**Motivazione.**
- Le 4 voci sono le **domande ricorrenti**: «come sto?», «cosa entra ed esce?», «come vanno gli investimenti?», «quando arrivo?». Mercati e PAC si fondono perché la regola del 15 lega già prezzi e piano (O16, O17), e il trigger diventa una sola sezione invece di tre.
- Documenti, Fonti e Avvisi sono **attività a evento** (una volta al mese, dopo un avviso, dopo un import). Si raggiungono dal pulsante centrale (Importa), dagli Avvisi (campanella, Da fare) e dai link con contesto (chip di fonte, tile). Non serve uno slot fisso.
- Strumenti sparisce (O27): con V7 aperta, oggi la nav evidenzia «Profilo» senza motivo.
- Il pulsante centrale diventa l'unico «crea/aggiorna» dell'app. Così spariscono le 4 vie per aggiornare i prezzi (O18) e la voce Simulatore doppia (O19).
- Accessibilità: si tiene la navigazione con le frecce di `bindEvents` 3302. Con `aria-current` sulle 4 voci, le route secondarie evidenziano la voce madre (Fonti → Panoramica, Documenti → nessuna, Impostazioni → nessuna).

---

## 7. Piano di refactoring

Ogni passo si rilascia da solo. Criteri comuni a tutti i passi: `node --check` passa; senza `claude` la console resta pulita e il totale vale **24.282,50 €**; `test_bp.js` e `test_tr.js` quadrano (443 e 212 movimenti); `shots*.js` gira senza errori; c'è una sola richiesta esterna al caricamento (il font).

| # | Passo | Funzioni toccate | Criteri di accettazione verificabili |
|---|---|---|---|
| 1 | **Router a hash** con il registro del §5.1. `data-goto`/`data-g` diventano `data-route`. `go()` resta come wrapper | `go` 3344, `bindEvents` 3251, `render` 2638, `fin3_tab`/`fin3_tg` | Ogni route del registro apre la vista e mette il focus sulla sezione. Indietro e avanti del browser funzionano. Aprire `#pac-rata-3` mette il focus su `#pd-3`. Nessun hash con `/` o caratteri fuori da `[a-z0-9-]` (grep sul file). `fin3_tab` letto una volta sola, per migrare |
| 2 | **Infrastruttura modal unica** `Modal.open(id, html, {back})` con trap, Esc, sfondo e inert | `cfgOpen` 3811, `cfgClose` 3819, `rpOpen` 4330, `rpClose` 4337, `trapTab` 3806, `showReceipt` 3322 | `#cfg`, `#rpm` e `#rcpt` usano la stessa funzione. I test di focus di v8 e v9 (60 Tab, Esc, sfondo, X, focus restituito) passano invariati |
| 3 | **Centro Avvisi**: `Alert.register` e i produttori; `todoBox`, campanella, pallini, banner e `checkNotify` diventano viste di `Alert.list()`. Il promemoria del 15 entra nell'elenco. Vista `#avvisi` | `alerts` 2212, `todo` 2222, `todoBox` 2402, `lateBanner` 2078, banner in `vHome` 2689 e `vCash` 1870–1873, `paintNav` 2614, `checkNotify` 3672, `newPlans` 2193 | Con i dati di test: il numero sulla campanella, il titolo di `#avvisi` e il conteggio del Menu coincidono. `salaryLate()` è chiamata solo dal produttore `sal` (grep: una chiamata fuori dalla definizione). Il calcolo inline delle rateizzazioni sparisce da `vCash`. Le notifiche simulate sono le stesse di v7 (3, nessun doppione al secondo controllo) |
| 4 | **Impostazioni uniche**: tolti da V6 i campi ETF e chiave, cartella, permessi, `install`; tolto `ntfBox` da V7; tema nel modal; un solo percorso permessi | `vSet` 3116, `deskBox` 3175, `ntfBox` 2416, `activate` 4427, ACT `cfreq` 3827, `showkey`/`cfshowkey` | `grep -c 'etfs.${k}.tick'` = 1 (oggi 2: righe 3142 e 3756). Un solo `id` di input per cartella e chiave. `activate` e `cfreq` chiamano `Cfg.requestPermissions`. Il riepilogo in Profilo mostra lo stesso testo di `#hstat` |
| 5 | **Motore Report unico**: `e1Md` e `reportMd` diventano preset di `rpModel`; un solo avviso ⚠️ e un solo `Report.free` | `e1Md` 2283, `e1Save` 2313, `e1Free` 2320, `reportMd` 3604, `rpModel` 4117, `rpFree` 4356, `RPS` 3878 | Il report mensile di un mese coperto contiene gli stessi importi (entrate, spese, patrimonio, obiettivi) del report completo con periodo = quel mese (diff dei valori numerici = 0). `Stato app finanze.md` esce da `Report.build({mode:'stato'})`. Nel codice resta una sola stringa d'avviso «⚠️ generato dall'app…». Non si sovrascrive mai un file (test «(2)», «(3)» di v9) |
| 6 | **Hub Documenti**: `Doc.scan` unisce `listDocs` e `scanDocs`; `Doc.import` è l'unico ingresso con riconoscimento del tipo e `regMark` sempre; revisione busta nel modal `#rev`; archivio; file di Report e Analisi; dati (publish, JSON, reset) con privacy unica `S.exportPriv`. In V2 resta una riga di copertura | `listDocs` 3586, `scanDocs` 2247, `importScanItem` 2271, `importBP` 1758, `importTR` 1774, `importBusta` 1816, `bpBox` 1935, `trBox` 2587, `bustaBox` 1947, `scanBox` 2518, `e1Box` 2535, ACT `bpfile`/`trfile`/`bufile`/`bpdesk`/`trdesk`/`budesk`/`scan*`/`publish`/`copy`/`import`/`reset`, `listReports` 3593 | Non esistono più `A.docs` né il confronto per `fname` (grep). Dopo un import da file e da cartella, `REG.files` contiene il PDF con `res:'importato'`. Reimportare lo stesso PDF dà «0 nuovi». Un PDF TR scelto come BP viene importato come TR da un solo punto (`detectKind`). Importare una busta non cambia vista. `pubex` e `rp.bud/mov` diventano `S.exportPriv`, di default «escludi» |
| 7 | **Fonti** (FONTI.md): `S.obs`, `Src.current`/`totals`/`observe`/`chip`, migrazione, vista `#fonti`; spostati qui il CRUD delle voci, le quote, il registro crediti e gli interessi; chip unico; avvisi `stale` e `disc` | `totals` 1164, `applyQuotes` 3549, `srcChip` 1546, `credBox` 2499, `cralign`, `d4Box` 2487, `vSet` (voci), `etfCard` (quote), `migrate` 1083 | Dopo la migrazione il totale resta 24.282,50 € (regola §7 di FONTI.md). Riga «Credito da attribuire» da 300 € presente e avviso `disc` nel Da fare. `S.assets[].v` scritto solo da `Src` (grep sugli assegnamenti `.v=`). Un solo componente chip (grep: nessun `SRCL`/`RPS` residuo). Quote modificabili solo in `#fonti-voce-*`: in Mercati sono in sola lettura |
| 8 | **Investimenti**: Mercati e PAC diventano segmenti; regola del 15, budget e «Registra extra» nel PAC; Panoramica con una sola rappresentazione del trigger (promo «In programma» + avviso) | `vMkt` 2856, `vPac` 2960, `trigBox` 2917, `budgetBox` 2929, `vHome` 2669, `CHECK` (c8) | `Registra +200` presente una volta sola (grep `data-act="reg"` = 1). In Panoramica compare un solo blocco con il nome dell'ETF in trigger. `#pac-trigger` e `#mercati-n` funzionano |
| 9 | **Obiettivi**: `Goal.status()` sostituisce la logica di `goalsHtml` e `rpGoalsCalc`; un solo pannello del fondo auto (importo, data, on/off, voci) e del risparmio misurato | `goalsHtml` 2775, `rpGoalsCalc` 3936, `carBox` 2474, `carFund` 2158, `vGoal` 3063, `d1Box` 1923, `d1Mini` 3085, `vSet` (Parametri) | `rpGoalsCalc` non esiste più. Panoramica e report mostrano gli stessi stati («In linea», «In ritardo, N rate») in uno scenario di test con 2 rate scadute. `carFund` con `carOn=false` → «auto esclusa». `data-act="usemeas"` compare una volta. Il parametro obiettivo è modificabile solo in Obiettivi |
| 10 | **Entrate e spese**: ricevono giorno di paga, ferie (un pannello), abbonamenti, contante; perdono le card documenti e `d1Box` | `vCash` 1861, `payBox` 2422, `leaveBox` 2431, `leaveMini` 2569, `subsBox` 2447, `cashBox` 2461 | `leaveMini` non esiste più. Ogni sezione ha la sua route `#entrate-*`. Le statistiche sono invariate rispetto a v9 sugli estratti reali (stessi numeri di C1, C2, C6) |
| 11 | **Sciogliere Strumenti e la nuova nav**: 4 voci + foglio d'azione centrale, menu secondario dall'avatar, Assistente in `#chiedi` | `TABS` 2605, `NAV` 2607, `shell` 2608, `vTools` 2383, `TOOLS_G` 2382, `vSet` → `vMenu`, ACT `center` 3349, azioni rapide in `vHome` | `vTools` e `fin3_tg` non esistono più. La nav ha 4 pulsanti più il FAB (screenshot 390×844 e 1280×800). Ogni feature del §1 è raggiungibile in al massimo 2 tocchi dalla Panoramica (checklist manuale sul §5.2). Le frecce sulla nav funzionano |
| 12 | **Pulizia e verifica**: conferme inline in un componente `Confirm`; aggiornamento di FEATURES.md e CHANGELOG | `A.del`, `A.delSt`, `A.delCr`, `A.resetAsk`, `e1Ask`, `rp.ask` | Una sola funzione di conferma inline. Matrice §3 rivista: ogni riga ha l'esito «risolta» o «tenuta come scorciatoia» |

**Ordine e dipendenze.** I passi 1 e 2 sono la base. Il passo 3 viene prima del 7, perché le discrepanze di Fonti producono avvisi. Il 5 viene prima del 6, perché l'hub espone il motore unico. Il 7 è la modifica in corso descritta in FONTI.md e conviene innestarla sul router e sugli Avvisi: chi lavora su `index.html` può fare 1 → 3 → 7 e rimandare 6, 8 e 11, che spostano più UI.
