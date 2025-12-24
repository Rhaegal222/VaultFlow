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
│  application/         → Servizi calcolo imposte                 │
├─────────────────────────────────────────────────────────────────┤
│  TaxCalendar.tsx      → Calendario scadenze fiscali             │
│  TaxEstimatorWidget   → Widget stima IRPEF                      │
│  Tax.tsx              → Pagina principale                       │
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

### `TaxCalendar.tsx`

Calendario che mostra le scadenze fiscali con stato pagamento.

| Prop           | Tipo            | Descrizione            |
| :------------- | :-------------- | :--------------------- |
| `deadlines`    | `TaxDeadline[]` | Lista scadenze         |
| `onTogglePaid` | `(id) => void`  | Toggle stato pagamento |

### `TaxEstimatorWidget.tsx`

Widget che calcola la stima IRPEF basandosi sul reddito annuale.

| Prop           | Tipo     | Descrizione                 |
| :------------- | :------- | :-------------------------- |
| `annualIncome` | `number` | Reddito lordo annuale       |
| `deductions`   | `number` | Totale deduzioni/detrazioni |

---

## 5. Logica Interna e Hooks

- **Hooks:** Calcolo imposte via funzione pura.
- **Calcoli IRPEF:**
  ```
  Per ogni scaglione:
    Se income > maxIncome: tax += (maxIncome - minIncome) × rate
    Altrimenti: tax += (income - minIncome) × rate
  ```

---

## 6. Esempio d'uso

```tsx
import { TaxEstimatorWidget } from "@/features/tax";

const TaxDashboard = () => {
  const annualIncome = 40000; // € 40.000
  const deductions = 2000; // Spese mediche, ecc.

  return (
    <TaxEstimatorWidget annualIncome={annualIncome} deductions={deductions} />
  );
};
```

---

## 7. Stato Alpha e Debito Tecnico

- [x] **Completato:**
  - Data model completo per scadenze e scaglioni
  - Aliquote IRPEF 2024 integrate
  - Struttura base per deducibili
- [ ] **Limitazioni:**
  - UI minima, componenti placeholder
  - Nessun calcolo detrazioni reale
  - Manca gestione CU/730
- [ ] **TODO v0.3.0:**
  - Implementare pagina Tax completa
  - Aggiungere promemoria scadenze
  - Calcolo automatico da transazioni categorizzate
  - Supporto partita IVA (regime forfettario)
