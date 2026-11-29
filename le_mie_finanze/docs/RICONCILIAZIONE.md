# Riconciliazione buste paga ↔ estratti conto ↔ registro — specifica

## 1. Regola dell'anno (cartella Finanza)
I file delle buste paga **non contengono l'anno nel nome** (`10_OTTOBRE.pdf`): l'anno viene dalla **cartella** (`Buste Paga Galileo 2025`, `Buste Paga Galileo 2026`). Regole:
- Ogni documento ha un **periodo di competenza** `{anno, mese}` ricavato **sia** dal percorso (anno dalla cartella, mese dal nome file `N_MESE`) **sia** dal contenuto (campo «MESE RETRIBUITO», es. «OTTOBRE 2026»; «13a MENS. 2025» = tredicesima). I due devono coincidere: se non coincidono la busta **non** si importa e compare l'errore «Il file è nella cartella 2026 ma la busta dice OTTOBRE 2025».
- Nomi speciali: `12_DICEMBRE XIII.pdf` = tredicesima dell'anno della cartella; `1_CU 2026.pdf` = Certificazione Unica (redditi 2025), non è una busta.
- DA.DIF: `GALILEO - Vecchio Francesco_ Aprile 2025.pdf` → anno e mese dal nome.
- La chiave univoca di una busta è `datore + anno + mese (+13a)`, mai il solo nome del file. Il registro degli importati salva il **percorso completo**.
- Ogni file che l'app scrive rispetta la stessa struttura per anno: niente file di più anni mescolati senza anno nel nome.

## 2. Dati certi già letti dalle buste (letti da Claude il 29/11/2026, da confermare in app)
Netto in busta per competenza, datore Galileo Srl:

| Competenza | Lordo | Trattenute | Trat. corpo | Netto busta | Accredito noto | Esito |
|---|---|---|---|---|---|---|
| lug 2025 | 1.541,42 | 132,15 | — | 1.442,00 | 08/08/2025 1.442,00 | coincide |
| ago 2025 | 2.024,70 | 337,90 | — | 1.757,00 | 11/09/2025 1.757,00 | coincide |
| set 2025 | 2.458,63 | 336,51 | — | 2.191,00 | 15/10/2025 2.191,00 | coincide |
| ott 2025 | 2.579,70 | 337,94 | — | 2.305,00 | 14/11/2025 2.305,00 | coincide |
| nov 2025 | 2.501,84 | 356,89 | — | 2.211,00 | 17/12/2025 2.211,00 | coincide |
| 13a 2025 | 586,54 | 176,55 | — | 436,00 | 23/12/2025 436,00 | coincide |
| dic 2025 | 2.317,70 | 336,88 | — | 2.021,00 | 16/01/2026 2.021,00 | coincide |
| gen 2026 | 1.687,56 | 749,35 | 517,45 | 998,00 | 13/02/2026 998,00 | coincide |
| feb 2026 | 1.723,63 | 783,49 | 517,45 | 1.002,00 | 10/03/2026 1.002,00 | coincide |
| mar 2026 | 1.729,84 | 685,76 | 419,47 | 1.110,00 | 13/04/2026 1.110,00 | coincide |
| apr 2026 | 1.702,63 | 272,33 | 19,47 | 1.492,00 | 14/05/2026 1.492,00 | coincide |
| mag 2026 | 1.717,70 | 278,00 | 19,47 | 1.503,00 | 11/06/2026 1.503,00 | coincide |
| giu 2026 | 1.733,71 | 299,37 | 19,48 | 1.498,00 | periodo non coperto (estratto BP finisce il 30/06) | **non verificabile** |
| lug 2026 | 1.652,10 | 281,79 | 19,46 | 1.432,00 | 11/08/2026 1.432,00 (report, estratto non in cartella) | coincide (fonte B) |
| ago 2026 | 1.679,66 | 235,57 | 19,49 | 1.501,00 | 18/09/2026 1.501,00 (report, estratto non in cartella) | coincide (fonte B) |
| set 2026 | 1.163,16 | 224,34 | 19,46 | 980,00 | non coperto da estratti | da verificare |
| ott 2026 | 1.438,66 | 176,94 | 19,49 | 1.318,00 | non coperto da estratti | da verificare |

