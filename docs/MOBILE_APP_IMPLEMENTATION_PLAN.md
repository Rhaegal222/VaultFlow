# Implementation Plan: valueflow_app (Flutter Mobile)

> **Versione:** 1.0.0 | **Basato su:** kms_app protocols | **Target:** iOS + Android

## Panoramica

Creazione di `valueflow_app`, l'applicazione Flutter mobile per VaultFlow, seguendo l'architettura e i protocolli definiti in `kms_app`.

### Principi Architetturali (da kms_app)

| Principio            | Implementazione                  |
| -------------------- | -------------------------------- |
| Clean Architecture   | Domain → Data → Presentation     |
| State Management     | flutter_bloc (Cubit)             |
| Dependency Injection | get_it                           |
| Networking           | dio                              |
| Routing              | go_router + YAML config          |
| Localization         | ARB feature-first + merge script |
| Background Tasks     | workmanager                      |

---

## Proposed Changes

### Phase 0: Project Initialization

#### [NEW] valueflow_app/

```bash
flutter create valueflow_app --org com.vaultflow
cd valueflow_app
```

#### [NEW] pubspec.yaml

Dipendenze core (da kms_app):

- `flutter_bloc`, `equatable`, `dartz`
- `get_it` (DI)
- `dio` (API)
- `go_router` (routing)
- `flutter_secure_storage`, `shared_preferences`
- `drift` + `sqlite3_flutter_libs` (local DB)
- `workmanager` (background sync)
- `firebase_messaging` (FCM push)

---

### Phase 1: Architecture Scaffolding

#### Directory Structure

```
lib/
├── app/
│   ├── router/
│   │   └── app_router.dart
│   ├── theme/
│   │   └── app_theme.dart
│   └── app.dart
├── core/
│   ├── error/
│   │   ├── failures.dart
│   │   └── exceptions.dart
│   ├── network/
│   │   └── api_client.dart
│   ├── usecases/
│   │   └── usecase.dart
│   └── di/
│       └── injection_container.dart
├── features/
│   ├── auth/
│   ├── dashboard/
│   ├── assets/
│   ├── funds/
│   ├── garage/
│   ├── sync/
│   └── subscription/
├── l10n/
│   ├── app_en.arb
│   └── app_it.arb
└── main.dart
```

---

### Phase 2: Core Layer

#### [NEW] core/error/failures.dart

```dart
abstract class Failure extends Equatable {
  final String message;
  const Failure(this.message);
}
class ServerFailure extends Failure { ... }
class CacheFailure extends Failure { ... }
```

#### [NEW] core/network/api_client.dart

```dart
class ApiClient {
  final Dio _dio;
  ApiClient(this._dio);

  Future<Response> get(String endpoint) async { ... }
  Future<Response> post(String endpoint, dynamic data) async { ... }
}
```

#### [NEW] core/usecases/usecase.dart

```dart
abstract class UseCase<Type, Params> {
  Future<Either<Failure, Type>> call(Params params);
}
class NoParams extends Equatable { ... }
```

---

### Phase 3: Feature Modules

Per ogni feature seguire FEATURE_IMPLEMENTATION_PROTOCOL_V3:

#### Template Feature Structure

```
features/{feature}/
├── domain/
│   ├── entities/
│   ├── repositories/
│   └── usecases/
├── data/
│   ├── models/
│   ├── datasources/
│   └── repositories/
├── presentation/
│   ├── cubit/
│   ├── pages/
│   └── widgets/
└── l10n/
    ├── {feature}_en.arb
    └── {feature}_it.arb
```

#### Priority Features

1. **auth** - Login/Logout/Profile (Sanctum integration)
2. **sync** - Pull data from backend, offline queue
3. **dashboard** - Widget patrimonio, quick stats
4. **assets** - CRUD conti e investimenti
5. **subscription** - Tier display, upgrade flow

---

### Phase 4: Backend Integration

#### API Endpoints (da valueflow_backend)

| Feature      | Endpoint                             | Method |
| ------------ | ------------------------------------ | ------ |
| Auth         | `/api/v1/mobile/login`               | POST   |
| Auth         | `/api/v1/mobile/logout`              | POST   |
| Auth         | `/api/v1/mobile/me`                  | GET    |
| Sync         | `/api/v1/mobile/sync/pull`           | GET    |
| Sync         | `/api/v1/mobile/sync/push`           | POST   |
| Subscription | `/api/v1/mobile/subscription/status` | GET    |

#### Token Storage

- `flutter_secure_storage` per Bearer token
- Auto-refresh on 401

---

### Phase 5: Platform Configuration

#### Android

- `android/app/src/main/AndroidManifest.xml`: Internet, foreground service
- Firebase config per FCM

#### iOS

- `ios/Runner/Info.plist`: Background modes, FCM
- `ios/Runner/AppDelegate.swift`: BGTaskScheduler identifiers

---

## Verification Plan

### Automated

```bash
flutter analyze
flutter test
```

### Manual

- [ ] Build iOS
- [ ] Build Android
- [ ] Login flow E2E
- [ ] Sync pull/push
- [ ] Offline mode fallback
- [ ] Push notification test

---

## File di Riferimento

- [META_PROTOCOL_V3.json](file:///c:/Users/Rhaegal222/git/kms_app/protocols/META_PROTOCOL_V3.json)
- [FEATURE_IMPLEMENTATION_PROTOCOL_V3.json](file:///c:/Users/Rhaegal222/git/kms_app/protocols/architecture/FEATURE_IMPLEMENTATION_PROTOCOL_V3.json)
- [WORKER_PROTOCOL_V2.json](file:///c:/Users/Rhaegal222/git/kms_app/protocols/WORKER_PROTOCOL_V2.json)

---

## Timeline Stimata

| Phase            | Durata   | Output                         |
| ---------------- | -------- | ------------------------------ |
| Init + Scaffold  | 1 giorno | Progetto base funzionante      |
| Core Layer       | 2 giorni | API client, DI, error handling |
| Auth Feature     | 2 giorni | Login/logout completo          |
| Sync Feature     | 3 giorni | Push/pull + offline            |
| Dashboard        | 2 giorni | Widget home                    |
| Polish + Testing | 3 giorni | Release candidate              |

**Totale stimato: ~2 settimane**
