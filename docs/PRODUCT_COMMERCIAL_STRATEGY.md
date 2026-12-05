# VaultFlow — Strategia di prodotto, monetizzazione e indipendenza

Data: 2026-12-05. Indirizzo strategico documentato su richiesta del proprietario. Non costituisce approvazione di prezzi, contratti commerciali, attività regolamentate, refactoring, nuovi branch, merge di implementazioni o rilascio. Le regole di tutela dell'utente sono requisiti di progettazione; la loro implementazione e verifica sono da qualificare.

## 1. Due prodotti, una base tecnologica

| Dimensione | VaultFlow Consumer (B2C) | Prodotto B2B (marchio da definire) |
|---|---|---|
| Cliente | Persone e famiglie | Fintech, banche, broker, imprese |
| Promessa | Ottenere più valore dai propri soldi, con meno tempo e maggiore controllo | Integrare capacità di analisi finanziaria affidabili, riducendo sviluppo e costi operativi |
| Distribuzione | Web/mobile, freemium e servizi premium | API, SDK, console, licenze, consumo e progetti pilota |
| Dati | Conti collegati con consenso, inserimento manuale e documenti facoltativi | API e dati del cliente aziendale, con autorizzazione e finalità definite |
| Misure | Beneficio verificato, tempo risparmiato, mantenimento degli utenti | Accuratezza, tempo di integrazione, affidabilità, costo e valore operativo |

Due marchi commerciali distinti sono un requisito esplicito, non un'opzione di packaging; nomi definitivi da approvare separatamente. Identità visive, domini, siti, UX, comunicazione, canali di vendita, roadmap, ambienti di produzione e dati separati. Nessun co-branding, marchio ombrello o promozione incrociata di default. La tecnologia comune non deve diventare un elemento del posizionamento commerciale pubblico. Restano obbligatorie informazioni veritiere su titolarità, rapporti commerciali e conflitti quando pertinenti o richieste; nessuna falsa dichiarazione di indipendenza societaria. Non pubblicare ulteriori informazioni riservate sui marchi, sui collegamenti o sugli accordi nei repository pubblici. La separazione di brand non garantisce riservatezza del collegamento: valutare la visibilità di documentazione, storico e asset prima della scelta e del lancio dei marchi; nessuna modifica di visibilità o riscrittura dello storico autorizzata da questo requisito. Nessun uso del B2C come bacino occulto di dati o lead per il B2B. Nessun accesso incrociato ai dati per effetto della proprietà comune. Il repository privato dei dati personali non è il prodotto Consumer e resta fuori da sviluppo, demo e test.

Obiettivo architetturale: riutilizzare i contratti e le capacità comuni (ledger canonico, riconciliazione, provenienza, market data, opportunità, simulazioni, rischio, strategie) mediante moduli versionati e confini espliciti. Evitare due motori contabili o finanziari concorrenti. Adattatori e policy di prodotto separati; nessuna duplicazione o estrazione prematura. Prima di scegliere monorepo, package o repository separati: inventario dipendenze, compatibilità, ownership, licenze/IP e piano di migrazione verificato. Conservare Laravel 13/PHP 8.4/PostgreSQL 17 e il riuso del frontend Next esistente secondo la roadmap corrente, senza imporre un nuovo stack.

## 2. Promessa Consumer

> I tuoi soldi. I tuoi interessi. Ti aiutiamo a ottenere di più da ciò che possiedi e guadagni, individuando opportunità, riducendo sprechi evitabili e rendendo più consapevoli le tue decisioni.

Non vendere una semplice dashboard né promettere rendimenti, risparmi garantiti o consulenza autorizzata. Valore ricorrente: monitoraggio delle opportunità e scadenze, confronti verificabili, proiezioni, prevenzione dei problemi di liquidità, valutazione delle decisioni e risparmio di tempo. Gli obiettivi sono contesto facoltativo, non prerequisito. Il caricamento di documenti non deve essere obbligatorio per i normali flussi di scoperta; rimane utile quando aggiunge evidenza o copertura.

Ipotesi di prezzo Premium: 7,99 EUR/mese (95,88 EUR per 12 mesi, senza ipotizzare sconti). Non è un prezzo approvato. Free: visibilità e gestione finanziaria di base; Premium: automazione, monitoraggio continuativo, confronti avanzati, simulazioni e alert personalizzati. Definire limiti, costi, accessibilità e packaging solo dopo validazione. Non rimuovere funzionalità esistenti sulla base di questa ipotesi.

