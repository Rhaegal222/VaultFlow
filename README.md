# VaultFlow

> I tuoi soldi. I tuoi interessi.

VaultFlow è un progetto modulare, privacy-first e opportunity-first. La direzione di prodotto distingue due offerte commerciali: VaultFlow Consumer, per aiutare le persone a valorizzare il proprio denaro, e una piattaforma B2B di Financial Intelligence (marchio commerciale distinto obbligatorio, nome da definire), pensata per integrare capacità finanziarie verificabili nei servizi di terzi. L'obiettivo è riutilizzare un core comune senza condividere dati o interessi commerciali tra i prodotti.

- [Visione, strategia commerciale e indipendenza](docs/PRODUCT_COMMERCIAL_STRATEGY.md)
- [Cos'è VaultFlow](docs/COS_E_VAULTFLOW.md)
- [Indice canonico](docs/PROJECT_MASTER_INDEX.md) · [Roadmap di prodotto](docs/PROJECT_PRODUCT_ROADMAP.md)

## Modello commerciale — direzione da validare

B2C: gestione finanziaria di base gratuita e ipotesi Premium a 7,99 EUR/mese per monitoraggio, opportunità, automazioni e simulazioni. B2B: licenze, integrazioni, servizi e pilot. Prezzi e packaging non definitivi. Affiliazioni e cashback sono ipotesi condizionate a verifica normativa e contrattuale; nessun acquisto di posizioni, esclusione dei concorrenti, ranking influenzato da commissioni o vendita di dati finanziari personali. Le offerte non affiliate devono essere valutate con criteri equivalenti.

## Stato della documentazione tecnica

Il backend canonico è Laravel 13 / PHP 8.4 / PostgreSQL 17; la roadmap prevede riuso dell'app Next esistente. Consultare Constitution e roadmap per i vincoli attuali. Le sezioni tecniche seguenti sono conservate come riferimento storico del Protocollo V7, non istruzioni di rilascio o prova di disponibilità. Il consolidamento, la qualificazione e le autorizzazioni rimangono separati.

## 🛠️ Stack Tecnologico

### Frontend

| Tecnologia    | Versione | Scopo                          |
| ------------- | -------- | ------------------------------ |
| React         | 19.x     | UI Framework                   |
| TypeScript    | 5.8      | Type Safety                    |
| Vite          | 7.x      | Build Tool & Dev Server        |
| TailwindCSS   | -        | Styling (utility-first)        |
| react-i18next | 14.x     | Internazionalizzazione (IT/EN) |
| react-icons   | 5.x      | Icone (Lucide, FontAwesome)    |
| Recharts      | 3.x      | Grafici e visualizzazioni      |
| Zod           | 4.x      | Validazione schema             |

### Backend (Protocol V7)

| Tecnologia      | Versione | Scopo                             |
| --------------- | -------- | --------------------------------- |
| Laravel         | 11.x     | PHP Framework                     |
| PHP-FPM         | 8.3      | Runtime                           |
| PostgreSQL      | 17       | Database principale               |
| Redis           | Alpine   | Cache & Queue                     |
| Laravel Sanctum | -        | Autenticazione API (Bearer Token) |
| Laravel Reverb  | -        | WebSocket real-time               |

### Infrastruttura

| Componente   | Tecnologia         | Porta |
| ------------ | ------------------ | ----- |
| Frontend Dev | Vite Dev Server    | 5173  |
| Backend API  | PHP Built-in/Nginx | 8000  |
| Database     | PostgreSQL 17      | 5432  |
| Cache        | Redis Alpine       | 6379  |
| Email Dev    | Mailpit            | 8025  |

---

## 🐳 Docker

### Sviluppo (Unified)

```bash
cd VaultFlow
docker compose up -d
```

| Servizio | URL                   |
| -------- | --------------------- |
| Frontend | http://localhost:5173 |
| Backend  | http://localhost:8000 |
| Mailpit  | http://localhost:8025 |

### Produzione (Separate Builds)

```bash
# Frontend
cd vaultflow_frontend
docker build -t vaultflow-frontend .

# Backend
cd vaultflow_backend
docker build -t vaultflow-backend .
```

---

## 📁 Struttura Progetto

```
VaultFlow/
├── docker-compose.yml          # Orchestrazione sviluppo
├── vaultflow_frontend/         # React SPA
│   ├── src/
│   │   ├── components/         # Componenti UI riutilizzabili
│   │   ├── context/            # React Context (Finance, Sync, Theme)
│   │   ├── core/               # UI primitives, i18n, tipi base
│   │   ├── features/           # Moduli feature-based (Protocol V7)
│   │   ├── pages/              # Pagine principali
│   │   └── services/           # API client, crypto, cloud
│   ├── Dockerfile              # Produzione (Nginx)
│   └── Dockerfile.dev          # Sviluppo (Vite)
│
└── vaultflow_backend/          # Laravel API
    ├── app/
    │   ├── Http/Controllers/   # API Controllers
    │   ├── Services/           # Business Logic
    │   ├── Repositories/       # Data Access
    │   └── Data/               # DTOs (spatie/laravel-data)
    ├── routes/api/v1/          # Versioned API routes
    ├── Dockerfile              # Produzione
    └── docker/                 # Config files (php.ini, nginx, supervisor)
```

---

## 🚀 Roadmap v1.0 (storica)

- [x] Cloud Sync (Google Drive) - **Free Enhancement**
- [ ] Backend Sync API & Subscription Engine - **Premium Launch**
- [ ] Portale "Expert View" per consulenti esterni - **Expert Launch**
- [ ] Integrazione Open Banking (PSD2) - **Premium Feature**

---

## 🔐 Protocollo V7

Il progetto segue il **Protocol V7** che definisce:

1. **Feature-Level Decoupling**: Ogni modulo contiene i propri endpoint, tipi e logica
2. **Client-First Architecture**: Il core funziona offline, il backend è un enhancement
3. **Docker-First Development**: Ambiente unificato per tutti gli sviluppatori
4. **Separate Production Builds**: Frontend e backend deployabili indipendentemente

---

## 📄 Licenza

La titolarità e le licenze applicabili devono essere verificate prima di ogni commercializzazione o redistribuzione. La nuova strategia non modifica né revoca eventuali licenze già concesse.
