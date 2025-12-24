# Strategy Module - Documentazione Tecnica

> Versione: 3.3.0 | Ultima modifica: 24 Dicembre 2024

## Panoramica

Il modulo Strategy di VaultFlow implementa un **Strategy Engine** che permette di definire protocolli finanziari personalizzabili, composti da step eseguibili mensilmente. La strategia di default è il "**Bancomat Inverso**", un protocollo di allocazione automatica del reddito.

---

## Architettura

```
┌─────────────────────────────────────────────────────────────────┐
│                         STRATEGY MODULE                         │
├─────────────────────────────────────────────────────────────────┤
│  types.ts          → Interfacce TypeScript                      │
│  constants.ts      → DEFAULT_STRATEGIES                         │
│  useStrategy.ts    → Hook business logic                        │
│  FinanceContext    → State management                           │
├─────────────────────────────────────────────────────────────────┤
│  Strategy.tsx      → Pagina principale checklist                │
│  StrategyCard.tsx  → Widget dashboard compatto                  │
│  StrategyEditor    → Modal creazione/modifica strategia         │
└─────────────────────────────────────────────────────────────────┘
```

---

## Data Model

### `Strategy`

```typescript
interface Strategy {
  id: string; // UUID unico
  name: string; // Nome strategia (es. "Bancomat Inverso")
  description?: string; // Descrizione opzionale
  steps: StrategyStep[]; // Array step ordinati
}
```

### `StrategyStep`

```typescript
interface StrategyStep {
  id: string; // UUID step
  order: number; // Ordine esecuzione (1-N)
  label: string; // Titolo step (es. "Verifica Accredito Entrate")
  description: string; // Descrizione dettagliata
  type: StepType; // "CHECK" | "TRANSFER" | "INCOME" | "EXPENSE"
  flow: {
    fromAccountId?: string; // Asset sorgente (per TRANSFER)
    toAccountId?: string; // Asset destinazione (per TRANSFER)
    amountSource: AmountSource; // Fonte calcolo importo
    customAmount?: number; // Importo fisso (se CUSTOM)
    incomeSourceId?: string; // ID Entrata collegata (se INCOME_SOURCE)
  };
  isCompleted: boolean; // Stato completamento
}
```

### `AmountSource` (Enum)

| Valore          | Descrizione            | Calcolo                                     |
| --------------- | ---------------------- | ------------------------------------------- |
| `TOTAL_INCOME`  | Totale entrate mensili | Somma `incomeSources` normalizzati          |
| `SINKING_FUNDS` | Quote fondi obiettivo  | Somma `monthlyAllocation` di tutti i fondi  |
| `LIFESTYLE`     | Costi lifestyle        | Abbonamenti + Budget variabile + Veicoli    |
| `SURPLUS`       | Eccedenza disponibile  | Income - Funds - Lifestyle                  |
| `CUSTOM`        | Importo personalizzato | Usa `customAmount` fisso                    |
| `INCOME_SOURCE` | Entrata specifica      | Usa `expectedAmount` dell'entrata collegata |

---

## Strategia Default: Bancomat Inverso

La strategia preconfigurata "Bancomat Inverso" è un protocollo in 5 step:

| Step | Label                            | Tipo     | AmountSource  |
| ---- | -------------------------------- | -------- | ------------- |
| 1    | Verifica Accredito Entrate       | CHECK    | TOTAL_INCOME  |
| 2    | Accantonamento Fondi Speciali    | TRANSFER | SINKING_FUNDS |
| 3    | Segregazione Budget Vita & Costi | TRANSFER | LIFESTYLE     |
| 4    | Reintegro Cassa Fisica (Cash)    | CHECK    | CUSTOM        |
| 5    | Bonifico Surplus (Investimenti)  | TRANSFER | SURPLUS       |

### Logica di Esecuzione

