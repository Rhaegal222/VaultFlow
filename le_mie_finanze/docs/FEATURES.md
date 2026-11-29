# Le mie finanze — funzionalità avanzate implementabili

Analisi dei documenti della cartella `Finanza` del 26/11/2026 e funzionalità che l'app può costruirci sopra.

## 1. Cosa c'è nei documenti

| Fonte | Formato | Cosa contiene | Leggibilità automatica |
|---|---|---|---|
| Buste paga Galileo 2025–2026 (12 + tredicesima) | PDF **scansionati** (immagine, nessun testo) | CCNL Metalmeccanica, livello C2, ore e giorni, lordo, contributi, IRPEF, addizionali, netto, ferie/permessi/malattia, progressivi annui (imponibile, IRPEF), voci L.199/25 | Serve lettura visiva (OCR o Claude con immagini) |
| Buste paga DA.DIF gen–mag 2025 | PDF piccoli | Somministrazione, 5 mensilità | Da provare |
| CU 2026 | PDF con testo | Redditi e ritenute 2025 | Sì (testo) |
| Contratto, detrazioni, scelta TFR | PDF | Condizioni contrattuali, destinazione TFR | Parziale |
| Estratti BancoPosta (trimestrali, mar 2025–giu 2026) | PDF con testo | Movimenti con data, importo, descrizione; SALDO INIZIALE/FINALE; totali entrate/uscite stampati | Sì: formato a righe stabile, quadratura con i totali della banca |
| Estratto Trade Republic | PDF con testo | Movimenti, piani di accumulo, vendite, interessi, carta | Sì |
| `Stipendio_corretto.xlsx` | Excel | Protocollo finanziario (ISTRUZIONI), competenze 2025–2026 (dovuto vs incassato), rendicontativo mensile 2025–2028, proiezioni | Sì |
| Report in `Report e Analisi/` | Markdown | Analisi già verificate: stipendi accreditati, spese per categoria, proiezioni, protocollo | Sì |

Fatti chiave emersi (tutti già nei report, verificati sugli estratti):

- **Entrate:** stipendio Galileo (dovuto 1.500 €/mese, incassato variabile: 998–1.503 € nel 2026) e pensione INVCIV (circa 351 €/mese) su BancoPosta. **Mesi senza accredito:** luglio 2026; ottobre e novembre 2026 risultano ancora a 0 nel registro.
- **Busta di ottobre 2026:** netto in busta 1.318 €, malattia e ferie nel mese.
- **Protocollo mensile:** riserva auto 155,36 €, budget 500 € (60 fissi + 440 vita quotidiana), contante fino a 100 €/settimana, residuo verso Trade Republic.
- **Spese reali:** circa 1.700 €/mese. Le voci più opache sono i prelievi in contante (6.750 €) e «altro» (5.354 €).
- **Rateizzazioni PayPal/Klarna:** 4.935 €, la voce discrezionale più pesante. Vanno in conflitto con l'obiettivo «zero impegni finanziari».
- **Crediti da recuperare:** 300 € prestati a D. Caparrotta.

## 2. Funzionalità proposte

Priorità: **P1** = alto valore e fattibile subito; **P2** = utile; **P3** = in seguito.
Dove: **D** = solo app desktop (cartella), **B** = anche nel browser, **AI** = usa Claude dall'app (capability `sample`, chiede il consenso al primo uso).

### A. Importazione documenti
| # | Funzione | Come | Dove | Priorità |
|---|---|---|---|---|
| A1 | **Importa buste paga** | Si sceglie o rileva il PDF; pdf.js (cdnjs) lo trasforma in immagini; Claude estrae un JSON (mese, giorni/ore, lordo, contributi, IRPEF, addizionali, netto, ferie/permessi/malattia, progressivi). Controlli di coerenza (lordo − trattenute = netto). Ogni dato porta «⚠️ estratto automaticamente, da verificare». Si salva in `App/buste_paga.json`. | D/B + AI | P1 |
| A2 | **Importa estratti BancoPosta** | pdf.js estrae il testo; un parser deterministico legge le righe (data contabile, data valuta, importo, descrizione); quadratura obbligatoria con SALDO INIZIALE/FINALE e totali stampati; deduplica tra estratti sovrapposti | D/B | P1 |
| A3 | **Importa estratto Trade Republic** | Stesso schema: interessi, piani di accumulo, carta, bonifici | D/B | P2 |
| A4 | **Categorizzazione** | Regole per parola chiave (carburante, PayPal 3 rate, Spotify, prelievi, bonifici a sé stesso = trasferimento) + Claude per i movimenti non riconosciuti; regola anti-doppio conteggio dei trasferimenti BP→TR | B (+AI) | P1 |
| A5 | **Nuovi documenti nella cartella** | All'apertura confronta le cartelle Buste Paga ed Estratti con quanto già importato e propone «3 nuovi documenti da importare» | D | P2 |
| A6 | **Dati di partenza verificati** | L'app parte già con stipendi accreditati, competenze 2025–2026 e protocollo presi dai report verificati, così è utile da subito | B | P1 |

