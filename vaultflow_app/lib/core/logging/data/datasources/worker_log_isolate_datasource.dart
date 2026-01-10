import 'package:vaultflow_app/core/tasks/domain/services/communication_service.dart';
import 'package:vaultflow_app/core/logging/domain/entities/log_entry.dart';
import 'package:vaultflow_app/core/logging/domain/services/worker_log_service.dart';

/// Implementation of [WorkerLogService] that sends logs to the main isolate via [CommunicationService].
/// This is used by background workers to avoid direct database access.
class WorkerLogIsolateDataSource implements WorkerLogService {
  final CommunicationService communicationService;
  final String workerName;

  WorkerLogIsolateDataSource({
    required this.communicationService,
    this.workerName = 'Background Worker',
  });

  @override
  Future<void> log(String message) async {
    final payload = {
      'type': 'WORKER_LOG',
      'worker': workerName,
      'message': message,
      'timestamp': DateTime.now().toIso8601String(),
    };

    // Fire and forget
    communicationService.sendToMain(payload);
  }

  @override
  Future<void> clearLogs() async {
    // Cannot clear logs from worker (DB is in main isolate)
    // For now, no-op.
  }

  @override
  Future<List<LogEntry>> readLogs() async {
    // Worker cannot read logs from DB (DB is in main isolate)
    return [];
  }

  @override
  Future<void> logForWorker(String workerKey, String message) async {
    final payload = {
      'type': 'WORKER_LOG',
      'worker': workerKey,
      'message': message,
      'timestamp': DateTime.now().toIso8601String(),
    };

    communicationService.sendToMain(payload);
  }

  @override
  Future<List<LogEntry>> readLogsForWorker(String workerKey) async {
    return [];
  }

  @override
  Future<void> clearLogsForWorker(String workerKey) async {}
}

