# Funds & Goals Module - Documentazione Tecnica

> Versione: 3.3.0 | Ultima modifica: 24 Dicembre 2024

## Panoramica

Il modulo **Fondi & Obiettivi** implementa un sistema di **Sinking Funds** per la gestione di obiettivi finanziari e accantonamenti periodici. Permette di definire obiettivi di risparmio, allocare quote mensili e tracciare il progresso verso il raggiungimento dell'obiettivo.

---

## Architettura

```
┌─────────────────────────────────────────────────────────────────┐
│                      FUNDS & GOALS MODULE                       │
├─────────────────────────────────────────────────────────────────┤
│  types.ts          → SinkingFund, FundSubItem interfaces        │
│  constants.ts      → FUND_TEMPLATES                             │
│  FinanceContext    → fundBalances state management              │
├─────────────────────────────────────────────────────────────────┤
│  Funds.tsx         → Pagina principale lista fondi              │
│  FundCard.tsx      → Card espandibile con dettagli e azioni     │
│  FundEditModal     → Modal creazione/modifica fondo             │
│  FundsList.tsx     → Widget dashboard compatto                  │
└─────────────────────────────────────────────────────────────────┘
```

---

## Data Model

### `SinkingFund`

```typescript
interface SinkingFund {
  id: string; // UUID unico
  name: string; // Nome fondo (es. "Viaggio in Giappone")
  icon?: string; // Icona Lucide (Target, Plane, Car, etc.)
  items: FundSubItem[]; // Voci di allocazione
  targetAmount?: number; // Obiettivo totale (calcolato da items)
  currentBalance: number; // Saldo attuale accantonato
  linkedVehicleId?: string; // V3.0: Link a veicolo Garage
  linkedAssetId?: string; // V3.2: Link a asset reale (Salvadanaio)
  lastAllocated?: string; // Formato: "YYYY-MM"
  deadline?: string; // ISO Date per obiettivi con scadenza
}
```

### `FundSubItem`

```typescript
interface FundSubItem {
  id: string;
  label: string; // Descrizione voce (es. "Volo Aereo")
  monthlyAllocation: number; // Quota mensile normalizzata
  nominalAmount: number; // Importo nominale inserito
  frequency: Frequency; // Frequenza del costo
  isEssential: boolean; // Flag priorità
}
```

---

## Fund Templates

Templates predefiniti in `constants.ts`:

| Template        | Icon      | Descrizione            | Voci Default                     |
| --------------- | --------- | ---------------------- | -------------------------------- |
| `goal`          | Target    | Obiettivo Generico     | Risparmio                        |
| `goal_deadline` | Hourglass | Obiettivo con Scadenza | Risparmio                        |
| `travel`        | Plane     | Viaggio                | Volo, Alloggio, Attività, Budget |
| `car_deposit`   | Car       | Anticipo Auto          | Acconto                          |
| `emergency`     | Shield    | Fondo Emergenze        | Emergenze                        |

---

## Componenti

### 1. `Funds.tsx` Page

**Path**: `pages/Funds.tsx`

Pagina principale con:

- Header con pulsante "Aggiungi Fondo"
- Lista di `FundCard` per ogni fondo
- Empty state con CTA

**Handlers principali**:

```typescript
handleSaveFund(fund); // Salva nuovo/esistente in configuration.sinkingFunds
handleDeleteFund(fundId); // Rimuove fondo e relativo balance
handleAllocateFund(fund, amount, monthStr); // Accantona quota mensile
```

---

### 2. `FundCard.tsx` Component

**Path**: `components/modules/finance/FundCard.tsx`

Card espandibile che mostra:

- Nome fondo e obiettivo target
- Saldo attuale e quota mensile
- Lista voci di allocazione (expanded)
- Pulsante "Accantona Mensile"

**Logica di Allocazione**:

```typescript
// Determina il prossimo mese da allocare
if (fund.lastAllocated) {
  // Calcola mese successivo
  nextAllocMonthStr = parseNextMonth(fund.lastAllocated);
  // Abilita solo se ≤ mese corrente
  canAllocate = nextAllocMonthStr <= currentRealMonthStr;
} else {
  // Prima allocazione: mese corrente
  canAllocate = true;
}
```

