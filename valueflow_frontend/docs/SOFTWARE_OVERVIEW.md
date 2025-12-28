# SOFTWARE OVERVIEW - VaultFlow

> **Versione:** 0.4.0-alpha | **Ultima modifica:** 28 Dicembre 2025

## Indice

1. [Panoramica Progetto](#panoramica-progetto)
2. [Stack Tecnologico](#stack-tecnologico)
3. [Architettura](#architettura)
4. [Moduli](#moduli)
5. [Guida Rapida](#guida-rapida)
6. [Integrazione Cloud & Backend](#integrazione-cloud--backend)
7. [Roadmap](#roadmap)

---

## Panoramica Progetto

**VaultFlow** è un'applicazione di gestione finanziaria personale che implementa il metodo "Bancomat Inverso" per l'allocazione automatica del reddito. L'applicazione è progettata come **client-first** con funzionalità cloud opzionali.

### Principi Chiave

- 💰 **Budget-First**: Allocare prima, spendere poi
- 🎯 **Obiettivi**: Sinking Funds per spese previste
- 📊 **Visibilità**: Dashboard con insight in tempo reale
- 🔄 **Automazione**: Strategy Engine per checklist mensili
- 🔒 **Privacy**: Modalità privacy per nascondere importi
- ☁️ **Cloud-Ready**: Funzionalità premium in abbonamento

---

## Stack Tecnologico

### Frontend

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

### Backend (Cloud Features)

| Categoria       | Tecnologia      | Versione |
| :-------------- | :-------------- | :------- |
| **Framework**   | Laravel         | 11.x     |
| **Runtime**     | PHP-FPM         | 8.3+     |
| **Database**    | PostgreSQL      | 18       |
| **Cache/Queue** | Redis (predis)  | -        |
| **WebSockets**  | Laravel Reverb  | 1.x      |
| **Auth**        | Laravel Sanctum | -        |
| **Container**   | Docker (Sail)   | -        |

---

## Architettura

### Pattern: Feature-Based Clean Architecture (Protocol V7)

Ogni modulo segue una struttura completamente autonoma:

```
src/features/[module]/
├── domain/
│   ├── types.ts          # Interfacce e DTO
│   └── constants.ts      # Costanti del modulo
├── infrastructure/
│   └── api.ts            # Endpoints API (se cloud-enabled)
├── application/
│   ├── use[Module].ts    # Hook principale
│   └── [service].ts      # Servizi business logic
├── locales/
│   ├── it.ts             # Traduzioni italiane
│   └── en.ts             # Traduzioni inglesi
└── presentation/
    ├── components/       # Componenti React
    └── pages/            # Pagine (se dedicate)
```

### Principi Protocol V7

- **Feature Autonomy**: Ogni feature è funzionale a se stessa
- **Decoupling**: Endpoints e tipi vivono nella feature, non in `services/api/`
- **Client-First**: Core business logic SEMPRE client-side
- **Cloud = Enhancement**: Il backend è SOLO per sync, backup e premium

### Flusso Dati

```
┌──────────────┐     ┌──────────────┐     ┌──────────────┐     ┌──────────────┐
│   Storage    │────▶│   Context    │────▶│  Components  │     │   Backend    │
│ (LocalStorage)│◀────│(FinanceCtx)  │◀────│   (React)    │◀───▶│  (Laravel)   │
└──────────────┘     └──────────────┘     └──────────────┘     └──────────────┘
        │                                                              │
        └──────────────────── OFFLINE ─────────────────────────────────┘
                               OK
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
| **sync**         | Sync con Backend          | 🚧 WIP      | -                              |
| **subscription** | Gestione abbonamenti      | 🚧 WIP      | -                              |

### Altre Documentazioni

| Doc                             | Descrizione                  |
| :------------------------------ | :--------------------------- |
| [Core UI](core-ui.md)           | Componenti UI riutilizzabili |
| [Privacy Mode](privacy-mode.md) | Funzionalità privacy         |

---

## Guida Rapida

### Prerequisiti

- Docker Desktop

### Development (Unified)

```bash
cd VaultFlow
docker compose up -d
# Frontend: http://localhost:5173
# Backend:  http://localhost
# Mailpit:  http://localhost:8025
```

### Production (Separate Builds)

```bash
# Frontend
cd valueflow_frontend
docker build -t vaultflow-frontend .

# Backend
cd valueflow_backend
docker build -t vaultflow-backend .
```

### Backend (Docker)

```bash
cd valueflow_backend
docker compose up -d
docker compose exec laravel.test php artisan migrate
# → http://localhost
```

---

## Integrazione Cloud & Backend

### Tier di Abbonamento

| Tier        | Features                                                          |
| :---------- | :---------------------------------------------------------------- |
| **Free**    | Tutte le funzionalità client-side, salvataggio locale             |
| **Premium** | Cloud Sync, Backup automatico, Multi-device, Supporto prioritario |

### Protocollo

- **Frontend**: `FRONTEND_IMPLEMENTATION_PROTOCOL_V7.json`
- **Backend**: `BACKEND_IMPLEMENTATION_PROTOCOL_V7.json`
- **API Prefix**: `/api/v1/web/`
- **Auth**: Laravel Sanctum (Bearer Token)

---

## Roadmap

### v0.4.0 (Attuale) - Cloud Integration

- [x] Cloud Sync (Google Drive)
- [x] Protocol V7 alignment
- [x] Backend scaffolding (Laravel + Docker)
- [ ] Subscription module UI
- [ ] Backend sync API

### v0.5.0 - UX Polish

- [ ] Grafici interattivi drill-down
- [ ] PWA support
- [ ] Onboarding guidato
- [ ] Export PDF report

### v1.0.0 - Production Ready

- [ ] Autenticazione completa
- [ ] Abbonamenti live (Stripe)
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
