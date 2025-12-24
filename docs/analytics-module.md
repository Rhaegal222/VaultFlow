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
│  application/         → Servizi di calcolo (se presenti)        │
├─────────────────────────────────────────────────────────────────┤
│  NetWorthChart.tsx    → Grafico patrimonio netto                │
│  SavingsRateWidget    → Widget tasso di risparmio               │
│  SpendingPieChart     → Grafico a torta delle spese             │
│  Analytics.tsx        → Pagina principale                       │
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
  totalAssets: number; // Somma valore asset
  totalFunds: number; // Somma saldi fondi
  totalDebt: number; // Somma debiti residui
  netWorth: number; // assets + funds - debt
}
```

### `AnalyticsSummary`

```typescript
interface AnalyticsSummary {
  currentNetWorth: number;
  netWorthChange: number; // vs mese precedente
  netWorthChangePercent: number;
  avgMonthlySavings: number;
  topSpendingCategory: string;
}
```

---

## 4. Componenti

### `NetWorthChart.tsx`

Grafico lineare che visualizza l'andamento del patrimonio netto nel tempo.

| Prop     | Tipo                 | Descrizione                  |
| :------- | :------------------- | :--------------------------- |
| `data`   | `NetWorthSnapshot[]` | Array di snapshot mensili    |
| `height` | `number`             | Altezza del grafico in pixel |

### `SavingsRateWidget.tsx`

Widget che mostra il tasso di risparmio mensile.

| Prop   | Tipo                | Descrizione  |
| :----- | :------------------ | :----------- |
| `data` | `SavingsRateData[]` | Dati mensili |

### `SpendingPieChart.tsx`

Grafico a torta che mostra la distribuzione delle spese per categoria.

| Prop         | Tipo                 | Descrizione                         |
| :----------- | :------------------- | :---------------------------------- |
| `categories` | `SpendingCategory[]` | Categorie con importi e percentuali |

---

## 5. Logica Interna e Hooks

- **Hooks:** `useMemo` per aggregazione dati.
- **Dipendenze:** Dati da `FinanceContext` (assets, funds, transactions).
- **Calcoli:**
  - Net Worth = Σ(assets) + Σ(funds) - Σ(debts)
  - Savings Rate = (Income - Expenses) / Income × 100

---

## 6. Esempio d'uso

```tsx
import { NetWorthChart } from "@/features/analytics";

const Dashboard = () => {
  const snapshots = useNetWorthHistory();
  return <NetWorthChart data={snapshots} height={300} />;
};
```

---

## 7. Stato Alpha e Debito Tecnico

- [ ] **Limitazioni:**
  - Dati mock/statici usati al posto di calcoli reali
  - Grafici non interattivi (no zoom, no tooltips avanzati)
  - Manca integrazione con libreria charting (Recharts/Chart.js)
- [ ] **TODO v0.3.0:**
  - Implementare calcolo automatico da transazioni
  - Aggiungere filtro per range temporale
  - Localizzazione completa