Misurare separatamente beneficio potenziale, beneficio verificato realizzato, costi di attivazione/trasferimento, cashback effettivamente maturato e costo dell'abbonamento; nessun doppio conteggio, annualizzazione ingannevole o attribuzione di rendimenti di mercato all'app. Per ogni risultato indicare baseline, evidenza, periodo, ipotesi e incertezza. Beneficio netto verificato = beneficio incrementale realizzato e attribuibile + incentivi effettivi non già inclusi - costi incrementali non già inclusi - abbonamento. Benefici non monetari e tempo risparmiato separati.

## 3. Modello B2B

Vendere tecnologia, non accesso ai dati Consumer: motore analitico, riconciliazione, valutazione delle opportunità, flussi previsionali, integrazioni e servizi enterprise. Usare preferibilmente dati autorizzati già disponibili all'azienda e provider autorizzati; documenti solo ove pertinenti, ad esempio verifica del reddito nel credito. Non imporre buste paga a tutti i clienti.

Ipotesi di ricavo: pilot a pagamento, licenze annuali, integrazione, tariffazione a consumo, supporto/SLA, deployment concordato. Nessun prezzo enterprise definitivo, promessa di vendita o interesse di specifici istituti. Requisiti prima della commercializzazione: API versionate/OpenAPI, sandbox sintetica, isolamento organizzativo/tenant, audit e sicurezza indipendenti, osservabilità, recovery, gestione vulnerabilità, contratti di trattamento e fornitori, verifica dei requisiti normativi applicabili (inclusi GDPR e supporto agli obblighi ICT dei clienti soggetti a DORA). Nessuna dichiarazione di conformità o certificazione non dimostrata.

## 4. Indipendenza commerciale (IND-01–IND-08)

| ID | Requisito di progetto |
|---|---|
| IND-01 | Nessun pagamento per migliorare il ranking, escludere concorrenti o acquistare una raccomandazione. Nessuna pubblicità bancaria mascherata da analisi. |
| IND-02 | Includere offerte affiliate e non affiliate secondo identici criteri di copertura, qualità, freschezza, ammissibilità e pertinenza. Dichiarare fonti, limiti di copertura e assenza di dati; mai affermare di confrontare tutto il mercato senza prova. |
| IND-03 | Calcolo di convenienza indipendente da commissione, partner, obiettivi di conversione e ricavi del gruppo; criteri comparabili espliciti, costi, rischio, liquidità, eleggibilità, durata, incertezza. Nessun punteggio universale non giustificato. |
| IND-04 | Separare il motore opportunità dal motore commerciale, incluse identità di servizio, permessi, contratti e flussi; il primo non riceve commissioni né proxy commerciali. Ordinamento e motivazioni prodotti prima di associare link e metadati commerciali. Nessun riordino, soppressione o spinta successiva. |
| IND-05 | Prima della scelta mostrare relazione commerciale, natura e importo o criterio della remunerazione se disponibile, condizioni, eventuale beneficio per l'utente e proprietà comune rilevante. Percorso non affiliato ove disponibile. Attivazione sempre volontaria, senza trasferimento di dati non autorizzato. |
| IND-06 | Vietare influenza indiretta su fonti, frequenza e priorità degli alert, disponibilità delle offerte, pesi, default, presentazione e training/ottimizzazione del motore. Metriche di conversione non sono obiettivi del ranking. |
| IND-07 | Versionare input, criteri, regole, output, ragioni e stato di copertura; consentire spiegazione e audit indipendente senza esportare dati finanziari personali nei log o in Git. Gestire conflitti, reclami e rimozione di partner che chiedono favoritismi. |
| IND-08 | Nessuna vendita di dati finanziari personali, targeting pubblicitario basato su profili finanziari o condivisione automatica B2C/B2B. Dati di attribuzione minimizzati, separati, autorizzati e con retention definita; nessuna rimozione delle tutele per aumentare i ricavi. |

Il fatto di ricevere una commissione mantiene un conflitto potenziale anche con algoritmo separato. Non descrivere il prodotto come consulente indipendente regolamentato né come privo di conflitti se percepisce remunerazioni commerciali. Condizioni migliorative riservate agli utenti possono essere negoziate, non posizioni in classifica.

