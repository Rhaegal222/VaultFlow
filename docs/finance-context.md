# FinanceContext - Documentazione Completa

> [!TIP] > **Refactoring 2025 Completato**: Il context è stato refactorizzato per utilizzare un'architettura SSOT. Vedi [balanceEngine.ts](file:///c:/Users/Rhaegal222/OneDrive%20-%20Universit%C3%A0%20della%20Calabria/GitHub/GitHub-Private/VaultFlow/src/services/finance/balanceEngine.ts) per la logica centralizzata di propagazione saldi.

## Panoramica

`FinanceContext.tsx` è il **cuore dell'applicazione VaultFlow**. Gestisce tutto lo stato finanziario dell'applicazione, inclusi:

- Sessioni utente
- Dati annuali e mensili
- Saldi degli asset e dei fondi
- Transazioni
- Configurazioni
- Notifiche
- Aste

**Posizione**: `src/context/FinanceContext.tsx`  
**Linee di codice**: ~1050 (post-refactoring)

---

## Architettura dei Dati

### Struttura Gerarchica

```mermaid
graph TD
    A[yearsData: Record<number, YearlyData>] --> B[YearlyData]
    B --> C[configuration: AppConfiguration]
    B --> D[months: Record<0-11, MonthlyData>]
    B --> E[globalBalances]
    B --> F["financials (LEGACY)"]
    B --> G["transactions (LEGACY/SSOT)"]
    D --> H[MonthlyData]
    H --> I[endingBalances]
    H --> J[strategyProgress]
    H --> K["transactions (non usato)"]
```

### Fonti di Dati sui Saldi

| Campo                                         | Posizione          | Uso                   | Note                                                 |
| --------------------------------------------- | ------------------ | --------------------- | ---------------------------------------------------- |
| `financials.assetBalances`                    | Context (derivato) | Read-only per UI      | Derivato da `currentMonthData.endingBalances.assets` |
| `financials.fundBalances`                     | Context (derivato) | Read-only per UI      | Derivato da `currentMonthData.endingBalances.funds`  |
| `months[m].endingBalances`                    | YearlyData         | SSOT per mese         | Saldo a fine mese dopo operazioni                    |
| `globalBalances`                              | YearlyData         | Saldi cumulativi anno | Ultimo snapshot "visto"                              |
| `configuration.sinkingFunds[].currentBalance` | AppConfiguration   | ⚠️ Non più usato      | Legacy, sostituito da `fundBalances`                 |

---

## Zone Duplicate Identificate

### 1. **Saldi degli Asset - Tripla Memorizzazione**

```typescript
// PROBLEMA: I saldi sono memorizzati in 3 posti diversi

// 1. In MonthlyData.endingBalances.assets (per ogni mese)
months[0].endingBalances.assets["asset-id"] = 1000;

// 2. In globalBalances.assets (a livello anno)
globalBalances.assets["asset-id"] = 1500;

// 3. In financials.assetBalances (derivato ma presente nell'interfaccia)
financials.assetBalances["asset-id"] = 1000; // Deriva da (1)
```

**Impatto**: Se un modulo aggiorna solo uno di questi, gli altri diventano incoerenti.

### 2. **Saldi dei Fondi - Stessa Problematica**

```typescript
// 1. Nei mesi
months[m].endingBalances.funds["fund-id"] = 500;

// 2. GlobalBalances
globalBalances.funds["fund-id"] = 600;

// 3. SinkingFund.currentBalance (LEGACY - non più letto)
configuration.sinkingFunds.find((f) => f.id === "fund-id").currentBalance = 500;
```

### 3. **Transazioni - Due Posizioni**

```typescript
// Posizione 1: A livello anno (SSOT attuale)
yearsData[year].transactions = [...];

// Posizione 2: A livello mese (definita nel tipo ma non popolata)
yearsData[year].months[m].transactions = []; // Sempre vuoto
```

Il tipo `MonthlyData` definisce `transactions: Transaction[]` ma non viene mai popolato. Le transazioni sono effettivamente memorizzate solo a livello anno.

### 4. **Logica "Ripple Forward" Duplicata**

La stessa logica di propagazione dei saldi ai mesi futuri appare in **3 funzioni diverse**:

