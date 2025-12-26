# Modulo: Analytics

> **Stato:** Versione 0.2.0-alpha (Sperimentale)

## 1. Panoramica

Il modulo **Analytics** fornisce strumenti di visualizzazione per l'analisi del patrimonio netto, del tasso di risparmio e della distribuzione delle spese. Aggrega i dati da altri moduli per generare insight finanziari.

---

## 2. Architettura

```
┌─────────────────────────────────────────────────────────────────┐
│                        ANALYTICS MODULE                         │
├─────────────────────────────────────────────────────────────────┤
│  domain/types.ts      → Interfacce dati aggregati               │
│  application/useAnalytics → Hook aggregazione e KPI             │
├─────────────────────────────────────────────────────────────────┤
│  NetWorthChart.tsx    → Grafico patrimonio netto                │
│  SavingsRateWidget    → Widget tasso di risparmio               │
│  SpendingPieChart     → Grafico a torta delle spese             │
│  AnalyticsPage.tsx    → Dashboard principale                    │
└─────────────────────────────────────────────────────────────────┘
```

---

## 3. Interfaccia (Types)

| Tipo               | Descrizione                                            |
| :----------------- | :----------------------------------------------------- |
| `NetWorthSnapshot` | Snapshot mensile del patrimonio (assets, funds, debts) |
| `SpendingCategory` | Categoria di spesa con percentuale e colore            |
| `SavingsRateData`  | Dati mensili per calcolo tasso risparmio               |
| `AnalyticsSummary` | Riepilogo KPI principali                               |

### `NetWorthSnapshot`

```typescript
interface NetWorthSnapshot {
  date: string; // ISO date (YYYY-MM)
  totalAssets: number;
  totalFunds: number;
  totalDebt: number;
  netWorth: number; // assets + funds - debt
}
```

### `AnalyticsSummary`

```typescript
interface AnalyticsSummary {
  currentNetWorth: number;
  netWorthChange: number;
  netWorthChangePercent: number;
  avgMonthlySavings: number;
  topSpendingCategory: string;
}
```

---

## 4. Componenti

### `AnalyticsPage.tsx`

Dashboard centrale che aggrega i grafici e le statistiche principali.

### `NetWorthChart.tsx`

Grafico lineare che visualizza l'andamento del patrimonio netto. Utilizza `recharts` per la visualizzazione.

### `SpendingPieChart.tsx`

Grafico a torta che mostra la distribuzione delle spese per categoria basandosi sul budget corrente.

---

## 5. Logica Interna e Hooks

- **Hook:** `useAnalytics()`
- **Dipendenze:** Dati da `FinanceContext` (assets, funds, configuration).
- **Calcoli:**
  - Net Worth = Σ(assets) + Σ(funds) - Σ(debts)
  - Savings Rate = (Income - Budget) / Income × 100
  - Net Worth Change = Current - Previous Month Snapshot

---

## 6. Esempio d'uso

```tsx
import { AnalyticsPage } from "@/features/analytics";

const App = () => {
  return <AnalyticsPage />;
};
```

---

## 7. Stato Modulo e TODO

- [x] **Completato:**
  - Calcolo Net Worth in tempo reale integrando Asset, Fondi e Debiti
  - Visualizzazione storica (ultimi 6 mesi) basata su snapshot mensili
  - Breakdown spese per categoria (Pie Chart)
  - Calcolo Tasso di Risparmio basato su entrate/budget
  - KPI Summary (Variazione %, Categoria top, Risparmio stimato)
- [ ] **Limitazioni:**
  - Storico basato su snapshots di chiusura mese (Ending Balances)
  - Grafici ancora in fase di raffinamento estetico
- [ ] **TODO v0.3.0:**
  - Filtro per range temporale (3m, 6m, 1y, All)
  - Comparazione tra anni diversi
  - Export dati in CSV/JSON