## 5. Affiliazioni e cashback — ipotesi subordinata ai gate

Abbonamento quale ricavo primario da validare. Seconda possibilità: commissione per attivazione volontaria di un'offerta già valutata, non pagamento per la raccomandazione. Valutare condivisione trasparente della commissione tramite cashback o credito abbonamento, solo se contrattualmente e legalmente ammissibile. Nessuna percentuale fissa approvata. Il cashback può creare incentivi a cambi non necessari: indicarlo separatamente, distinguere beneficio strutturale e una tantum, non usarlo per orientare la classifica di base. Se una vista comparativa lo include, presentarla come scenario esplicito, con condizioni, scadenze, probabilità di maturazione e alternativa senza incentivo. Non nascondere le offerte senza commissione.

Stati separati: stimato, eleggibile, richiesto, confermato, pagato, annullato/contestato. Gestire storni, duplicati e riconciliazione; nessun saldo spendibile prima della maturazione verificata. Non costruire un wallet monetario o assumere obblighi verso utenti senza qualificazione legale e contabile. Nessuna partnership attiva o commissione garantita.

## 6. Gate normativo e contrattuale

Classificare per paese e prodotto: informazione/comparazione generale, pubblicità e affiliazione, raccomandazione personalizzata, segnalazione/mediazione creditizia, distribuzione assicurativa, consulenza in investimenti, servizi di accesso ai conti ed esecuzione. Separare i flussi e disabilitare per default quelli non qualificati. Verificare autorizzazioni, informative, privacy, contratti e conflitti con professionisti competenti prima di ogni attivazione reale; una disclosure o un cashback non sana automaticamente un conflitto vietato. In particolare, verificare MiFID II/TUF e disciplina degli inducement per investimenti; normativa su credito, assicurazioni, pagamenti, consumatori e dati per gli altri casi. Nessun servizio regolamentato o trasferimento di denaro attivato da questo documento. Conservare i gate di autorizzazione esplicita, rischio, provenienza, sicurezza e release già stabiliti.

## 7. Validazione e criteri di accettazione futuri

| Fase | Evidenza richiesta |
|---|---|
| V0 | Interviste Consumer e B2B separate; test di disponibilità a pagare (non solo interesse dichiarato); problemi e alternative documentati senza dati personali in Git |
| V1 | Demo sintetica: opportunità con e senza affiliazione, motivazioni, copertura, baseline, incertezza, scadenze e confronto prima/dopo |
| V2 | Test di invarianza: permutare commissioni/partner o rimuovere il servizio commerciale; ranking, ammissione e alert identici; fallimento commerciale non altera analisi. Nessuna scrittura/lettura non autorizzata fra prodotti o tenant |
| V3 | Verifica indipendente delle disclosure, accessibilità, ricostruibilità delle decisioni, copertura dei provider, no leakage, cashback e riconciliazione (solo simulati fino a gate) |
| V4 | Unit economics: conversione pagante, retention, costo provider/API/AI, supporto, CAC, margine, benefici verificati, reclami; pilot B2B con criteri di successo e nessun dato reale non autorizzato |
| V5 | Decisione proprietario su prezzi, nomi dei due marchi distinti, licenze, partnership, policy e architettura; qualifica normativa, privacy/security e approvazione release prima di servizi reali |

## 8. Coordinamento con il progetto corrente

Questa strategia non interrompe INT-01 né modifica il backlog canonico P0–P6, i mandati P7/P8, i pin dei candidati, D47-A, le approvazioni o i blocchi di sicurezza. Nessuna sessione riattivata automaticamente. Dopo il consolidamento, Guardian/Coordinator possono proporre una mappatura dei requisiti a owner/contratti/accettazione e un piano di separazione, con decisione esplicita prima di nuove implementazioni. La validazione commerciale non tecnica può essere pianificata indipendentemente, senza pubblicare artefatti non qualificati. La roadmap tecnica e lo stato effettivo non sono modificati da ipotesi di mercato.

Riferimenti interni: [Constitution](PROJECT_CONSTITUTION.md), [Opportunity-first](OPPORTUNITY_FIRST_ARCHITECTURE.md), [Universal Opportunity Model](UNIVERSAL_OPPORTUNITY_MODEL.md), [Product roadmap](PROJECT_PRODUCT_ROADMAP.md), [Master index](PROJECT_MASTER_INDEX.md), [AGENTS](../AGENTS.md). 
