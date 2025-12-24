# Modulo: Budget

> **Stato:** Versione 0.2.0-alpha (Sperimentale)

## 1. Panoramica

Il modulo **Budget** gestisce la pianificazione delle spese attraverso due macro-categorie: **Costi Fissi** (abbonamenti ricorrenti) e **Costi Variabili** (budget per categorie di spesa). Supporta frequenze multiple e rollover del budget inutilizzato.

---

## 2. Architettura

```
┌─────────────────────────────────────────────────────────────────┐
│                          BUDGET MODULE                          │
├─────────────────────────────────────────────────────────────────┤
│  domain/types.ts      → BudgetCategory, SubscriptionItem        │
│  locales/             → Traduzioni IT/EN                        │
├─────────────────────────────────────────────────────────────────┤
│  BudgetDashboard      → Vista compatta per Dashboard            │
│  BudgetWidget         → Widget riepilogo rapido                 │
│  FixedCostsCard       → Card abbonamenti                        │
│  VariableCostsCard    → Card categorie budget                   │
│  CategoryModal        → Modale CRUD categoria                   │
│  SubscriptionModal    → Modale CRUD abbonamento                 │
└─────────────────────────────────────────────────────────────────┘
```

---

## 3. Interfaccia (Types)

### `BudgetCategory`

```typescript
interface BudgetCategory {
  id: string;
  name: string; // Nome categoria (es. "Spesa Alimentare")
  amount: number; // Budget allocato
  frequency: Frequency; // WEEKLY | MONTHLY | ANNUAL...
  icon: string; // Emoji o nome icona
  rolloverEnabled?: boolean; // Budget non usato passa al mese dopo
  rolloverBalance?: number; // Saldo rollover accumulato
}
```

### `SubscriptionItem`

```typescript
interface SubscriptionItem {
  id: string;
  name: string; // Nome abbonamento (es. "Netflix")
  cost: number; // Costo per periodo
  isShared: boolean; // Condiviso con altri
  renewalDay?: number; // Giorno rinnovo (1-31)
  isPaid?: boolean; // Stato pagamento mese corrente
  frequency: Frequency; // Frequenza rinnovo
}
```

### `LifestyleConfig`

```typescript
interface LifestyleConfig {
  subscriptions: SubscriptionItem[];
  budgetCategories: BudgetCategory[];
}
```

---

## 4. Componenti

### `FixedCostsCard.tsx`

Card che elenca tutti gli abbonamenti con costo mensile normalizzato.

| Prop            | Tipo                 | Descrizione                |
| :-------------- | :------------------- | :------------------------- |
| `subscriptions` | `SubscriptionItem[]` | Lista abbonamenti          |
| `onEdit`        | `(item) => void`     | Callback modifica          |
| `onAdd`         | `() => void`         | Callback nuovo abbonamento |

### `VariableCostsCard.tsx`

Card che elenca le categorie di budget variabile.

| Prop         | Tipo               | Descrizione              |
| :----------- | :----------------- | :----------------------- |
| `categories` | `BudgetCategory[]` | Lista categorie          |
| `onEdit`     | `(item) => void`   | Callback modifica        |
| `onAdd`      | `() => void`       | Callback nuova categoria |

### `CategoryModal.tsx` / `SubscriptionModal.tsx`

Modali per creazione/modifica/eliminazione di voci.

| Prop      | Tipo            | Descrizione           |
| :-------- | :-------------- | :-------------------- | ---------------------------- |
| `isOpen`  | `boolean`       | Stato apertura modale |
| `onClose` | `() => void`    | Callback chiusura     |
| `item?`   | `BudgetCategory | SubscriptionItem`     | Voce da modificare (se edit) |

---

## 5. Logica Interna e Hooks

- **State:** `useState` per gestione form nei modali.
- **Context:** Lettura/scrittura via `useFinance()` → `configuration.profile.lifestyle`.
- **Calcoli:**
  - Totale mensile = Σ(normalizeToMonthly(amount, frequency))
  - Impatto annuale = Totale mensile × 12

---

## 6. Esempio d'uso

```tsx
import { FixedCostsCard } from "@/features/budget";

const BudgetPage = () => {
  const { configuration } = useFinance();
  const subs = configuration.profile.lifestyle.subscriptions;

  return (
    <FixedCostsCard
      subscriptions={subs}
      onEdit={handleEdit}
      onAdd={handleAdd}
    />
  );
};
```

---

## 7. Stato Alpha e Debito Tecnico

- [x] **Completato:**
  - CRUD abbonamenti e categorie
  - Supporto frequenze multiple (Weekly → Biennial)
  - Normalizzazione a mensile
- [ ] **Limitazioni:**
  - Rollover non ancora implementato nella UI
  - Manca tracking spese effettive vs budget
- [ ] **TODO v0.3.0:**
  - Dashboard comparativa (Budget vs Actual)
  - Alert superamento budget
  - Grafici andamento mensile
