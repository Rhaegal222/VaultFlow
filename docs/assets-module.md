# Modulo: Assets

> **Stato:** Versione 0.2.0-alpha (Sperimentale)

## 1. Panoramica

Il modulo **Assets** gestisce il patrimonio dell'utente, tracciando diversi tipi di conti e posizioni finanziarie. È il cuore della contabilità, servendo come origine e destinazione per i movimenti finanziari nelle strategie.

---

## 2. Architettura

```
┌─────────────────────────────────────────────────────────────────┐
│                          ASSETS MODULE                          │
├─────────────────────────────────────────────────────────────────┤
│  domain/types.ts      → AssetAccount, AssetType                 │
│  locales/             → Traduzioni IT/EN                        │
│  FinanceContext       → State management (assets)               │
├─────────────────────────────────────────────────────────────────┤
│  Assets.tsx           → Pagina principale grid                  │
│  AssetCard.tsx        → Widget singolo asset                    │
│  AssetCreateModal     → Form creazione                          │
│  AssetEditModal       → Form modifica                           │
└─────────────────────────────────────────────────────────────────┘
```

---

## 3. Interfaccia (Types)

### `AssetType` (Enum)

| Valore       | Descrizione                               |
| :----------- | :---------------------------------------- |
| `LIQUIDITY`  | Conti correnti, carte prepagate, contanti |
| `INVESTMENT` | Conti titoli, fondi, azioni               |
| `CRYPTO`     | Wallet criptovalute, Exchange             |
| `PHYSICAL`   | Beni fisici (Oro, Orologi)                |
| `PIGGY_BANK` | Salvadanai fisici/virtuali (link a Funds) |
| `ALLOCATION` | Fondi di allocazione temporanea           |

### `AssetAccount`

```typescript
interface AssetAccount {
  id: string; // UUID
  name: string; // Nome (es. "Fineco Main")
  type: AssetType; // Tipo asset
  balance: number; // Saldo corrente
  currency?: string; // Valuta (default: EUR)
  trackingEnabled: boolean; // Incluso nel Net Worth
  interestConfig: {
    enabled: boolean;
    annualRate: number; // Tasso netto (es. 3.5 = 3.5%)
    isCompound: boolean; // Capitalizzazione composta
  };
}
```

---

## 4. Componenti

### `AssetCard.tsx`

Card che visualizza un singolo asset con saldo e tipo.

| Prop     | Tipo           | Descrizione       |
| :------- | :------------- | :---------------- |
| `asset`  | `AssetAccount` | Dati asset        |
| `onEdit` | `() => void`   | Callback modifica |

### `AssetCreateModal.tsx` / `AssetEditModal.tsx`

Modali per creazione e modifica asset.

| Prop      | Tipo           | Descrizione                     |
| :-------- | :------------- | :------------------------------ |
| `isOpen`  | `boolean`      | Stato apertura                  |
| `onClose` | `() => void`   | Callback chiusura               |
| `asset?`  | `AssetAccount` | Asset da modificare (solo Edit) |

---

## 5. Logica Interna e Hooks

- **State:** Form state nei modali.
- **Context:** `useFinance()` → `configuration.assets[]`.
- **Calcoli:**
  - Net Worth = Σ(asset.balance) dove trackingEnabled = true
  - Interessi stimati = balance × annualRate / 100 / 12 (mensile)

---

## 6. Esempio d'uso

```tsx
import { AssetCard, AssetEditModal } from "@/features/assets";

const AssetsPage = () => {
  const { configuration } = useFinance();
  const [editing, setEditing] = useState<AssetAccount | null>(null);

  return (
    <div className="grid grid-cols-3 gap-4">
      {configuration.assets.map((a) => (
        <AssetCard key={a.id} asset={a} onEdit={() => setEditing(a)} />
      ))}
      <AssetEditModal
        isOpen={!!editing}
        onClose={() => setEditing(null)}
        asset={editing}
      />
    </div>
  );
};
```

---

## 7. Stato Alpha e Debito Tecnico

- [x] **Completato:**
  - CRUD Asset completo
  - Supporto 6 tipi diversi
  - Configurazione Interessi
  - UI Card responsive con tema
  - Localizzazione IT/EN
- [ ] **Limitazioni:**
  - Manca storico saldi (solo snapshot attuale)
  - Nessun grafico evoluzione
- [ ] **TODO v0.3.0:**
  - Visualizzazione grafico storico saldo
  - Riconciliazione automatica da transazioni
  - Supporto multi-valuta reale (conversione)