| Funzione                   | Linee   | Cosa fa                      |
| -------------------------- | ------- | ---------------------------- |
| `updateFinancials()`       | 480-578 | Propaga deltas a mesi futuri |
| `recordAssetTransaction()` | 855-999 | Propaga deltas a mesi futuri |
| `initializeYear()`         | 645-703 | Sovrascrive tutti i mesi     |

```typescript
// Codice ripetuto in updateFinancials e recordAssetTransaction:
for (let m = viewMonth + 1; m < 12; m++) {
  const futureMonth = updatedMonths[m];
  if (futureMonth) {
    const newAssets = { ...futureMonth.endingBalances.assets };
    Object.entries(assetDeltas).forEach(([id, delta]) => {
      if (delta !== 0) {
        newAssets[id] = Math.round(((newAssets[id] || 0) + delta) * 100) / 100;
      }
    });
    // ... resto della logica ...
  }
}
```

---

## Flusso Dati per Operazione

### Deposito/Prelievo Asset

```mermaid
sequenceDiagram
    participant UI as UI Component
    participant Ctx as FinanceContext
    participant YD as YearlyData

    UI->>Ctx: recordAssetTransaction("asset-1", 100, "DEPOSIT")
    Ctx->>YD: Legge prev.financials.assetBalances
    Ctx->>YD: Aggiorna months[viewMonth].endingBalances.assets
    Ctx->>YD: Ripple Forward a months[viewMonth+1...11]
    Ctx->>YD: Aggiorna globalBalances.assets
    Ctx->>YD: Aggiorna prev.financials.assetBalances (LEGACY)
    Ctx->>YD: Aggiunge transazione a prev.transactions
```

### Aggiornamento Saldo Fondo

```mermaid
sequenceDiagram
    participant UI as UI Component
    participant Ctx as FinanceContext
    participant YD as YearlyData

    UI->>Ctx: updateFinancials({ fundBalances: {...} })
    Ctx->>YD: Calcola deltas rispetto a monthData.endingBalances.funds
    Ctx->>YD: Aggiorna months[viewMonth].endingBalances
    Ctx->>YD: Ripple Forward a mesi successivi
    Ctx->>YD: Aggiorna globalBalances
    Note over Ctx,YD: ⚠️ NON crea transazione
```

### Relazione con Cloud Sync (Novità v1.0)

`FinanceContext` è agnostico rispetto al cloud. La sincronizzazione è gestita da `SyncContext` (vedi [cloud-sync-module.md](cloud-sync-module.md)) che:

1. Aspolta le modifiche (`isDirty`).
2. Serializza lo stato finanziario corrente (`exportSession()`).
3. Carica i dati dal cloud e li inietta (`loadSession()`).

---

## Moduli

che Accedono ai Dati

### Lettura Saldi Asset

| Modulo       | Accede a                                                               | File                                                        |
| ------------ | ---------------------------------------------------------------------- | ----------------------------------------------------------- |
| useAssets    | `financials.assetBalances`                                             | `features/assets/application/useAssets.ts`                  |
| useAnalytics | `financials.assetBalances`, `currentYearData.months[m].endingBalances` | `features/analytics/application/useAnalytics.ts`            |
| AssetsWidget | `currentYearData.globalBalances.assets`, `months[m].endingBalances`    | `features/assets/presentation/components/AssetsWidget.tsx`  |
| Layout       | `financials.assetBalances`                                             | `components/Layout.tsx`                                     |
| Transactions | `financials.assetBalances`                                             | `features/transactions/presentation/pages/Transactions.tsx` |

### Scrittura Saldi Asset

| Modulo                | Usa Funzione               | Aggiorna                                         |
| --------------------- | -------------------------- | ------------------------------------------------ |
| AssetTransactionModal | `recordAssetTransaction()` | Tutti i 3 storage                                |
| ConfigurationModal    | `initializeYear()`         | Tutti i 3 storage                                |
| CSV Import            | `dispatchTransactions()`   | Solo `months[m].endingBalances` + `transactions` |

> [!WARNING] > **Problema**: `dispatchTransactions()` non aggiorna `globalBalances` né propaga ai mesi futuri!

