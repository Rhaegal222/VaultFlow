# Modulo: Tax

> **Stato:** Versione 0.2.0-alpha (Sperimentale)

## 1. Panoramica

Il modulo **Tax** gestisce gli aspetti fiscali: calcolo IRPEF stimato, scadenze fiscali (IMU, TARI, F24) e tracciamento delle spese deducibili. Include le aliquote IRPEF italiane 2024.

---

## 2. Architettura

```
┌─────────────────────────────────────────────────────────────────┐
│                           TAX MODULE                            │
├─────────────────────────────────────────────────────────────────┤
│  domain/types.ts      → TaxBracket, TaxDeadline, DeductibleItem │
│  application/useTax   → Hook gestione logica fiscale            │
├─────────────────────────────────────────────────────────────────┤
│  TaxCalendar.tsx      → Calendario scadenze fiscali             │
│  TaxEstimatorWidget   → Widget stima IRPEF                      │
│  TaxPage.tsx          → Pagina principale dashboard fiscale     │
└─────────────────────────────────────────────────────────────────┘
```

---

## 3. Interfaccia (Types)

### `TaxBracket`

```typescript
interface TaxBracket {
  minIncome: number;
  maxIncome: number | null; // null = no upper limit
  rate: number; // es. 0.23 per 23%
  baseTax?: number; // Imposta cumulata da scaglioni inferiori
}
```

### `TaxDeadline`

```typescript
interface TaxDeadline {
  id: string;
  name: string; // es. "Acconto IMU"
  date: string; // ISO date
  type: "IMU" | "TARI" | "IRPEF" | "IVA" | "OTHER";
  isPaid: boolean;
  amount?: number;
}
```

### `DeductibleItem`

```typescript
interface DeductibleItem {
  id: string;
  transactionId?: string; // Link a transazione
  description: string;
  amount: number;
  category: string; // "medical", "education", "donations"
  date: string;
}
```

### `ITALIAN_TAX_BRACKETS` (Costante)

```typescript
const ITALIAN_TAX_BRACKETS: TaxBracket[] = [
  { minIncome: 0, maxIncome: 28000, rate: 0.23, baseTax: 0 },
  { minIncome: 28000, maxIncome: 50000, rate: 0.35, baseTax: 6440 },
  { minIncome: 50000, maxIncome: null, rate: 0.43, baseTax: 14140 },
];
```

---

## 4. Componenti

### `TaxPage.tsx`

Pagina principale che coordina la visualizzazione delle scadenze e la stima IRPEF.

| Sezione            | Descrizione                                     |
22: | `Summary Cards`    | Recap IRPEF, Detrazioni e Reddito Netto         |
23: | `TaxCalendar`      | Elenco scadenze con stato pagamento              |
24: | `IRPEF Breakdown`  | Dettaglio per scaglioni e applicazione credito  |

### `TaxCalendar.tsx`

Componente lista per la visualizzazione e gestione delle scadenze.

### `TaxEstimatorWidget.tsx`

Widget compatto per la stima rapida dell'IRPEF utilizzabile in altre dashboard.

---

## 5. Logica Interna e Hooks

- **Hook:** `useTax()`
- **Calcoli IRPEF:**
  ```
  Per ogni scaglione:
    Se income > maxIncome: tax += (maxIncome - minIncome) × rate
    Altrimenti: tax += (income - minIncome) × rate
  ```
- **Detrazioni:** Applicazione credito d'imposta del 19% sul totale delle spese deducibili.

---

## 6. Esempio d'uso

```tsx
import { TaxPage } from "@/features/tax";

const App = () => {
  return <TaxPage />;
};
```

---

## 7. Stato Modulo e TODO

- [x] **Completato:**
  - Data model completo per scadenze e scaglioni
  - Aliquote IRPEF 2024 integrate
  - Hook `useTax` con logica di calcolo e persistenza
  - UI completa con Dashboard, Calendar e Modal creazione
  - Supporto detrazioni automatiche (19%)
- [ ] **Limitazioni:**
  - Calcolo detrazioni semplificato (solo 19%)
  - Manca gestione CU/730 pre-compilato
- [ ] **TODO v0.3.0:**
  - Supporto partita IVA (regime forfettario)
  - Notifiche push/email per scadenze imminenti
  - Export PDF per riepilogo fiscale