```
Step 1: Verifica che stipendio sia arrivato (manuale)
    ↓
Step 2: Trasferisci quote mensili verso fondi obiettivo
    ↓
Step 3: Separa budget per abbonamenti + spese variabili
    ↓
Step 4: Controlla contanti portafoglio (manuale)
    ↓
Step 5: Residuo → Investimenti/PAC
```

---

## Componenti

### 1. `useStrategy` Hook

**Path**: `hooks/useStrategy.ts`

Hook custom che fornisce accesso alla strategia attiva e metodi di esecuzione.

```typescript
const {
  activeStrategy, // Strategia attiva
  strategies, // Lista tutte le strategie
  calculateAmount, // Calcola importo per AmountSource
  getStepAmount, // Importo di uno step
  executeStep, // Esegui step (crea transazione)
  undoStep, // Annulla step
} = useStrategy();
```

#### `executeStep(strategyId, stepId)`

Esegue lo step e:

1. Se `TRANSFER` + `SINKING_FUNDS`: crea una transazione per ogni fondo con `linkedAssetId`
2. Se `TRANSFER` con `fromAccountId` e `toAccountId`: crea singola transazione
3. Marca lo step come `isCompleted: true`

---

### 2. `Strategy.tsx` Page

**Path**: `pages/Strategy.tsx`

Pagina principale con:

- Dropdown selezione strategia attiva
- Lista step con stato completamento
- Pulsanti Esegui/Verifica per ogni step
- Chip che mostra `amountSource` e importo calcolato

---

### 3. `StrategyCard.tsx` Widget

**Path**: `components/dashboard/StrategyCard.tsx`

Componente compatto per Dashboard:

- Progress bar percentuale completamento
- Lista step con stato visivo
- Pulsanti azione inline
- Mostra mese/anno corrente

---

### 4. `StrategyEditor.tsx` Modal

**Path**: `components/modals/StrategyEditor.tsx`

Editor per creare/modificare strategie:

- Drag-and-drop riordino step
- Selezione tipo: CHECK, TRANSFER, INCOME, EXPENSE
- Configurazione flow: amountSource + toAccountId
- Salvataggio in `configuration.strategies`

---

## Integrazione v3.3.0 - Monthly Model

Con l'introduzione del **modello temporale mensile**, la strategia opera a livello di mese:

### `StrategyStepProgress`

```typescript
interface StrategyStepProgress {
  stepId: string;
  isCompleted: boolean;
  completedAt?: number; // timestamp
}
```

### Archiving per Mese

| Funzione                     | Comportamento v3.3.0                            |
| ---------------------------- | ----------------------------------------------- |
| `toggleTask()`               | Salva in `months[viewMonth].strategyProgress[]` |
| `getMonthlyStrategyTasks()`  | Legge progresso dal mese specifico              |
| `calculateMonthlyProgress()` | % step completati nel mese                      |
| `calculateAnnualProgress()`  | % mesi con tutti step completati                |

---

## Calcolo Importi

### `calculateAmount(source: AmountSource)`

```typescript
switch (source) {
  case "TOTAL_INCOME":
    // Somma entrate standard normalizzate a mensile
    return incomeSources.reduce(
      (acc, src) => acc + normalizeToMonthly(src.expectedAmount, src.frequency),
      0
    );

  case "SINKING_FUNDS":
    // Somma monthlyAllocation di tutti i fondi
    return sinkingFunds.reduce(
      (acc, fund) =>
        acc + fund.items.reduce((s, i) => s + i.monthlyAllocation, 0),
      0
    );

  case "LIFESTYLE":
    // Abbonamenti + Budget Variabile + Veicoli (da Garage)
    return subscriptions + budgetCategories + vehicleCosts;

  case "SURPLUS":
    // Ciò che resta dopo allocazioni
    return Math.max(0, INCOME - FUNDS - LIFESTYLE);
}
```

---

## File Structure