### Lettura Saldi Fondi

| Modulo      | Accede a                                          |
| ----------- | ------------------------------------------------- |
| useFunds    | `financials.fundBalances`, `globalBalances.funds` |
| useStrategy | `globalBalances.funds`                            |
| Layout      | `financials.fundBalances`                         |

---

## Problemi Critici

### 1. Incoerenza tra `globalBalances` e `endingBalances`

```typescript
// In updateFinancials():
const updatedGlobalBalances = {
  funds: {
    ...(prev.globalBalances?.funds || {}),
    ...data.fundBalances, // ⚠️ Prende il valore del mese corrente
  },
  // ...
};
```

`globalBalances` viene aggiornato con i saldi del mese corrente, ma se l'utente sta visualizzando Gennaio e modifica qualcosa, `globalBalances` non rifletterà i saldi di Dicembre.

**Comportamento Atteso**: `globalBalances` dovrebbe sempre essere uguale a `months[11].endingBalances` (o all'ultimo mese con dati).

### 2. `dispatchTransactions` Non Propaga

```typescript
// In dispatchTransactions():
return {
  ...prev,
  months: {
    ...prev.months,
    [month]: {
      ...currentMonth,
      endingBalances: { ... },
    },
  },
  transactions: [...],
  // ⚠️ MANCA: globalBalances update
  // ⚠️ MANCA: Ripple forward a mesi successivi
};
```

### 3. `recordAssetTransaction` Usa Dati Legacy

```typescript
const currentBalances = { ...prev.financials.assetBalances }; // ⚠️ Legge da legacy
```

Ma `prev.financials` è definito come `deprecated` nel tipo. Dovrebbe leggere da `months[viewMonth].endingBalances.assets`.

### 4. Campo `transactions` in `MonthlyData` Non Usato

Il tipo definisce:

```typescript
interface MonthlyData {
  transactions: Transaction[]; // ⚠️ Mai popolato
}
```

Ma le transazioni sono sempre memorizzate a livello `YearlyData.transactions`.

---

## Raccomandazioni di Refactoring

### Priorità Alta

1. **Unificare la fonte dei saldi**

   - Rimuovere `YearlyData.financials` (usato solo per legacy import)
   - Usare solo `months[m].endingBalances` per lettura/scrittura
   - `globalBalances` calcolato come derivato da `months[11].endingBalances`

2. **Estrarre funzione `rippleForward()`**

   ```typescript
   const rippleForward = (
     months: Record<number, MonthlyData>,
     fromMonth: number,
     assetDeltas: Record<string, number>,
     fundDeltas: Record<string, number>
   ): Record<number, MonthlyData>
   ```

3. **Fixare `dispatchTransactions()`**
   - Aggiungere logica ripple forward
   - Aggiornare `globalBalances`

### Priorità Media

4. **Decidere dove memorizzare le transazioni**

   - Opzione A: Solo a livello anno (rimuovere campo da `MonthlyData`)
   - Opzione B: A livello mese (migrare codice esistente)

5. **Rimuovere `SinkingFund.currentBalance`**
   - Non viene più letto, solo mantenuto per compatibilità

### Priorità Bassa

6. **Separare Context**
   - `SessionContext` per gestione sessione
   - `FinanceDataContext` per saldi e transazioni
   - `NotificationContext` per notifiche
   - `AuctionContext` per aste

---

## Interfaccia del Context

### State Esposto

| Campo             | Tipo                | Descrizione                          |
| ----------------- | ------------------- | ------------------------------------ |
| `sessionActive`   | `boolean`           | Se c'è una sessione attiva           |
| `isDirty`         | `boolean`           | Se ci sono modifiche non salvate     |
| `viewMonth`       | `number`            | Mese attualmente visualizzato (0-11) |
| `activeYear`      | `number`            | Anno attivo                          |
| `availableYears`  | `number[]`          | Anni disponibili ordinati desc       |
| `financials`      | `FinancialState`    | Saldi correnti (derivati)            |
| `configuration`   | `AppConfiguration`  | Configurazione anno corrente         |
| `transactions`    | `Transaction[]`     | Transazioni anno corrente            |
| `globalBalances`  | `{ funds, assets }` | Saldi cumulativi anno                |
| `currentYearData` | `YearlyData`        | Dati completi anno corrente          |
| `status`          | `StatementStatus`   | Stato del rendiconto                 |
| `auctions`        | `AuctionItem[]`     | Aste monitorate                      |
| `notifications`   | `Notification[]`    | Notifiche sistema                    |
| `isFirstRun`      | `boolean`           | Se è prima configurazione            |

### Azioni Sessione

| Funzione            | Descrizione                      |
| ------------------- | -------------------------------- |
| `startSession()`    | Inizia nuova sessione vuota      |
| `loadSession(data)` | Carica sessione da file          |
| `endSession()`      | Termina sessione corrente        |
| `exportSession()`   | Esporta dati come `ProtocolData` |
| `resetData()`       | Alias per `startSession()`       |
| `setDirty(value)`   | Imposta flag modifiche           |

### Azioni Anno

| Funzione                                  | Descrizione                             |
| ----------------------------------------- | --------------------------------------- |
| `changeYear(year)`                        | Cambia anno attivo                      |
| `createNewYear(year)`                     | Crea nuovo anno (eredita da precedente) |
| `deleteYear(year)`                        | Elimina anno                            |
| `finalizeYear(year)`                      | Finalizza anno (sola lettura)           |
| `initializeYear(assets, funds, profile?)` | Inizializza saldi anno                  |

### Azioni Finanziarie

| Funzione                                     | Descrizione                 |
| -------------------------------------------- | --------------------------- |
| `updateFinancials(data)`                     | Aggiorna saldi (con ripple) |
| `recordAssetTransaction(...)`                | Registra transazione asset  |
| `updateAssetRate(assetId, rate)`             | Aggiorna tasso interesse    |
| `dispatchTransactions(assetId, txs, month?)` | Import bulk da CSV          |
| `updateConfiguration(data)`                  | Aggiorna configurazione     |
| `toggleTask(taskId)`                         | Toggle step strategia       |

### Azioni Notifiche

| Funzione                                | Descrizione                |
| --------------------------------------- | -------------------------- |
| `addNotification(type, title, message)` | Aggiunge notifica          |
| `markNotificationRead(id)`              | Segna come letta           |
| `clearNotifications()`                  | Pulisce tutte le notifiche |

### Altre Azioni

| Funzione               | Descrizione              |
| ---------------------- | ------------------------ |
| `switchLanguage(lang)` | Cambia lingua UI         |
| `setViewMonth(month)`  | Cambia mese visualizzato |
| `addAuction(auction)`  | Aggiunge asta            |
| `removeAuction(id)`    | Rimuove asta             |

---

## Migrazione Dati (Migration Engine)

Il context include un motore di migrazione per file legacy:

```typescript
const migrateLegacyData = (legacyData: any): Record<number, YearlyData>
```

### Migrazioni Applicate

| Versione | Cosa Migra                                           |
| -------- | ---------------------------------------------------- |
| V2.9     | Aggiunge `configuration.language` se mancante        |
| V3.1     | Aggiunge `budgetCategories` e `subscriptions`        |
| V3.3     | Converte vecchi `monthlyTasks` in `strategyProgress` |
| V3.4     | Crea `globalBalances` da fonti legacy                |

---

## Dipendenze

### Imports Interni

- `../types` - Tipi TypeScript
- `../constants` - `DEFAULT_CONFIG`, `DEFAULT_STRATEGIES`
- `../services/financeService` - Funzioni utility

### Imports Esterni

- `react` - React hooks
- `react-i18next` - Internazionalizzazione

---

## Esempio di Utilizzo

```typescript
import { useFinance } from "@context/FinanceContext";

const MyComponent = () => {
  const {
    financials,
    configuration,
    recordAssetTransaction,
    updateConfiguration,
  } = useFinance();

  const handleDeposit = () => {
    recordAssetTransaction(
      "asset-id",
      100,
      "DEPOSIT",
      "Stipendio Gennaio",
      undefined, // targetAssetId
      new Date().toISOString(),
      "salary-category"
    );
  };

  return <div>Saldo: {financials.assetBalances["asset-id"]}</div>;
};
```
