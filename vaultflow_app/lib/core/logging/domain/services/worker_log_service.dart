/// Service contract for worker-specific file logging.
///
/// This interface defines operations for logging worker execution details
/// to worker-specific files, enabling detailed debugging and monitoring
/// of background task execution.
import 'package:vaultflow_app/core/logging/domain/entities/log_entry.dart';

abstract class WorkerLogService {
  /// Write a log message to the general worker log file
  Future<void> log(String message);

  /// Write a log message to a worker-specific log file
  Future<void> logForWorker(String workerKey, String message);

  /// Read all logs from the general worker log
  Future<List<LogEntry>> readLogs();

  /// Read logs for a specific worker
  Future<List<LogEntry>> readLogsForWorker(String workerKey);

  /// Clear all general worker logs
  Future<void> clearLogs();

  /// Clear logs for a specific worker
  Future<void> clearLogsForWorker(String workerKey);
}

