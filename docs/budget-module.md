# Modulo: Budget

> **Stato:** Versione 0.3.0 (Stabile)

## 1. Panoramica

Il modulo **Budget** gestisce la pianificazione e il tracciamento delle spese attraverso:

- **Costi Fissi**: Abbonamenti ricorrenti con icone brand automatiche
- **Costi Variabili**: Spese manuali categorizzate (cibo, trasporti, salute, ecc.)
- **Dashboard 4 metriche**: Budget Target, Accantonato, Speso, Disponibile
- **Collegamento Asset**: Possibilità di collegare un conto "Accantonamento" per il budget

---

## 2. Architettura

```
┌─────────────────────────────────────────────────────────────────┐
│                          BUDGET MODULE                          │
├─────────────────────────────────────────────────────────────────┤
│  domain/types.ts      → BudgetCategory, SubscriptionItem,      │
│                         BudgetExpense, BudgetConfig             │
│  locales/             → Traduzioni IT/EN complete               │
├─────────────────────────────────────────────────────────────────┤
│  BudgetDashboard      → 4 metriche + collegamento asset         │
│  BudgetWidget         → Widget riepilogo rapido                 │
│  FixedCostsCard       → Abbonamenti + Rate BNPL                 │
│  VariableCostsCard    → Spese manuali con categorie             │
│  CategoryModal        → Modale categoria (legacy)               │
│  SubscriptionModal    → Modale abbonamento                      │
│  ExpenseModal         → Modale spesa manuale                    │
└─────────────────────────────────────────────────────────────────┘
```

---

## 3. Interfacce (Types)

### `BudgetExpense` (NUOVO)

```typescript
interface BudgetExpense {
  id: string;
  date: string; // Data spesa (ISO string)
  amount: number; // Importo
  description: string; // Nome/descrizione
  categoryId?: string; // Categoria (food, groceries, transport, ecc.)
}
```

### `BudgetConfig` (NUOVO)

```typescript
interface BudgetConfig {
  budgetAssetId?: string; // ID asset collegato per accantonamento
  monthlyTarget?: number; // Budget mensile target
  monthlyExpenses?: Record<string, BudgetExpense[]>; // Spese per mese (chiave: "YYYY-MM")
}
```

### `BudgetCategory`

```typescript
interface BudgetCategory {
  id: string;
  name: string; // Nome categoria
  amount: number; // Budget allocato
  frequency: Frequency; // WEEKLY | MONTHLY | ANNUAL...
  icon?: string; // Icona (opzionale)
}
```

### `SubscriptionItem`

```typescript
interface SubscriptionItem {
  id: string;
  name: string; // Nome abbonamento (es. "Netflix", "Spotify")
  cost: number; // Costo per periodo
  isShared: boolean; // Condiviso con altri
  renewalDay?: number; // Giorno rinnovo (1-31)
  isPaid?: boolean; // Stato pagamento mese corrente
  frequency: Frequency; // Frequenza rinnovo
}
```

---

## 4. Componenti

### `BudgetDashboard.tsx`

Dashboard principale con 4 metriche e collegamento asset.

| Metrica           | Descrizione                                 |
| ----------------- | ------------------------------------------- |
| **Budget Target** | Somma spese pianificate (fissi + variabili) |
| **Accantonato**   | Saldo dell'asset collegato (ALLOCATION)     |
| **Speso**         | Somma spese manuali del mese corrente       |
| **Disponibile**   | Accantonato - Speso - Rate BNPL             |

**Feature**: Cliccando su "Accantonato" è possibile collegare un asset ALLOCATION esistente.

### `FixedCostsCard.tsx`

Card abbonamenti con icone brand automatiche.

**Icone Brand Supportate** (via `react-icons/si`):

- Spotify, Netflix, Amazon Prime, YouTube
- Apple, Google Drive, Dropbox
- Adobe, Notion, Figma
- PlayStation, Nintendo Switch, Steam, Twitch

**Icone Generiche** (via Lucide):

