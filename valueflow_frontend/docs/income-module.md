# Modulo: Income

> **Stato:** Versione 0.2.0-alpha (Sperimentale)

## 1. Panoramica

Il modulo **Income** gestisce le fonti di reddito ricorrenti (stipendi, affitti, pensioni, ecc.). Costituisce la base per le proiezioni di budget e per l'automazione delle strategie finanziarie attraverso l'integrazione con il modulo Strategy.

---

## 2. Architettura

```
┌─────────────────────────────────────────────────────────────────┐
│                          INCOME MODULE                          │
├─────────────────────────────────────────────────────────────────┤
│  types/index.ts       → Interfaccia IncomeSource                │
│  locales/             → Traduzioni IT/EN                        │
│  FinanceContext       → State management (incomeSources)        │
├─────────────────────────────────────────────────────────────────┤
│  Income.tsx           → Pagina principale + Dashboard Stats     │
│  IncomeList.tsx       → Lista card entrate                      │
│  IncomeCard.tsx       → Widget singola entrata                  │
│  IncomeModal.tsx      → Form CRUD entrata                       │
└─────────────────────────────────────────────────────────────────┘
```

---

## 3. Interfaccia (Types)

### `IncomeSource`

```typescript
interface IncomeSource {
  id: string; // UUID
  label: string; // Nome (es. "Stipendio Azienda X")
  expectedAmount: number; // Importo netto previsto
  frequency: Frequency; // "MONTHLY" | "ANNUAL"
  depositAssetId?: string; // ID Asset di destinazione
  arrivalConfig?: {
    // Configurazione data arrivo
    type: "fixed_date" | "date_range";
    dayStart: number; // Giorno (1-31)
    dayEnd?: number; // Fine range (se date_range)
  };
  isReceived: boolean; // [Futuro] Stato ricezione mese corrente
  isStandard: boolean; // [Futuro] Flag standard
}
```

---

## 4. Componenti

### `IncomeCard.tsx`

Card che visualizza una singola entrata con info su arrivo e destinazione.

| Prop     | Tipo           | Descrizione       |
| :------- | :------------- | :---------------- |
| `income` | `IncomeSource` | Dati entrata      |
| `onEdit` | `() => void`   | Callback modifica |

### `IncomeModal.tsx`

Modale per creazione/modifica/eliminazione entrata.

| Prop            | Tipo           | Descrizione                     |
| :-------------- | :------------- | :------------------------------ |
| `isOpen`        | `boolean`      | Stato apertura                  |
| `onClose`       | `() => void`   | Callback chiusura               |
| `incomeSource?` | `IncomeSource` | Entrata da modificare (se edit) |

### `IncomeList.tsx`

Lista di `IncomeCard` con empty state e pulsante aggiungi.

| Prop      | Tipo               | Descrizione       |
| :-------- | :----------------- | :---------------- |
| `incomes` | `IncomeSource[]`   | Lista entrate     |
| `onEdit`  | `(income) => void` | Callback modifica |
| `onAdd`   | `() => void`       | Callback aggiungi |

---

## 5. Logica Interna e Hooks

- **State:** Form state in `IncomeModal.tsx`.
- **Context:** `useFinance()` → `configuration.incomeSources[]`.
- **Calcoli:**
  - Totale mensile = Σ(entrate MONTHLY) + Σ(entrate ANNUAL / 12)
  - Data arrivo = arrivalConfig.dayStart del mese corrente
- **i18n:** Risorse caricate dinamicamente via `i18n.addResourceBundle()`.

---

## 6. Esempio d'uso

```tsx
import { IncomeCard, IncomeModal } from "@/features/income";

const IncomePage = () => {
  const { configuration } = useFinance();
  const [selected, setSelected] = useState<IncomeSource | null>(null);

  return (
    <>
      {configuration.incomeSources.map((inc) => (
        <IncomeCard key={inc.id} income={inc} onEdit={() => setSelected(inc)} />
      ))}
      <IncomeModal
        isOpen={!!selected}
        onClose={() => setSelected(null)}
        incomeSource={selected}
      />
    </>
  );
};
```

---

## 7. Stato Alpha e Debito Tecnico

- [x] **Completato:**
  - CRUD completo entrate
  - UI Card moderna (stile AssetCard)
  - Configurazione Date (Fixed/Range)
  - Integrazione Strategy Editor
  - Localizzazione IT/EN
- [ ] **Limitazioni:**
  - `isReceived` non implementato nella UI
  - Manca tracking accredito effettivo
- [ ] **TODO v0.3.0:**
  - Checkbox "Ricevuto" per mese corrente
  - Alert se entrata non ricevuta entro data prevista
  - Storico entrate per mese
