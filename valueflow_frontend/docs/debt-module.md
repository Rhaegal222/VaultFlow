# Modulo: Debt

> **Stato:** Versione 0.2.0-alpha (Sperimentale)

## 1. Panoramica

Il modulo **Debt** traccia tutti i debiti dell'utente: prestiti, mutui, finanziamenti BNPL (Buy Now Pay Later) e debiti privati. Supporta piani di rateizzazione con calcolo automatico delle scadenze.

---

## 2. Architettura

```
┌─────────────────────────────────────────────────────────────────┐
│                           DEBT MODULE                           │
├─────────────────────────────────────────────────────────────────┤
│  domain/types.ts      → DebtItem, DebtType, InstallmentPlan     │
│  application/useDebt  → Hook gestione debiti e rate             │
├─────────────────────────────────────────────────────────────────┤
│  DebtWidget.tsx       → Widget compatto per dashboard           │
│  DebtPage.tsx         → Pagina principale gestione debiti       │
└─────────────────────────────────────────────────────────────────┘
```

---

## 3. Interfaccia (Types)

### `DebtType` (Enum)

| Valore        | Descrizione                              |
| :------------ | :--------------------------------------- |
| `LOAN`        | Prestito personale/finanziamento         |
| `BNPL`        | Buy Now Pay Later (PayPal, Klarna, ecc.) |
| `MORTGAGE`    | Mutuo immobiliare                        |
| `CREDIT_CARD` | Debito carta di credito                  |
| `PRIVATE`     | Debito privato (prestiti tra privati)    |

### `BnplProvider` (Enum)

| Valore     | Descrizione           |
| :--------- | :-------------------- |
| `PAYPAL`   | PayPal Paga in 3 rate |
| `KLARNA`   | Klarna                |
| `SCALAPAY` | Scalapay              |
| `OTHER`    | Altro provider BNPL   |

### `InstallmentPlan`

```typescript
interface InstallmentPlan {
  totalInstallments: number; // es. 3 per PayPal
  paidInstallments: number; // es. 1
  amountPerInstallment: number;
  frequency: "MONTHLY" | "WEEKLY";
  startDate: string; // ISO Date
  nextPaymentDate: string; // ISO Date
}
```

### `DebtItem`

```typescript
interface DebtItem {
  id: string;
  name: string; // es. "Finanziamento TV"
  type: DebtType;
  provider?: BnplProvider; // Solo per BNPL
  totalAmount: number; // Importo originale
  remainingAmount: number; // Residuo da pagare
  apr?: number; // Tasso interesse (opzionale)
  installmentPlan?: InstallmentPlan;
  notes?: string;
}
```

---

## 4. Componenti

### `DebtPage.tsx`

Pagina principale che elenca tutti i debiti con totali aggregati e permette l'aggiunta di nuovi impegni.

### `DebtWidget.tsx`

Widget riassuntivo che mostra il totale del debito residuo e le prossime rate in scadenza.

---

## 5. Logica Interna e Hooks

- **Hook:** `useDebt()`
- **Context:** Lettura/scrittura via `useFinance()` → `configuration.debts[]`.
- **Calcoli:**
  - Progress % = (totalAmount - remainingAmount) / totalAmount × 100
  - Prossima rata = `installmentPlan.nextPaymentDate`
  - Auto-configurazione BNPL: Calcolo automatico di 3 rate per i provider supportati.

---

## 6. Esempio d'uso

```tsx
import { DebtPage } from "@/features/debt";

const App = () => {
  return <DebtPage />;
};
```

---

## 7. Stato Modulo e TODO

- [x] **Completato:**
  - Data model completo per diversi tipi di debito
  - Supporto nativo BNPL (PayPal, Klarna, Scalapay) con rateizzazione automatica
  - UI completa con Dashboard e Modal di creazione
  - Logic di cancellazione e tracking residuo
- [ ] **Limitazioni:**
  - Manca il calcolo automatico degli interessi composti per Mutui
  - Gestione scadenze rate non integrata con il calendario generale
- [ ] **TODO v0.3.0:**
  - Integrazione con Strategy (step "Paga Rata" automatico)
  - Notifiche push per rate imminenti
  - Grafico evoluzione estinzione debito