Fatti che emergono incrociando:
1. **Giugno 2026 ha una busta regolare (netto 1.498,00 €)**. Lo stipendio di giugno si incassa a luglio, periodo non coperto dagli estratti importati: l'esito corretto è **«non verificabile, manca estratto BP lug–set 2026»** (corretto il 29/11 da VERIFICA.md R2). Indizio: a luglio BP ha girato a TR 1.908,87 € partendo da saldo 0, con almeno 995,80 € di entrate non spiegate, compatibili con l'accredito. Il registro/report («lavorato in nero») resta in contraddizione con la busta.
2. La «decurtazione» di gen–mar 2026 è **1.400 €** di «TRATT. VARIE esenti» (500 + 500 + 400); il resto del campo «TRAT. CORPO» (17,45/17,45/19,47) e i circa 19,47 €/mese da aprile sono le **rate delle addizionali regionali/comunali** (confermato dalla CU). Corretto il 29/11 da VERIFICA.md.
3. Gli accrediti di lug e ago 2026 compaiono solo nel report (dati al 18/09), perché l'estratto BancoPosta lug–set 2026 **non è nella cartella**: importarlo li porterebbe a livello A.
4. Set e ott 2026 (980 e 1.318 €, mesi con malattia) non sono ancora verificabili: manca l'estratto di ott–nov 2026.

## 3. Motore di riconciliazione (nell'app)
Per ogni competenza `{datore, anno, mese}`:
- **Busta**: netto, lordo, trattenute, trat. corpo, ferie/permessi/malattia (A se confermata, C se solo letta da AI).
- **Accredito**: movimento in entrata sull'estratto (BP o TR) con ordinante GALILEO. Si abbina per **causale** («STIP. MARZO 26'», «Stipendio …») e, se manca, per **importo uguale al netto entro 0,00 €** nella finestra tra il giorno 1 e il giorno 25 del mese successivo. Mai un abbinamento ambiguo: se due candidati, chiedere all'utente.
- **Registro competenze** (report/Excel, B): dovuto 1.500 € e incassato dichiarato.

Esiti:
| Esito | Condizione | Livello del dato «stipendio del mese» |
|---|---|---|
| **Certo** | busta confermata + accredito su estratto quadrato, importi identici | A+ (doppia conferma, «Certo») |
| Verificato da una fonte | solo busta confermata oppure solo accredito | A |
| Differenza | importi diversi: mostra la differenza e le possibili cause (arrotondamento, trattenute, acconti) | A con avviso |
| Busta senza accredito | busta presente, nessun accredito nella finestra coperta dagli estratti | avviso «pagamento non trovato» |
| Accredito senza busta | accredito presente, busta mancante | avviso «busta mancante» |
| Non verificabile | il periodo non è coperto dagli estratti importati | «manca estratto di MESE ANNO» con scorciatoia a Documenti › importa |

Controlli aggiuntivi:
- **Coerenza interna della busta**: NETTO = TOTALE LORDO + SOMMA L.207/24 − TOT. TRATTENUTE + ARR. ATTUALE (TOT. TRATTENUTE comprende contributi, IRPEF T.S., IRPEF, TRAT. CORPO, ARR. PREC.), al centesimo — verificata su 17/17 buste (VERIFICA.md).
- **Progressivi annui**: la somma dei netti e degli imponibili dell'anno confrontata con la busta di dicembre (progressivi) e con la **CU** dell'anno.
- **Copertura**: una linea temporale per anno mostra mese per mese busta ✓/✗ e accredito ✓/✗/non coperto, così si vede subito quale documento manca.
- **Pensione INVCIV**: accredito INPS atteso il giorno 1 di ogni mese, 351,04 €. Esiti certo o mancante come sopra.

## 4. Interfaccia
- In «Entrate e spese» la vecchia tabella «Netto in busta, bonifico sull'estratto e registro competenze messi a confronto» diventa **«Riconciliazione stipendi»**: righe per anno (raggruppate come nella cartella), colonne busta/accredito/registro/esito, filtro per esito, dettaglio riga con i documenti sorgente e l'azione per aprirli.
- In Panoramica e Avvisi: «1 busta senza pagamento (giu 2026, 1.498 €)», «Manca estratto BancoPosta lug–set 2026».
- Il livello «Certo» è un quarto livello sopra A nel registro delle fonti (FONTI.md), usato da tutto il resto dell'app (stipendio medio, risparmio, report).
