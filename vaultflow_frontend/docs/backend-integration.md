# Backend Integration - Documentazione

> **Versione:** 1.0 | **Stato:** 🚧 WIP | **Protocollo:** V7

## Indice

1. [Panoramica](#panoramica)
2. [Architettura](#architettura)
3. [Configurazione](#configurazione)
4. [Endpoints API](#endpoints-api)
5. [Autenticazione](#autenticazione)
6. [Feature Modules](#feature-modules)

---

## Panoramica

Il backend VaultFlow è costruito con **Laravel 11** e fornisce API REST per funzionalità premium in abbonamento. L'app frontend rimane **client-first**: tutte le funzionalità core funzionano offline, il backend è opzionale.

### Principi

- **Client-First**: L'app funziona 100% offline
- **Cloud = Enhancement**: Backend solo per sync, backup, premium
- **Protocol V7 Aligned**: Feature-based decoupling

---

## Architettura

### Stack Backend

| Componente  | Tecnologia       |
| :---------- | :--------------- |
| Framework   | Laravel 11       |
| Runtime     | PHP-FPM 8.3+     |
| Database    | PostgreSQL       |
| Cache/Queue | Redis            |
| WebSockets  | Laravel Reverb   |
| Auth        | Laravel Sanctum  |
| Container   | Docker (Sail)    |
| Push        | FCM HTTP Adapter |

### Struttura Backend

```
vaultflow_backend/
├── app/
│   ├── Contracts/           # Interfacce (NotificationProviderInterface)
│   ├── Data/                # DTOs (spatie/laravel-data)
│   ├── Http/
│   │   ├── Controllers/Api/V1/
│   │   └── Requests/
│   ├── Repositories/        # Data access layer
│   ├── Responses/          # ResultResponse, ErrorResponse
│   └── Services/           # Business logic
├── routes/api/v1/
│   ├── web.php             # Endpoints web (SPA)
│   └── mobile.php          # Endpoints mobile (Flutter)
└── protocols/
    └── BACKEND_IMPLEMENTATION_PROTOCOL_V7.json
```

---

## Configurazione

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

### Production (Separate)

```bash
cd vaultflow_backend
docker build -t vaultflow-backend .
docker run -p 80:80 -e DB_HOST=your-db-host vaultflow-backend
```

### Environment Variables

```env
DB_CONNECTION=pgsql
DB_HOST=pgsql
DB_PORT=5432
DB_DATABASE=vaultflow
DB_USERNAME=sail
DB_PASSWORD=password

CACHE_STORE=redis
QUEUE_CONNECTION=redis
BROADCAST_CONNECTION=reverb

FCM_PROJECT_ID=your-firebase-project-id
```

---

## Endpoints API

### Prefisso

```
/api/v1/web/   → Web SPA
/api/v1/mobile/ → Mobile App
```

### Autenticazione

| Endpoint  | Metodo | Descrizione          |
| :-------- | :----- | :------------------- |
| `/login`  | POST   | Login, ritorna token |
| `/logout` | POST   | Revoca token         |
| `/me`     | GET    | Profilo utente       |

### Subscription

| Endpoint                  | Metodo | Descrizione          |
| :------------------------ | :----- | :------------------- |
| `/subscription/status`    | GET    | Stato abbonamento    |
| `/subscription/plans`     | GET    | Piani disponibili    |
| `/subscription/subscribe` | POST   | Attiva abbonamento   |
| `/subscription/cancel`    | POST   | Cancella abbonamento |

### Sync (Premium)

| Endpoint       | Metodo | Descrizione   |
| :------------- | :----- | :------------ |
| `/sync/push`   | POST   | Upload dati   |
| `/sync/pull`   | GET    | Download dati |
| `/sync/status` | GET    | Stato sync    |

---

## Autenticazione

### Sanctum Token Flow

1. **Login**: POST `/api/v1/web/login` con `email`, `password`, `device_name`
2. **Response**: `{ access_token: "...", token_type: "Bearer" }`
3. **Requests**: Header `Authorization: Bearer {token}`
4. **Logout**: POST `/api/v1/web/logout` (revoca token)

### Frontend Integration

```typescript
// src/services/api/apiClient.ts
import { API_BASE_URL } from "./config";

class ApiClient {
  private token: string | null = localStorage.getItem("auth_token");

  setToken(token: string | null): void {
    this.token = token;
    if (token) localStorage.setItem("auth_token", token);
    else localStorage.removeItem("auth_token");
  }

  async post<T>(endpoint: string, data?: unknown): Promise<T> {
    const response = await fetch(`${API_BASE_URL}${endpoint}`, {
      method: "POST",
      headers: {
        "Content-Type": "application/json",
        Authorization: this.token ? `Bearer ${this.token}` : "",
      },
      body: data ? JSON.stringify(data) : undefined,
    });
    return response.json();
  }
}
```

---

## Feature Modules

### Protocol V7 Rule

Ogni feature frontend che comunica con il backend deve avere:

```
src/features/[module]/
├── domain/types.ts           # DTOs (mirror backend)
├── infrastructure/api.ts     # Endpoints
└── application/[service].ts  # Service che usa apiClient
```

### Esempio: Subscription

```
src/features/subscription/
├── domain/types.ts           # SubscriptionInfo, SubscriptionTier
├── infrastructure/api.ts     # SUBSCRIPTION_ENDPOINTS
└── application/subscriptionService.ts
```

---

## Testing

### Backend

```bash
docker compose exec laravel.test php artisan test
```

### Frontend

```bash
npm run build
npx tsc --noEmit
```
