# Fonti unificate e patrimonio dinamico — specifica

## Obiettivo
Un unico registro delle fonti alimenta ogni valore del patrimonio (e di entrate/spese). Ogni nuova importazione aggiorna in automatico le voci collegate. Per ogni numero l'utente vede da dove viene, a che data si riferisce e quanto è affidabile.

## 1. Livelli di affidabilità
| Livello | Nome | Cosa comprende | Colore |
|---|---|---|---|
| A | **Verificata** | Estratto conto importato **e quadrato** con i totali stampati (BancoPosta, Trade Republic); busta paga importata **e confermata** dall'utente | verde |
| B | **Confermata** | Valore inserito o confermato dall'utente con una **data di riferimento** (es. saldo letto in app, contanti contati); dati aggregati dei report verificati della cartella (`report verificato 18/09/2026`) | blu |
| C | **Stimata** | Calcolata dall'app (quote × prezzo web, interessi stimati, proiezioni), letta da Claude e non ancora confermata (AI ⚠️), prezzo da fonte web non ufficiale | ambra |
| — | **Da aggiornare** | Valore di qualsiasi livello più vecchio della soglia di freschezza (default 35 giorni) | grigio con avviso |

## 2. Registro delle osservazioni
Ogni valore entra come **osservazione**: `{id, voce, valore, data_riferimento, fonte, livello, documento?, nota, creata_il}`.
- Fonti: `estratto_bp`, `estratto_tr`, `busta`, `report`, `manuale`, `app_screenshot`, `web_prezzo`, `calcolo`, `ai`.
- Le importazioni (estratti, buste) creano osservazioni A; l'inserimento manuale crea osservazioni B (data obbligatoria, default oggi); i calcoli creano C.
- Nessuna osservazione viene cancellata: si sostituisce. Lo storico resta consultabile, ed è anche la base dello storico del patrimonio.

## 3. Regola di scelta del valore corrente (per voce)
1. Si considera l'osservazione con la **data di riferimento più recente**.
2. A parità di data vince il livello più alto (A > B > C).
3. **Avanzamento automatico**: se l'ultimo saldo verificato (A) di un conto è più vecchio di movimenti importati successivi, il saldo viene portato avanti con quei movimenti e resta A, con la data dell'ultimo movimento.
4. Se esiste un'osservazione A **più vecchia** e una B/C **più recente** che differiscono, il valore corrente è il più recente ma compare un **avviso di discrepanza** con le due cifre e il pulsante «Conferma questo valore» oppure «Usa il valore verificato».
5. Oltre la soglia di freschezza la voce mostra «da aggiornare» e un'azione rapida per farlo (importa estratto, inserisci saldo).

## 4. Collegamento voci ↔ fonti (default)
| Voce del patrimonio | Categoria | Fonti in ordine di preferenza |
|---|---|---|
| Cassa fuori Trade Republic | emergenza | manuale datato (B). Nessun documento possibile: chiedere conferma ogni 30 giorni |
| Conto remunerato TR | saldo | saldo finale estratto TR (A) + avanzamento con movimenti TR successivi; manuale datato (B) |
| Conto BancoPosta | saldo (nuova voce, nascosta se 0) | saldo finale estratto BP (A) + avanzamento |
| ETF (per ciascuno) | investimenti | quote dall'estratto TR (A: acquisti/vendite/piani) × prezzo web (C) → valore C con quote A; valore letto in app con data (B) |
| Microsoft / altri titoli | investimenti | come ETF |
| Crediti | crediti | **registro crediti** (somma aperti, B); la voce manuale non è più indipendente |
| Fondo auto | — | voci assegnate dall'utente (eredita i livelli) |
Le voci aggiunte dall'utente hanno di default «manuale datato». L'utente può collegare una voce a una fonte diversa dalle Impostazioni.

## 5. Entrate e stipendio (stessa logica)
Per mese di competenza: busta confermata (A) > accredito su estratto (A) > registro competenze dal report (B) > manuale (B). Se busta e accredito non coincidono → avviso di riconciliazione (già presente in B2), ora con i livelli.

## 6. Interfaccia
- **Chip unico di fonte** ovunque (sostituisce i chip attuali): icona livello + fonte + data, ad esempio «Verificata · estratto TR · 17/09/2026». Tooltip/tap: dettaglio dell'osservazione e storico della voce.
- **Panoramica**: indice di affidabilità del patrimonio, cioè la % del totale coperta da fonti A, B e C, con una barra a tre colori. Avvisi di discrepanza e voci da aggiornare nel riquadro «Da fare».
- **Nuova vista «Fonti»** (da Profilo/Strumenti): elenco voci con valore corrente, fonte scelta, data, livello, discrepanze; per ogni voce: storico osservazioni, «Aggiorna valore» (manuale con data), «Collega fonte».
- Dopo ogni importazione: riepilogo «Cosa è cambiato» (voce, prima → dopo, fonte).
- Report completo ed export: usano lo stesso registro e mostrano livello e data per ogni valore.

## 7. Migrazione
I valori attuali diventano osservazioni: voci manuali → B con data 26/11/2026 (data in cui sono stati inseriti); dati dei report → B con data 18/09/2026; estratti già importati → A; buste confermate → A; AI non confermata → C. Il totale in Panoramica non deve cambiare con la sola migrazione (24.282,50 €) finché non si aggiungono nuove osservazioni più recenti.
Caso crediti: la voce attuale vale 600 € ma il registro contiene 300 € (D. Caparrotta). In migrazione aggiungi al registro una riga «Credito da attribuire» da 300 € (B, 26/11/2026, nota «differenza tra voce e registro, da chiarire»), così il totale resta invariato e la discrepanza compare nel «Da fare».
