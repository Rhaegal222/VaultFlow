# SOFTWARE OVERVIEW - VaultFlow

> **Versione:** 0.2.0-alpha | **Ultima modifica:** 24 Dicembre 2024

## Indice

1. [Panoramica Progetto](#panoramica-progetto)
2. [Stack Tecnologico](#stack-tecnologico)
3. [Architettura](#architettura)
4. [Moduli](#moduli)
5. [Guida Rapida](#guida-rapida)
6. [Roadmap Alpha](#roadmap-alpha)

---

## Panoramica Progetto

**VaultFlow** è un'applicazione di gestione finanziaria personale che implementa il metodo "Bancomat Inverso" per l'allocazione automatica del reddito. Permette di tracciare patrimonio, entrate, spese e obiettivi di risparmio attraverso un'interfaccia moderna e responsiva.

### Principi Chiave

- 💰 **Budget-First**: Allocare prima, spendere poi
- 🎯 **Obiettivi**: Sinking Funds per spese previste
- 📊 **Visibilità**: Dashboard con insight in tempo reale
- 🔄 **Automazione**: Strategy Engine per checklist mensili

---

## Stack Tecnologico

| Categoria      | Tecnologia          | Versione |
| :------------- | :------------------ | :------- |
| **Framework**  | React               | 18.x     |
| **Linguaggio** | TypeScript          | 5.x      |
| **Build Tool** | Vite                | 5.x      |
| **Styling**    | TailwindCSS         | 3.x      |
| **State**      | React Context API   | -        |
| **Routing**    | React Router DOM    | 6.x      |
| **i18n**       | react-i18next       | 14.x     |
| **Icons**      | Lucide React        | -        |
| **Storage**    | LocalStorage (JSON) | -        |

### Dipendenze Principali

```json
{
  "react": "^18.2.0",
  "react-router-dom": "^6.x",
  "react-i18next": "^14.x",
  "tailwindcss": "^3.4.x",
  "lucide-react": "^0.x"
}
```

---

## Architettura

### Pattern: Feature-Based Architecture

Ogni modulo segue una struttura Clean Architecture:

```
src/features/[module]/
├── domain/
│   └── types.ts          # Interfacce e tipi
├── application/
│   └── services.ts       # Logica business (se presente)
├── locales/
│   ├── it.ts             # Traduzioni italiane
│   └── en.ts             # Traduzioni inglesi
└── presentation/
    ├── components/       # Componenti React
    └── pages/            # Pagine (se dedicate)
```

### Flusso Dati

```
┌──────────────┐     ┌──────────────┐     ┌──────────────┐
│   Storage    │────▶│   Context    │────▶│  Components  │
│ (LocalStorage)│◀────│(FinanceCtx)  │◀────│   (React)    │
└──────────────┘     └──────────────┘     └──────────────┘
```

### Context Principale: `FinanceContext`

Gestisce lo stato globale dell'applicazione:

- `configuration`: Asset, Income, Funds, Debts, Strategies, Profile
- `yearlyData`: Dati mensili per anno (saldi, transazioni, progresso)
- `viewMonth`: Mese correntemente visualizzato

---

## Moduli

| Modulo        | Descrizione             | Stato       | Doc                         |
| :------------ | :---------------------- | :---------- | :-------------------------- |
| **assets**    | Gestione patrimonio     | ✅ Completo | [Link](assets-module.md)    |
| **income**    | Entrate ricorrenti      | ✅ Completo | [Link](income-module.md)    |
| **budget**    | Budget operativo        | ✅ Completo | [Link](budget-module.md)    |
| **funds**     | Obiettivi/Sinking Funds | ✅ Completo | [Link](funds-module.md)     |
| **garage**    | Gestione veicoli        | ✅ Completo | [Link](garage-module.md)    |
| **strategy**  | Strategy Engine         | ✅ Completo | [Link](strategy-module.md)  |
| **debt**      | Gestione debiti         | 🔶 Base     | [Link](debt-module.md)      |
| **analytics** | Reportistica            | 🔶 Base     | [Link](analytics-module.md) |
| **tax**       | Gestione fiscale        | 🔶 Base     | [Link](tax-module.md)       |

### Legenda Stato

- ✅ **Completo**: CRUD funzionante, UI completa, localizzato
- 🔶 **Base**: Data model definito, UI minima/placeholder
- ⚠️ **WIP**: In sviluppo attivo
- ❌ **Planned**: Solo design, non implementato

---

## Guida Rapida

### Prerequisiti

- Node.js 18+
- npm 9+

### Installazione

```bash
git clone https://github.com/[user]/VaultFlow.git
cd VaultFlow
npm install
```

### Avvio Development

```bash
npm run dev
# → http://localhost:5173
```

### Build Produzione

```bash
npm run build
npm run preview
```

### Type Check

```bash
npx tsc --noEmit
```

---

## Roadmap Alpha

### v0.2.0 (Attuale) - Foundation

- [x] Feature modules struttura base
- [x] CRUD per tutti i moduli core
- [x] Strategy Engine con checklist
- [x] Localizzazione IT/EN
- [x] Sistema configurazione wizard
- [x] Tema chiaro/scuro

### v0.3.0 - Data Integration

- [ ] Transazioni reali (non solo manuali)
- [ ] Import CSV/OFX da banca
- [ ] Analytics con dati reali
- [ ] Debt tracking avanzato
- [ ] Tax calendar con notifiche

### v0.4.0 - UX Polish

- [ ] Grafici interattivi (Recharts)
- [ ] PWA support
- [ ] Onboarding guidato
- [ ] Export PDF report

### v1.0.0 - Production Ready

- [ ] Autenticazione utente
- [ ] Backend sync (opzionale)
- [ ] Mobile responsive completo
- [ ] Test coverage > 80%

---

## Debito Tecnico Noto

| Area      | Issue                                                                | Priorità |
| :-------- | :------------------------------------------------------------------- | :------- |
| Types     | Duplicazione tipi in `types/`, `shared/types/`, `features/*/domain/` | 🔴 Alta  |
| Storage   | Solo LocalStorage, nessun backup cloud                               | 🟡 Media |
| Analytics | Dati mock, nessun calcolo reale                                      | 🟡 Media |
| Tax       | UI placeholder, logica incompleta                                    | 🟢 Bassa |
| Debt      | Manca modale CRUD                                                    | 🟡 Media |

---

## Convenzioni Codice

### Naming

- **Componenti**: PascalCase (es. `AssetCard.tsx`)
- **Hooks**: camelCase con prefisso `use` (es. `useFinance`)
- **File docs**: kebab-case (es. `income-module.md`)
- **Tipi**: PascalCase (es. `IncomeSource`)

### Styling

- Tailwind utility classes
- Dark mode via `.dark:` prefix
- Colori tema: `slate`, `emerald`, `indigo`, `rose`

### i18n

- Namespace per modulo (es. `income.title`)
- Fallback inline per sviluppo rapido
- Bundle caricati dinamicamente via `addResourceBundle`