---

### 3. `FundEditModal.tsx` Modal

**Path**: `components/modals/FundEditModal.tsx`

Editor completo per creare/modificare fondi:

**Features**:

- Template selector (dropdown)
- Link a asset reale (PIGGY_BANK, LIQUIDITY)
- Lista voci con `RecurrenceInput`
- Footer con statistiche (Target, Mensile)

**Calcoli automatici**:

```typescript
// Totale obiettivo = somma importi nominali
totalTargetAmount = items.reduce((acc, i) => acc + i.nominalAmount, 0);

// Allocazione mensile = somma normalizzata
totalMonthlyAllocation = items.reduce(
  (acc, i) => acc + normalizeToMonthly(i.nominalAmount, i.frequency),
  0
);
```

---

## Integrazione con Strategy Engine

Il modulo Fondi è integrato con il Strategy Engine tramite:

### AmountSource: `SINKING_FUNDS`

```typescript
// In useStrategy.ts
case "SINKING_FUNDS":
  return sinkingFunds.reduce((acc, fund) => {
    const fundTotal = fund.items.reduce(
      (sum, item) => sum + item.monthlyAllocation, 0
    );
    return acc + fundTotal;
  }, 0);
```

### Transaction Trigger

Quando lo Step 2 della strategia "Bancomat Inverso" viene eseguito:

```typescript
sinkingFunds.forEach((fund) => {
  if (fund.linkedAssetId) {
    recordAssetTransaction(
      sourceAccountId,
      fund.monthlyAllocation,
      "TRANSFER",
      `Versamento: ${fund.name}`,
      fund.linkedAssetId
    );
  }
});
```

---

## Integrazione con Garage

I fondi possono essere collegati a veicoli:

```typescript
interface SinkingFund {
  linkedVehicleId?: string; // ID del veicolo nel Garage
}
```

**Sync automatica**: Il modulo Garage può creare/aggiornare un fondo dedicato ai costi del veicolo (bollo, assicurazione, manutenzione).

---

## State Management

### Configuration

```typescript
// In AppConfiguration
sinkingFunds: SinkingFund[]
```

### Financial State

```typescript
// In FinancialState (legacy) / MonthlyData.endingBalances.funds
fundBalances: Record<string, number>; // fundId -> balance
```

---

## File Structure

```
VaultFlow/
├── types.ts                    # SinkingFund, FundSubItem
├── constants.ts                # FUND_TEMPLATES
├── pages/
│   └── Funds.tsx               # Pagina lista fondi
├── components/
│   ├── modals/
│   │   ├── FundEditModal.tsx   # Modal creazione/modifica
│   │   └── FundTemplateModal.tsx
│   ├── modules/finance/
│   │   ├── FundCard.tsx        # Card espandibile
│   │   └── FundsList.tsx       # Widget dashboard
│   └── configuration/
│       └── StepFunds.tsx       # Step wizard configurazione
└── services/
    └── financeService.ts       # calculateTotalSinkingFunds
```

---

## Localizzazione

Chiavi principali in `locales/translations.ts`:

```typescript
funds: {
  title: "Fondi & Obiettivi",
  subtitle: "Sinking Funds e Risparmi",
  target: "Obiettivo",
  current: "Attuale",
  allocation: "Allocazione",
  add_fund: "Aggiungi Fondo",
  allocate_monthly: "Accantona Mensile",
  up_to_date: "Tutto aggiornato",
  future_date_warning: "Non puoi accantonare in anticipo",
}
```

---

## Best Practices

1. **Frequenza corretta**: Usa la frequenza appropriata per ogni voce (ANNUAL per bollo, MONTHLY per risparmio generico)
2. **Link Asset**: Collega fondi a Salvadanai reali per tracciamento preciso
3. **Template**: Usa templates per velocizzare la creazione
4. **Allocazione regolare**: Esegui "Accantona Mensile" ogni mese per mantenere il tracking
5. **Garage Sync**: Collega fondi veicoli per automazione Step 2 strategia
