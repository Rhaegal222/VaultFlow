# VaultFlow

> La cassaforte digitale che progetta il tuo futuro.

VaultFlow è una piattaforma di gestione finanziaria personale progettata con un'architettura **stateless** e **privacy-first**. Il core dell'applicazione è e rimarrà sempre gratuito per garantire il controllo totale dei dati all'utente.

---

## 🎯 Cosa Fa

### Gestione Patrimoniale & Garage

- **Asset & Garage**: Tracciamento totale, inclusa la gestione meticolosa dei costi veicoli (es. fondi per manutenzione W168, scadenze bollo/assicurazione).
- **Fondi & Obiettivi**: Sinking funds con allocazione automatica per gestire spese impreviste e ricorrenti.

### Strategia & Fisco

- **Expert Link**: Esportazione dati certificata per commercialisti e consulenti fiscali.
- **Protocollo Mensile**: Automazione dell'allocazione del surplus verso investimenti o riserve.

---

## 💎 Modello di Monetizzazione

Crediamo nella sovranità dei dati. **Tutto ciò che non ha costi esterni per noi è gratuito.**

### Filosofia

- **Gratuito**: Ogni feature che non richiede risorse server o API esterne
- **A pagamento**: Solo ciò che ha un costo reale (sync cloud, API real-time, elaborazione server)
- **Ads selezionate**: Pubblicità curate e non invasive, relative a finanza e investimenti (no spam)

| Piano       | Costo    | Cosa Paga            | Key Features                                         |
| :---------- | :------- | :------------------- | :--------------------------------------------------- | --- |
| **Free**    | €0 + Ads | Nulla                | Core completo, GDrive sync, Garage, Budget, Strategy |
| **Premium** | €4.99/m  | Server sync, API     | Multi-device, Analytics, Push notifications, No Ads  |
| **Expert**  | €12.99/m | Elaborazione fiscale | Collaborazione commercialista, Export F24, Tax AI    |     |

---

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
cd valueflow_frontend
docker build -t vaultflow-frontend .

# Backend
cd valueflow_backend
docker build -t vaultflow-backend .
```

---

## 📁 Struttura Progetto

```
VaultFlow/
├── docker-compose.yml          # Orchestrazione sviluppo
├── valueflow_frontend/         # React SPA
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
└── valueflow_backend/          # Laravel API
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

## 🚀 Roadmap v1.0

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

Progetto privato. Tutti i diritti riservati.
