# Modulo: Analytics

> **Stato:** Versione 0.3.0

## 1. Panoramica

Il modulo **Analytics** fornisce strumenti di visualizzazione per l'analisi del patrimonio netto, del tasso di risparmio e della distribuzione delle spese. Aggrega i dati da transazioni reali per generare insight finanziari accurati.

---

## 2. Architettura

```
┌─────────────────────────────────────────────────────────────────┐
│                        ANALYTICS MODULE                         │
├─────────────────────────────────────────────────────────────────┤
│  application/useAnalytics   → Hook dati reali transazioni      │
│  application/useProjections → Hook proiezioni future           │
├─────────────────────────────────────────────────────────────────┤
│  NetWorthChart.tsx          → Grafico patrimonio netto         │
│  SpendingPieChart.tsx       → Grafico a torta spese reali      │
│  ProjectionsChart.tsx       → Proiezioni con confidenza        │
│  ExportAnalytics.tsx        → Export CSV/JSON                  │
│  AnalyticsPage.tsx          → Dashboard principale             │
└─────────────────────────────────────────────────────────────────┘
```

---

## 3. Interfacce (Types)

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

## 4. Hooks

### `useAnalytics()`

Hook principale per dati storici e calcoli basati su transazioni reali.

| Funzione                     | Descrizione                          |
| :--------------------------- | :----------------------------------- |
| `currentNetWorth`            | Patrimonio netto attuale             |
| `getNetWorthHistory()`       | Storico N mesi                       |
| `getSpendingBreakdown()`     | Spese per categoria (da transazioni) |
| `getRealSavingsRate()`       | Tasso risparmio reale                |
| `getActualMonthlyIncome()`   | Entrate effettive da transazioni     |
| `getActualMonthlyExpenses()` | Spese effettive da transazioni       |
| `getSummary()`               | KPI riepilogativo                    |

### `useProjections()`

Hook per proiezioni future basate su trend storici.

| Funzione                          | Descrizione                          |
| :-------------------------------- | :----------------------------------- |
| `getNetWorthProjection()`         | Proiezione patrimonio con confidenza |
| `getGoalProjections()`            | Stima completamento obiettivi        |
| `getDebtPayoffProjections()`      | Stima estinzione debiti              |
| `getFinancialFreedomProjection()` | Overview libertà finanziaria         |

---

## 5. Componenti

### `AnalyticsPage.tsx`

Dashboard con:

- Time range selector (3m, 6m, 1y, All)
- Summary cards (patrimonio, risparmio, top spesa)
- Net Worth chart
- Spending breakdown
- Projections section
- Goals & Debt summary
- Export button

### `ProjectionsChart.tsx`

Grafico che mostra:

- Storico patrimonio (area chart)
- Proiezione futura (linea)
- Intervalli di confidenza (±1σ, ±2σ)

### `ExportAnalytics.tsx`

Export dati in:

- **CSV**: Formato tabellare per Excel
- **JSON**: Dati strutturati per backup

---

## 6. Calcoli

### Dati Reali (non budget)

- **Entrate** = Σ(transazioni INCOME nel periodo)
- **Spese** = Σ(transazioni EXPENSE nel periodo) + Costi Garage
- **Risparmio** = (Entrate - Spese) / Entrate × 100

### Proiezioni

- **Media risparmio** = media ultimi N mesi
- **Varianza** = deviazione standard risparmi
- **Confidenza 68%** = ±1σ
- **Confidenza 95%** = ±2σ

---

## 7. Stato e TODO

- [x] **Completato:**
  - Calcolo Net Worth in tempo reale
  - Storico con time range selector (3m, 6m, 1y, All)
  - Breakdown spese da transazioni reali
  - Tasso risparmio reale (non budget)
  - Proiezioni con intervalli di confidenza
  - Stima completamento obiettivi
  - Stima estinzione debiti
  - Export CSV/JSON
  - Integrazione costi Garage
  - Privacy mode support
- [ ] **TODO:**
  - Comparazione anno su anno
  - PDF report mensile
  - Grafici interattivi drill-down
