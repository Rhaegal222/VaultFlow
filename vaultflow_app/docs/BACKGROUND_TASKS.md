# Background Tasks System

Sistema di task in background per l'esecuzione di operazioni periodiche.

---

## Architettura

```
┌─────────────────────────────────────────────────────────────────┐
│                    FOREGROUND SERVICE                           │
│                    (Single Android Service)                     │
├─────────────────────────────────────────────────────────────────┤
│  ┌───────────┐  ┌───────────┐  ┌───────────┐  ┌───────────┐    │
│  │ Location  │  │   Data    │  │  Health   │  │   Cache   │    │
│  │ Tracking  │  │   Sync    │  │   Check   │  │  Cleanup  │    │
│  └───────────┘  └───────────┘  └───────────┘  └───────────┘    │
│                                                                 │
│  ┌───────────┐  ┌───────────┐                                  │
│  │  Upload   │  │Notification│                                  │
│  │   Queue   │  │  Polling  │                                  │
│  └───────────┘  └───────────┘                                  │
└─────────────────────────────────────────────────────────────────┘
```

### Best Practices Android 14+ (API 34)
- **Single Foreground Service**: Tutti i task condividono un unico servizio
- **Single Notification**: Una sola notifica persistente per tutti i task
- **Memory Efficient**: Tutti i task nello stesso Isolate (~30-50MB risparmiati)
- **Battery Efficient**: Intervalli configurabili per ottimizzare il consumo

---

## Task Disponibili

| Task | File Config | Intervallo Default | Uso |
|------|-------------|-------------------|-----|
| 📍 Location Tracking | `locationTrackingEnabled` | 2min debug / 15min release | Tracciamento GPS |
| 🔄 Data Sync | `dataSyncEnabled` | 5min debug / 30min release | Sincronizzazione offline-first |
| 🩺 Health Check | `healthCheckEnabled` | 1min debug / 15min release | Monitoraggio sistema |
| 🗑️ Cache Cleanup | `cacheCleanupEnabled` | 5min debug / 1h release | Pulizia cache |
| 📤 Upload Queue | `uploadQueueEnabled` | 1min debug / 5min release | Upload in coda |
| 🔔 Notification Polling | `notificationPollingEnabled` | 30s debug / 5min release | Polling notifiche |

---

## Configurazione

### Abilitare/Disabilitare Task

Modifica `lib/app/config/background_tasks_config.dart`:

```dart
class BackgroundTasksConfig {
  // Abilita location tracking
  static const bool locationTrackingEnabled = true;
  
  // Abilita data sync
  static const bool dataSyncEnabled = true;  // <- cambia false → true
  
  // Disabilita health check
  static const bool healthCheckEnabled = false;
}
```

### Modificare Intervalli

```dart
// Intervallo personalizzato per location tracking
static int get locationTrackingIntervalMs => kDebugMode 
    ? 60000   // 1 minuto in debug
    : 300000; // 5 minuti in release
```

---

## File Principali

| File | Descrizione |
|------|-------------|
| `lib/app/config/background_tasks_config.dart` | Configurazione task (enable/disable, intervalli) |
| `lib/app/data/worker/app_foreground_task_handler.dart` | Handler che dispatcha i task |
| `lib/core/tasks/data/services/foreground_service_impl.dart` | Implementazione foreground service |
| `lib/core/tasks/domain/services/foreground_service.dart` | Interfaccia del servizio |

---

## Aggiungere un Nuovo Task

### 1. Aggiungi flag in `background_tasks_config.dart`

```dart
// ===========================================================================
// 📊 MY CUSTOM TASK
// ===========================================================================
static const bool myCustomTaskEnabled = true;
static int get myCustomTaskIntervalMs => kDebugMode ? 60000 : 600000;
```

### 2. Aggiungi dispatching in `app_foreground_task_handler.dart`

```dart
// In _dispatchTasks()
if (BackgroundTasksConfig.myCustomTaskEnabled) {
  if (_shouldExecute('my_custom_task', BackgroundTasksConfig.myCustomTaskIntervalMs, timestamp)) {
    await _executeTask('my_custom_task', logger);
  }
}
```

### 3. Registra il task in `app_task_bootstrap.dart`

```dart
static Future<bool> _executeTask(String task, Map<String, dynamic> inputData, TaskLoggerPort logger) async {
  switch (task) {
    case 'my_custom_task':
      return await _myCustomTask(inputData, logger);
    // ...
  }
}
```

---

## Actions da Notification

| Action | Descrizione |
|--------|-------------|
| `Stop` / `Termina` | Ferma il foreground service |
| `force_location` | Forza esecuzione location tracking |
| `force_sync` | Forza esecuzione data sync |
| `force_all` | Forza esecuzione di tutti i task abilitati |

### Inviare action dal main isolate

```dart
FlutterForegroundTask.sendDataToTask({'action': 'force_sync'});
```