```
VaultFlow/
├── types.ts                    # Strategy, StrategyStep, StrategyTask
├── constants.ts                # DEFAULT_STRATEGIES
├── hooks/
│   └── useStrategy.ts          # Hook logica business
├── pages/
│   └── Strategy.tsx            # Pagina checklist completa
├── components/
│   ├── dashboard/
│   │   └── StrategyCard.tsx    # Widget dashboard
│   └── modals/
│       └── StrategyEditor.tsx  # Modal editor step
└── services/
    └── financeService.ts       # getMonthlyStrategyTasks, calculateMonthlyProgress
```

---

## Localizzazione

Le stringhe UI sono in `locales/translations.ts` sotto la chiave `strategy`:

```typescript
strategy: {
  checklist_title: "Protocollo Mensile",
  checklist_desc: "Esegui gli step della strategia attiva.",
  editor: {
    title_new: "Nuova Strategia",
    title_edit: "Modifica Strategia",
    name_label: "Nome Strategia",
    steps_label: "Passaggi",
    add_step: "Aggiungi Passaggio",
    types: { CHECK, TRANSFER, INCOME, EXPENSE },
    sources: { TOTAL_INCOME, SINKING_FUNDS, LIFESTYLE, SURPLUS, CUSTOM },
  },
  actions: {
    execute: "Esegui",
    verify: "Verifica",
    create_new: "Nuova Strategia",
  },
}
```

---

## Best Practices

1. **Step Atomici**: Ogni step dovrebbe rappresentare una singola azione finanziaria
2. **Ordine Logico**: CHECK prima di TRANSFER (verifica prima di spendere)
3. **SURPLUS Ultimo**: Lo step surplus deve sempre essere alla fine
4. **Link Asset**: Per TRANSFER, configurare sempre `toAccountId`
5. **Monthly Reset**: Gli step si resettano ad ogni nuovo mese

---

## Import/Export - File .valueflow

Il modulo supporta l'import di strategie tramite **drag-and-drop** di file `.valueflow`.

### Formato File

I file `.valueflow` sono file JSON con la seguente struttura:

```json
{
  "version": "1.0",
  "type": "strategy",
  "data": {
    "name": "Nome Strategia",
    "description": "Descrizione opzionale",
    "steps": [
      {
        "label": "Nome Step",
        "description": "Descrizione step",
        "type": "INCOME | EXPENSE | TRANSFER | CHECK",
        "flow": {
          "fromAccountId": null,
          "toAccountId": null,
          "fundId": null,
          "amountSource": "CUSTOM | TOTAL_INCOME | SINKING_FUNDS | LIFESTYLE | SURPLUS",
          "customAmount": 0
        },
        "scheduledDate": "2024-12-24"
      }
    ]
  }
}
```

### Campi

| Campo                | Tipo   | Descrizione                          |
| -------------------- | ------ | ------------------------------------ |
| `version`            | string | Versione formato (attualmente "1.0") |
| `type`               | string | Tipo file, deve essere "strategy"    |
| `data.name`          | string | Nome strategia (obbligatorio)        |
| `data.description`   | string | Descrizione opzionale                |
| `data.steps[]`       | array  | Lista step ordinati                  |
| `step.label`         | string | Etichetta step (obbligatorio)        |
| `step.type`          | enum   | INCOME, EXPENSE, TRANSFER, CHECK     |
| `step.flow`          | object | Configurazione flusso finanziario    |
| `step.scheduledDate` | string | Data ISO (opzionale, null = oggi)    |

> **Note:**
>
> - Gli ID asset/fund sono `null` nel file. L'utente li assegna dopo l'import.
> - Gli UUID per strategy e step vengono generati automaticamente all'import.

### Come Importare

1. Trascina un file `.valueflow` sulla pagina Strategia
2. Un overlay confermerà il riconoscimento del file
3. L'editor si aprirà con la strategia importata
4. Assegna gli asset/fondi mancanti
5. Salva la strategia

### Funzioni Domain Layer

```typescript
// Parsing
parseValueflowFile(content: string): Strategy | null

// Export
createValueflowFile(strategy: Strategy): string
```
