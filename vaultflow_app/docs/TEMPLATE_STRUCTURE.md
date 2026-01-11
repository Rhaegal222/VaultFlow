# Template Structure

Architettura e convenzioni del template Flutter.

---

## Struttura Cartelle

```
lib/
├── app/                    # Layer Applicazione
│   ├── bootstrap/          # Inizializzazione app
│   ├── config/             # Configurazione runtime
│   ├── constants/          # Costanti globali
│   ├── data/               # Database locale (Drift)
│   ├── di/                 # Dependency Injection (GetIt)
│   └── presentation/       # Widget root, router, theme
│
├── common/                 # Componenti Condivisi
│   ├── widgets/            # Widget riutilizzabili
│   ├── models/             # Modelli condivisi
│   └── utils/              # Utility functions
│
├── core/                   # Infrastruttura Core
│   ├── config/             # Config loader
│   ├── db/                 # Database utilities
│   ├── error/              # Gestione errori
│   ├── extensions/         # Extension methods
│   ├── infrastructure/     # Adapters, bridges
│   ├── localization/       # L10n utilities
│   ├── logging/            # Sistema logging
│   ├── network/            # HTTP client, connectivity
│   ├── notifications/      # Sistema notifiche
│   ├── routing/            # Router configuration
│   ├── tasks/              # Background workers
│   ├── theme/              # Theme tokens
│   └── utils/              # Core utilities
│
├── features/               # Feature Modules
│   ├── auth/               # Autenticazione
│   ├── dashboard/          # Dashboard principale
│   ├── profile/            # Profilo utente
│   ├── error/              # Pagine errore
│   ├── debug/              # Debug tools (dev only)
│   └── [feature]/          # Altre features
│
├── l10n/                   # Localizzazione
│   ├── app_en.arb          # Stringhe inglese
│   └── app_it.arb          # Stringhe italiano
│
└── tools/                  # Script Dart
    └── build_*.dart        # Code generators
```

---

## Clean Architecture

Ogni feature segue la Clean Architecture:

```
features/[feature]/
├── data/
│   ├── constants/          # Endpoint, costanti
│   ├── datasources/        # Remote/Local datasource
│   ├── models/             # DTO, serialization
│   └── repositories/       # Repository implementation
│
├── domain/
│   ├── entities/           # Business entities
│   ├── repositories/       # Repository interface
│   ├── usecases/           # Business logic
│   └── enums/              # Domain enums
│
├── presentation/
│   ├── cubit/              # State management (Bloc)
│   ├── pages/              # Screen widgets
│   └── widgets/            # Feature-specific widgets
│
└── di/
    └── [feature]_module.dart   # DI registration
```

---

## Convenzioni Naming

| Tipo | Convenzione | Esempio |
|------|-------------|---------|
| File | snake_case | `auth_repository.dart` |
| Classe | PascalCase | `AuthRepository` |
| Variabile | camelCase | `authToken` |
| Costante | SCREAMING_SNAKE | `API_TIMEOUT` |
| Widget | PascalCase | `LoginButton` |
| Cubit State | Suffisso State | `AuthState` |
| UseCase | Suffisso UseCase | `LoginUseCase` |

---

## Features Incluse

### Core (Non Rimuovere)

| Feature | Descrizione |
|---------|-------------|
| `auth` | Autenticazione e sessione |
| `dashboard` | Schermata principale |
| `profile` | Gestione profilo utente |
| `error` | Pagine errore (404, 500, etc.) |

### Utili (Consigliato Mantenere)

| Feature | Descrizione |
|---------|-------------|
| `version_control` | Controllo versione app / force update |
| `system_health` | Health check API e connettività |

### Opzionali (Removibili)

| Feature | Descrizione |
|---------|-------------|
| `debug` | Debug panel (solo dev) |
| `support` | Pagine supporto/FAQ |

---

## Background Tasks

Il template include un sistema di background worker basato su WorkManager (Android) e BGTaskScheduler (iOS).

Configurazione in `core/tasks/`:
- `task_config.dart` - Configurazione worker
- `task_registry.dart` - Registro task disponibili
- `task_handler.dart` - Handler esecuzione

Vedi `docs/BACKGROUND_WORKER.md` per dettagli.

---

## Protocolli

La cartella `protocols/` contiene le specifiche architetturali:

- `architecture/` - Protocolli Clean Architecture
- `core/` - Protocolli infrastruttura
- `features/` - Protocolli per feature specifiche
- `ui/` - Protocolli componenti UI

Seguire questi protocolli garantisce consistenza nel codebase.