### B. Lavoro e reddito
| # | Funzione | Priorità |
|---|---|---|
| B1 | **Cruscotto stipendio**: netto incassato per mese, dovuto (1.500 €) contro incassato, media degli ultimi 6 mesi, scostamento cumulato verso il datore | P1 |
| B2 | **Riconciliazione busta ↔ accredito**: netto in busta, bonifico sull'estratto e registro competenze messi a confronto; evidenzia mesi non pagati o pagati diversamente | P1 |
| B3 | **Calendario entrate**: stipendio atteso (giorno medio di accredito), INVCIV il 1° del mese, tredicesima a dicembre; avviso se lo stipendio non arriva entro il giorno 15 | P1 |
| B4 | **Ferie, permessi e malattia**: residui e utilizzi dalle buste | P2 |
| B5 | **TFR maturato** e destinazione (dal modulo di scelta TFR) | P3 |
| B6 | **Riepilogo fiscale annuo** da CU e buste: imponibile, IRPEF, addizionali, stima del 730 | P3 |

### C. Spese e budget del protocollo
| # | Funzione | Priorità |
|---|---|---|
| C1 | **Spese per mese e categoria**, principali esercenti, confronto con la media | P1 |
| C2 | **Semaforo del protocollo**: budget 500 €/mese (60 € fissi + 440 € vita quotidiana), riserva auto 155,36 €, bonifico residuo verso TR; verde, giallo o rosso per ogni mese | P1 |
| C3 | **Impegni finanziari**: rateizzazioni PayPal/Klarna in corso, importo residuo e date. Obiettivo «zero impegni»: avviso a ogni nuova rateizzazione | P1 |
| C4 | **Abbonamenti ricorrenti** rilevati in automatico (Spotify, iCloud, ecc.), con costo annuo | P2 |
| C5 | **Contante**: prelievi rispetto al limite di 100 €/settimana | P2 |
| C6 | **Tasso di risparmio** mensile (risparmiato su entrate) e media | P1 |

### D. Patrimonio e obiettivi (estende quanto già presente)
| # | Funzione | Priorità |
|---|---|---|
| D1 | **Proiezione con dati reali**: risparmio mensile medio misurato dagli estratti al posto dei 1.300 € inseriti a mano, con la differenza mostrata | P1 |
| D2 | **Fondo auto**: auto da circa 35.000 € in contanti verso novembre 2027; quanto è coperto e quanto manca, senza intaccare il fondo di emergenza | P2 |
| D3 | **Registro crediti**: a chi, quanto, quando, stato del recupero (es. 300 € D. Caparrotta) | P2 |
| D4 | **Interessi del conto remunerato**: stima netta mensile e annua (2,5% lordo, 26%) | P2 |
| D5 | **Saldo**: resta «Pianificazione in arrivo» finché non decidi tu | — |

### E. Automazioni e report
| # | Funzione | Dove | Priorità |
|---|---|---|---|
| E1 | **Report mensile** in `Report e Analisi/Report mensile AAAA-MM.md` (entrate, spese, protocollo, patrimonio, obiettivi) con le avvertenze di AGENTS.md; non sovrascrive file esistenti | D | P2 |
| E2 | **Notifiche**: stipendio non arrivato, nuova rateizzazione, budget superato, trigger PAC, fondo di emergenza sotto la soglia | D | P2 |
| E3 | **Chiedi ai tuoi dati**: domande in linguaggio naturale («quanto ho speso di carburante quest'anno?»); Claude risponde usando funzioni dell'app che leggono i dati importati | B + AI | P2 |
| E4 | **Checklist del giorno di paga**: arriva lo stipendio → riserva auto → budget → bonifico TR → PAC | B | P2 |

## 3. Principi
- **Privacy:** i dati dei documenti restano nella cartella Finanza (`App/*.json`) e nel browser. Nella versione pubblicata dell'artefatto entrano solo con «Salva nell'app», che ha l'opzione «escludi buste paga e movimenti».
- **Verificabilità:** ogni numero mostra la sua fonte (busta, estratto, inserito a mano, stimato da AI). I dati estratti da AI sono marcati ⚠️ finché non li confermi.
- **Niente scritture distruttive:** l'app non modifica né cancella i file esistenti; scrive solo i propri file in `App/` e i report nuovi.
- **Nessun consiglio d'investimento automatico:** l'app calcola e segnala, le decisioni restano tue.

## 4. Piano di realizzazione
1. **Fase 1 (P1):** A6, A2, A4, A1, B1, B2, B3, C1, C2, C3, C6, D1, con una nuova sezione «Entrate e spese» nella navigazione.
2. **Fase 2 (P2):** A3, A5, B4, C4, C5, D2, D3, D4, E1, E2, E3, E4.
3. **Fase 3 (P3):** B5, B6.
