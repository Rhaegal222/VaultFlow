# SOFTWARE OVERVIEW - VaultFlow

> **Versione:** 0.3.0-alpha | **Ultima modifica:** 27 Dicembre 2024

## Indice

1. [Panoramica Progetto](#panoramica-progetto)
2. [Stack Tecnologico](#stack-tecnologico)
3. [Architettura](#architettura)
4. [Moduli](#moduli)
5. [Guida Rapida](#guida-rapida)
6. [Roadmap](#roadmap)

---

## Panoramica Progetto

**VaultFlow** è un'applicazione di gestione finanziaria personale che implementa il metodo "Bancomat Inverso" per l'allocazione automatica del reddito. Permette di tracciare patrimonio, entrate, spese e obiettivi di risparmio attraverso un'interfaccia moderna e responsiva.

### Principi Chiave

- 💰 **Budget-First**: Allocare prima, spendere poi
- 🎯 **Obiettivi**: Sinking Funds per spese previste
- 📊 **Visibilità**: Dashboard con insight in tempo reale
- 🔄 **Automazione**: Strategy Engine per checklist mensili
- 🔒 **Privacy**: Modalità privacy per nascondere importi

---

## Stack Tecnologico

| Categoria      | Tecnologia          | Versione |
| :------------- | :------------------ | :------- |
| **Framework**  | React               | 18.x     |
| **Linguaggio** | TypeScript          | 5.x      |
| **Build Tool** | Vite                | 5.x      |
| **Styling**    | TailwindCSS         | 3.x      |
| **Charts**     | Recharts            | 2.x      |
| **State**      | React Context API   | -        |
| **Routing**    | React Router DOM    | 6.x      |
| **i18n**       | react-i18next       | 14.x     |
| **Icons**      | Lucide React        | -        |
| **Storage**    | LocalStorage (JSON) | -        |

---

## Architettura

### Pattern: Feature-Based Architecture

Ogni modulo segue una struttura Clean Architecture:

```
src/features/[module]/
├── domain/
│   └── types.ts          # Interfacce e tipi
├── application/
│   └── services.ts       # Logica business / hooks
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

---

## Moduli

| Modulo           | Descrizione               | Stato       | Doc                            |
| :--------------- | :------------------------ | :---------- | :----------------------------- |
| **assets**       | Gestione patrimonio       | ✅ Completo | [Link](assets-module.md)       |
| **income**       | Entrate ricorrenti        | ✅ Completo | [Link](income-module.md)       |
| **budget**       | Budget operativo          | ✅ Completo | [Link](budget-module.md)       |
| **funds**        | Obiettivi/Sinking Funds   | ✅ Completo | [Link](funds-module.md)        |
| **garage**       | Gestione veicoli          | ✅ Completo | [Link](garage-module.md)       |
| **strategy**     | Strategy Engine           | ✅ Completo | [Link](strategy-module.md)     |
| **debt**         | Gestione debiti           | ✅ Completo | [Link](debt-module.md)         |
| **analytics**    | Reportistica              | ✅ Completo | [Link](analytics-module.md)    |
| **tax**          | Gestione fiscale          | ✅ Completo | [Link](tax-module.md)          |
| **transactions** | Import/gestione movimenti | ✅ Completo | [Link](transactions-module.md) |
| **cloud**        | Sincronizzazione GDrive   | ✅ Completo | [Link](cloud-sync-module.md)   |

### Altre Documentazioni

| Doc                             | Descrizione                  |
| :------------------------------ | :--------------------------- |
| [Core UI](core-ui.md)           | Componenti UI riutilizzabili |
| [Privacy Mode](privacy-mode.md) | Funzionalità privacy         |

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

---

## Roadmap

### v0.3.0 (Attuale) - Data Integration

- [x] Transazioni reali (import + manuali)
- [x] Import CSV da 9 banche italiane
- [x] Analytics con dati transazioni reali
- [x] Proiezioni future con confidenza
- [x] Export CSV/JSON
- [x] Privacy mode
- [x] Dashboard layout persistente
- [x] Light/Dark theme completo
- [x] **Cloud Sync (Google Drive)**
- [x] Multi-device support

### v0.4.0 - UX Polish

- [ ] Grafici interattivi drill-down
- [ ] PWA support
- [ ] Onboarding guidato
- [ ] Export PDF report

### v1.0.0 - Production Ready

- [ ] Autenticazione utente
- [ ] Backend sync (opzionale)
- [ ] Mobile responsive completo
- [ ] Test coverage > 80%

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
- Colori tema: `slate`, `emerald`, `blue`, `purple`, `rose`, `amber`

### i18n

- Namespace per modulo (es. `income.title`)
- Fallback inline per sviluppo rapido
- Bundle caricati dinamicamente via `addResourceBundle`
