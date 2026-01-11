# Protocol V7 - Frontend Implementation Guide

> **Versione:** 7.0.0 | **Data:** 28 Dicembre 2025

## Indice

1. [Panoramica](#panoramica)
2. [Feature Module Structure](#feature-module-structure)
3. [Regole di Decoupling](#regole-di-decoupling)
4. [Cloud Architecture](#cloud-architecture)
5. [Checklist Completezza](#checklist-completezza)

---

## Panoramica

Il **Protocol V7** definisce l'architettura definitiva per lo sviluppo frontend VaultFlow, allineata con il backend Laravel.

### Principi Chiave

- **Feature Autonomy**: Ogni feature è funzionale a se stessa
- **Client-First**: Core business logic sempre client-side
- **Cloud as Enhancement**: Backend solo per premium features
- **Strict Typing**: No `any`, solo DTOs tipizzati

---

## Feature Module Structure

Ogni modulo deve seguire questa struttura:

```
src/features/[module]/
├── domain/
│   ├── types.ts          # Interfacce e DTOs (required)
│   └── constants.ts      # Costanti del modulo (optional)
├── infrastructure/
│   └── api.ts            # Endpoints API (se cloud-enabled)
├── application/
│   ├── use[Module].ts    # Hook principale
│   └── [service].ts      # Servizi business logic
├── locales/
│   ├── it.ts             # Traduzioni IT (required)
│   └── en.ts             # Traduzioni EN (required)
├── presentation/
│   ├── components/       # Componenti UI del modulo
│   ├── pages/            # Pagine dedicate
│   └── routes.tsx        # Rotte del modulo (required)
└── index.ts              # Barrel export (required)
```

---

## Regole di Decoupling

### ✅ Corretto

```typescript
// src/features/subscription/infrastructure/api.ts
export const SUBSCRIPTION_ENDPOINTS = {
  STATUS: "/subscription/status",
  SUBSCRIBE: "/subscription/subscribe",
};

// src/features/subscription/domain/types.ts
export interface SubscriptionInfo {
  tier: "free" | "premium";
  status: "active" | "cancelled";
  status: "active" | "cancelled";
}
// Importa primitivi condivisi da base se necessario
// import { Frequency } from "@core/domain/base";
```

### ❌ Errato

```typescript
// src/services/api/endpoints.ts  <- VIETATO!
// Endpoints devono stare nella feature

// src/services/api/types.ts  <- VIETATO!
// DTOs devono stare nella feature
```

### Unico Elemento Condiviso

Solo `apiClient.ts` è condiviso in `src/services/api/`:

```typescript
// src/services/api/apiClient.ts
export const apiClient = new ApiClient(API_BASE_URL);

// src/services/api/config.ts
export const API_BASE_URL = import.meta.env.VITE_API_URL;
```

---

## Cloud Architecture

### Tier di Abbonamento

| Tier        | Features                                          |
| :---------- | :------------------------------------------------ |
| **Free**    | Tutte le funzionalità client-side, storage locale |
| **Premium** | Cloud Sync, Backup, Multi-device, FCM Push        |

### Offline-First

```
┌─────────────┐    Online     ┌─────────────┐
│  Frontend   │◄────────────►│   Backend   │
│ (LocalStore)│              │  (Laravel)  │
└─────────────┘    Offline    └─────────────┘
       │           OK              │
       └───────────────────────────┘
             Queue Operations
```

---

## Checklist Completezza

Una feature si considera **COMPLETA** quando:

- [ ] Struttura cartelle corretta (domain, application, presentation)
- [ ] Localizzazione IT/EN completa
- [ ] Supporto light/dark theme
- [ ] Privacy mode supportata (se mostra importi)
- [ ] Funziona 100% offline
- [ ] TypeScript senza errori (`npx tsc --noEmit`)
- [ ] Endpoints/DTOs nella feature (non in services/api/)
- [ ] Barrel export in index.ts
- [ ] Rotte definite in routes.tsx
- [ ] Tipi primitivi importati da @core/domain/base

---

## File di Riferimento

- [FRONTEND_IMPLEMENTATION_PROTOCOL_V7.json](../protocols/FRONTEND_IMPLEMENTATION_PROTOCOL_V7.json)
- [BACKEND_IMPLEMENTATION_PROTOCOL_V7.json](../../vaultflow_backend/protocols/BACKEND_IMPLEMENTATION_PROTOCOL_V7.json)
