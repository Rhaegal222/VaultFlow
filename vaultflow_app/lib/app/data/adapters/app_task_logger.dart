import 'package:vaultflow_app/core/tasks/domain/ports/task_logger_port.dart';
import 'package:vaultflow_app/core/logging/domain/services/worker_log_service.dart';
import 'package:vaultflow_app/core/logging/domain/enums/log_origin.dart';
import 'package:vaultflow_app/core/logging/domain/usecases/log_message_usecase.dart';
import 'package:vaultflow_app/core/logging/domain/extensions/logger_extensions.dart';

/// Adapter implementation of [TaskLoggerPort] using [LogMessageUseCase].
///
/// ## Architecture Note
///
/// This class implements **dual-sink logging** intentionally:
///
/// 1. **[LogMessageUseCase]**: Routes logs to the main logging system
///    (console, database, remote) following [LOGGING_PROTOCOL_V3].
///
/// 2. **[WorkerLogService]**: Writes to a worker-specific file sink.
///    This provides a fallback and debugging aid when the main logging
///    system is unavailable (e.g., during worker initialization).
///
/// Both sinks are necessary because worker isolates may have intermittent
/// access to the database/network, but file logging is always available.
///
/// See: `protocols/WORKER_PROTOCOL_V1.json` for full worker architecture.
class AppTaskLogger implements TaskLoggerPort {
  final LogMessageUseCase _logUseCase;
  final WorkerLogService _workerLogService;
  final String _workerName;

  AppTaskLogger(
    this._logUseCase,
    this._workerLogService, {
    required String workerName,
  }) : _workerName = workerName;

  @override
  void debug(String message,
      {Object? error, StackTrace? stackTrace, Map<String, dynamic>? data}) {
    // Log to database/console via LogMessageUseCase
    _logUseCase.debug(
      message,
      error: error,
      stackTrace: stackTrace,
      data: data,
      origin: LogOrigin.worker,
      workerName: _workerName,
    );

    // Also write to worker-specific file
    _logToFile('DEBUG', message, error: error, stackTrace: stackTrace);
  }

  @override
  void info(String message,
      {Object? error, StackTrace? stackTrace, Map<String, dynamic>? data}) {
    // Log to database/console via LogMessageUseCase
    _logUseCase.info(
      message,
      error: error,
      stackTrace: stackTrace,
      data: data,
      origin: LogOrigin.worker,
      workerName: _workerName,
    );

    // Also write to worker-specific file
    _logToFile('INFO', message, error: error, stackTrace: stackTrace);
  }

  @override
  void warning(String message,
      {Object? error, StackTrace? stackTrace, Map<String, dynamic>? data}) {
    // Log to database/console via LogMessageUseCase
    _logUseCase.warning(
      message,
      error: error,
      stackTrace: stackTrace,
      data: data,
      origin: LogOrigin.worker,
      workerName: _workerName,
    );

    // Also write to worker-specific file
    _logToFile('WARNING', message, error: error, stackTrace: stackTrace);
  }

  @override
  void error(String message,
      {Object? error, StackTrace? stackTrace, Map<String, dynamic>? data}) {
    // Log to database/console via LogMessageUseCase
    _logUseCase.error(
      message,
      error: error,
      stackTrace: stackTrace,
      data: data,
      origin: LogOrigin.worker,
      workerName: _workerName,
    );

    // Also write to worker-specific file
    _logToFile('ERROR', message, error: error, stackTrace: stackTrace);
  }

  @override
  void fatal(String message,
      {Object? error, StackTrace? stackTrace, Map<String, dynamic>? data}) {
    // Log to database/console via LogMessageUseCase
    _logUseCase.fatal(
      message,
      error: error,
      stackTrace: stackTrace,
      data: data,
      origin: LogOrigin.worker,
      workerName: _workerName,
    );

    // Also write to worker-specific file
    _logToFile('FATAL', message, error: error, stackTrace: stackTrace);
  }

  /// Helper to write to worker-specific file
  void _logToFile(String level, String message,
      {Object? error, StackTrace? stackTrace}) {
    final logMessage = StringBuffer('[$level] $message');
    if (error != null) {
      logMessage.write('\n  Error: $error');
    }
    if (stackTrace != null) {
      logMessage.write('\n  StackTrace: $stackTrace');
    }

    // Write to worker-specific file via injected service
    _workerLogService.logForWorker(_workerName, logMessage.toString());
  }
}

