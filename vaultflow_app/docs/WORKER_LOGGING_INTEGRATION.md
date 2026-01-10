# Worker e Logging System

## Panoramica

Il sistema di background worker e logging sono strettamente integrati per garantire che tutti i log generati dai worker siano visibili nell'app principale.

## Architettura

```
┌─────────────────────────────────────────────────────────────────┐
│                     MAIN APP ISOLATE                             │
│  ┌─────────────┐    ┌─────────────┐    ┌─────────────────────┐  │
│  │ LogDao      │◄───│LogRepository│◄───│ LogMessageUseCase   │  │
│  │ (Database)  │    │             │    │                     │  │
│  └─────────────┘    └─────────────┘    └─────────────────────┘  │
│         ▲                                                        │
│         │ IsolateManager.listen()                               │
│         │ (app_initializer.dart)                                │
└─────────┼───────────────────────────────────────────────────────┘
          │
    WORKER_LOG message (JSON)
          │
┌─────────┼───────────────────────────────────────────────────────┐
│         │             WORKER ISOLATE                             │
│  IsolateManager.sendToMain()                                     │
│         ▲                                                        │
│  ┌──────┴──────┐    ┌─────────────┐    ┌─────────────────────┐  │
│  │LogBuffer    │◄───│LogRepository│◄───│ LogMessageUseCase   │  │
│  │ (onFlush)   │    │ (dao: null) │    │                     │  │
│  └─────────────┘    └─────────────┘    └─────────────────────┘  │
│                                               ▲                  │
│                                               │                  │
│  ┌─────────────────────────────────────────────────────────────┐│
│  │ BackgroundTask.execute()                                    ││
│  │   _logger.info('Message', tag: _source)                     ││
│  └─────────────────────────────────────────────────────────────┘│
└─────────────────────────────────────────────────────────────────┘
```

## Componenti Chiave

### 1. Worker Bootstrap (`log_worker_bootstrap.dart`)

Configura il sistema di logging per l'isolate worker:

- Registra `LogRepository` con `dao: null` (no accesso diretto al DB)
- Configura `LogBuffer.onFlush` per inoltrare log via `IsolateManager`
- Serializza `entry.data` con `jsonEncode()` per preservare struttura JSON

### 2. Main App Handler (`app_initializer.dart`)

Riceve i log dal worker e li salva nel database:

- Ascolta `IsolateManager.messageStream`
- Gestisce messaggi `type: 'WORKER_LOG'`
- Deserializza `data` con `jsonDecode()` → Map
- Crea `LogEntry` completo e lo salva via `LogRepository`

### 3. HTTP Logging (`SanitizedLoggingInterceptor`)

Logga le chiamate HTTP con struttura combinata request/response:

```json
{
  "request": { "method": "GET", "uri": "...", "headers": {...}, "body": {...} },
  "response": { "statusCode": 200, "body": {...} }
}
```

### 4. Log Display (`LogEntryCard`)

Mostra i log con formattazione speciale per HTTP:

- Rileva HTTP logs tramite `category == 'HTTP'` e `data.containsKey('request')`
- Mostra sezioni **RICHIESTA** e **RISPOSTA** nel contenuto espanso

## Come Usare il Logger nei Worker

```dart
import 'package:vaultflow/core/logging/domain/extensions/logger_extensions.dart';

class MyBackgroundTask extends PeriodicBackgroundTask {
  static const _source = 'MyTask';
  final LogMessageUseCase _logger;

  @override
  Future<TaskResult> execute() async {
    _logger.debug('Starting task', tag: _source);

    try {
      // ... logica del task
      _logger.info('Task completed', tag: _source, data: {'result': 42});
      return TaskResult.success('Done');
    } catch (e, st) {
      _logger.error('Task failed', tag: _source, error: e, stackTrace: st);
      return TaskResult.failure('Error: $e');
    }
  }
}
```

## Flusso dei Dati

1. **Worker logga** → `_logger.info('message', data: {...})`
2. **LogRepository** → aggiunge a `LogBuffer`
3. **LogBuffer.onFlush** → chiama `_forwardLogsToMainIsolate()`
4. **Serializzazione** → `jsonEncode(entry.data)` preserva Map structure
5. **IsolateManager.sendToMain** → invia payload JSON
6. **App Initializer** → riceve, `jsonDecode(data)`, crea `LogEntry`, salva
7. **LogDao** → `jsonEncode()` per storage, `jsonDecode()` per retrieval
8. **LogEntryCard** → mostra con formattazione appropriata

## Troubleshooting

| Problema                | Causa                                 | Soluzione                                                    |
| ----------------------- | ------------------------------------- | ------------------------------------------------------------ |
| Log worker non visibili | `data` campo mancante                 | Verificare `app_initializer.dart` includa `data` in LogEntry |
| Struttura data persa    | `toString()` invece di `jsonEncode()` | Verificare `log_worker_bootstrap.dart` usi `jsonEncode`      |
| HTTP log senza sezioni  | Vecchi log nel database               | Cancellare log e rigenerare                                  |

## File Correlati

- `lib/core/logging/worker/log_worker_bootstrap.dart` - Bootstrap logging worker
- `lib/app/app_initializer.dart` - Handler WORKER_LOG messages
- `lib/core/logging/data/local/daos/log_dao.dart` - Database operations
- `lib/core/network/interceptors/sanitized_logging_interceptor.dart` - HTTP logging
- `lib/features/debug/presentation/debug_logs/widgets/log_entry_card.dart` - Log display
