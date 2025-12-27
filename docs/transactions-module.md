# Modulo: Transactions

> **Stato:** Versione 0.3.0-alpha

## 1. Panoramica

Il modulo **Transactions** gestisce le transazioni finanziarie, sia manuali che importate da estratti conto bancari. Supporta l'import CSV da diverse banche italiane con auto-categorizzazione basata su keyword.

---

## 2. Architettura

```
┌─────────────────────────────────────────────────────────────────┐
│                      TRANSACTIONS MODULE                        │
├─────────────────────────────────────────────────────────────────┤
│  domain/types.ts     → Transaction, TransactionCategory, etc.  │
│  application/        → importService.ts, bankProfiles.ts       │
│  locales/            → Traduzioni IT/EN                        │
├─────────────────────────────────────────────────────────────────┤
│  Transactions.tsx    → Pagina principale con lista             │
│  TransactionList     → Lista transazioni con filtri            │
│  ImportWizard        → Wizard import CSV multi-step            │
└─────────────────────────────────────────────────────────────────┘
```

---

## 3. Interfacce (Types)

### `TransactionType`

| Valore     | Descrizione                     |
| :--------- | :------------------------------ |
| `INCOME`   | Entrata (accredito)             |
| `EXPENSE`  | Uscita (addebito)               |
| `TRANSFER` | Giroconto tra asset             |
| `SET`      | Impostazione saldo (correzione) |

### `Transaction`

```typescript
interface Transaction {
  id: string;
  date: string; // Data contabile (YYYY-MM-DD)
  valueDate?: string; // Data valuta
  amount: number; // Sempre positivo
  type: TransactionType;
  description: string;
  categoryId?: string;
  fromAssetId?: string; // Origine (EXPENSE/TRANSFER)
  toAssetId?: string; // Destinazione (INCOME/TRANSFER)
  isReconciled: boolean;
  importSource: "MANUAL" | "CSV" | "OFX";
  importRef?: string; // Riferimento bancario
  notes?: string;
}
```

### `TransactionCategory`

```typescript
interface TransactionCategory {
  id: string;
  name: string;
  icon: string; // Emoji
  color: string; // Hex color
  type: TransactionType | "ANY";
  keywords?: string[]; // Pattern auto-categorizzazione
}
```

### `BankProfile`

```typescript
interface BankProfile {
  id: string;
  name: string;
  country: string;
  csvConfig: CsvParserConfig;
}
```

---

## 4. Import CSV

### Banche Supportate

| Banca           | ID          | Formato Data | Separatore |
| :-------------- | :---------- | :----------- | :--------- |
| Fineco          | `fineco`    | DD/MM/YYYY   | `;`        |
| Intesa Sanpaolo | `intesa`    | DD/MM/YYYY   | `;`        |
| UniCredit       | `unicredit` | DD/MM/YYYY   | `;`        |
| N26             | `n26`       | YYYY-MM-DD   | `,`        |
| Revolut         | `revolut`   | DD MMM YYYY  | `,`        |
| ING             | `ing`       | DD/MM/YYYY   | `;`        |
| Poste Italiane  | `poste`     | DD/MM/YYYY   | `;`        |
| BPER            | `bper`      | DD/MM/YYYY   | `;`        |
| Banco BPM       | `bancobpm`  | DD/MM/YYYY   | `;`        |

### Funzionalità Import

- **Auto-detection** del formato bancario
- **Deduplica** basata su data + importo + descrizione
- **Auto-categorizzazione** con keyword matching
- **Preview** transazioni prima dell'import

---

## 5. Categorie Predefinite

**Spese:** Alimentari, Ristoranti, Trasporti, Utenze, Salute, Shopping, Abbonamenti, Assicurazione

**Entrate:** Stipendio, Bonus, Rimborso

**Altro:** Giroconto, Altro

---

## 6. Componenti

### `Transactions.tsx`

Pagina principale con header, filtri e lista transazioni.

### `TransactionList.tsx`

Lista transazioni con supporto per click ed eliminazione (solo manuali).

### `ImportWizard.tsx`

Wizard multi-step per import CSV:

1. Selezione file
2. Selezione banca
3. Preview e conferma

---

## 7. Stato e TODO

- [x] **Completato:**
  - Domain types completi
  - Import CSV con parser generico
  - 9 profili banche italiane
  - Auto-categorizzazione keyword
  - UI TransactionList
  - Integrazione FinanceContext
- [ ] **TODO:**
  - OFX import support
  - Regole categorizzazione custom
  - Modifica transazione importata
  - Export transazioni
  - Grafici spese per categoria
