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
│  application/         → Servizi calcolo rate                    │
├─────────────────────────────────────────────────────────────────┤
│  DebtCard.tsx         → Visualizzazione singolo debito          │
│  Debt.tsx             → Pagina principale lista debiti          │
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
  frequency: Frequency; // Solitamente MONTHLY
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

### `DebtCard.tsx`

Card che visualizza un singolo debito con progress bar del pagamento.

| Prop     | Tipo         | Descrizione       |
| :------- | :----------- | :---------------- |
| `debt`   | `DebtItem`   | Dati del debito   |
| `onEdit` | `() => void` | Callback modifica |

### `Debt.tsx` (Page)

Pagina principale che elenca tutti i debiti con totali aggregati.

---

## 5. Logica Interna e Hooks

- **State:** Gestione locale per modali.
- **Context:** Lettura/scrittura via `useFinance()` → `configuration.debts[]`.
- **Calcoli:**
  - Progress % = (totalAmount - remainingAmount) / totalAmount × 100
  - Prossima rata = installmentPlan.nextPaymentDate

---

## 6. Esempio d'uso

```tsx
import { DebtCard } from "@/features/debt";

const DebtList = ({ debts }) => (
  <div className="space-y-4">
    {debts.map((debt) => (
      <DebtCard key={debt.id} debt={debt} onEdit={() => openModal(debt)} />
    ))}
  </div>
);
```

---

## 7. Stato Alpha e Debito Tecnico

- [x] **Completato:**
  - Data model completo
  - Tipi debito diversificati (BNPL, Mutuo, ecc.)
  - Piano rateizzazione con tracking rate
- [ ] **Limitazioni:**
  - UI minima (solo visualizzazione base)
  - Manca modale creazione/modifica dedicato
  - Nessun calcolo automatico interessi
- [ ] **TODO v0.3.0:**
  - Implementare DebtModal per CRUD
  - Calcolo interessi composti per MORTGAGE/LOAN
  - Notifiche scadenza rate
  - Integrazione con Strategy (step "Paga Rata")