- Phone: TIM, Vodafone, Iliad, Fastweb Mobile, ecc.
- Wifi: Fibra, Internet, ADSL
- MonitorPlay: Sky, DAZN, HBO, Disney+
- Zap: Luce, Gas, Enel, Eni
- Gamepad2: Xbox, giochi generici

**Sezione Rate BNPL**: Mostra rate mensili da debiti attivi.

### `VariableCostsCard.tsx`

Card spese manuali del mese corrente.

| Elemento      | Descrizione                           |
| ------------- | ------------------------------------- |
| **Subtitle**  | "Spese variabili del mese corrente"   |
| **Top Right** | Totale speso questo mese              |
| **Lista**     | Spese con icona categoria, nome, data |
| **Azione**    | Bottone "Aggiungi Spesa"              |

### `ExpenseModal.tsx`

Modale per aggiungere spese manuali.

| Campo         | Descrizione                                  |
| ------------- | -------------------------------------------- |
| **Nome**      | Descrizione spesa (es. "Cena al ristorante") |
| **Categoria** | Griglia 9 categorie con icone Lucide         |
| **Importo**   | Valore in EUR                                |
| **Data**      | Data della spesa                             |

**Categorie Disponibili**:

- 🍽️ Cibo (`Utensils`)
- 🛒 Spesa (`ShoppingCart`)
- 🚗 Trasporti (`Car`)
- ⛽ Carburante (`Fuel`)
- ❤️ Salute (`Heart`)
- 🎬 Svago (`Film`)
- 🛍️ Shopping (`ShoppingBag`)
- 💡 Utenze (`Lightbulb`)
- 📦 Altro (`Package`)

---

## 5. Hook: `useBudget`

```typescript
const {
  // Categorie e abbonamenti
  categories,
  subscriptions,
  saveCategory,
  deleteCategory,
  saveSubscription,
  deleteSubscription,

  // Totali
  totalVariableMonthly,
  totalSubsMonthly,
  totalDebtMonthly,

  // Budget tracking
  getBudgetConfig,
  updateBudgetConfig,
  getAllocatedBalance,
  getCurrentMonthExpenses,
  getSpentThisMonth,
  getAvailableBudget,
  addExpense,
  deleteExpense,
} = useBudget();
```

---

## 6. Localizzazione

Chiavi principali in `locales/it.ts`:

```typescript
{
  // Dashboard
  target_label: "Budget Target",
  allocated_label: "Accantonato",
  spent_label: "Speso",
  available_label: "Disponibile",

  // Spese
  add_expense: "Aggiungi Spesa",
  expense_subtitle: "Registra una spesa dal budget mensile",
  expenses_this_month: "Spese del mese",

  // Categorie spese
  cat_food: "Cibo",
  cat_groceries: "Spesa",
  cat_transport: "Trasporti",
  cat_fuel: "Carburante",
  cat_health: "Salute",
  cat_entertainment: "Svago",
  cat_shopping: "Shopping",
  cat_utilities: "Utenze",
  cat_other: "Altro",
}
```

---

## 7. Dipendenze

- **react-icons**: `react-icons/si` per icone brand (Spotify, Netflix, ecc.)
- **lucide-react**: Icone per categorie e UI generale

---

## 8. Changelog

### v0.3.0 (Dicembre 2024)

- ✅ Dashboard 4 metriche (Target, Accantonato, Speso, Disponibile)
- ✅ Collegamento asset ALLOCATION per accantonamento
- ✅ ExpenseModal per spese manuali
- ✅ 9 categorie spese predefinite con icone Lucide
- ✅ Icone brand automatiche per abbonamenti (react-icons/si)
- ✅ Sezione Rate BNPL in FixedCostsCard
- ✅ Rollover implicito (budget rimane su asset collegato)
- ✅ Localizzazione IT completa

### v0.2.0

- CRUD abbonamenti e categorie
- Supporto frequenze multiple (Weekly → Biennial)
- Normalizzazione a mensile
