import 'dart:async';
import 'package:flutter_foreground_task/flutter_foreground_task.dart';
import 'package:vaultflow_app/app/config/background_tasks_config.dart';
import 'package:vaultflow_app/app/data/worker/app_task_bootstrap.dart';
import 'package:vaultflow_app/core/tasks/domain/ports/task_logger_port.dart';

// ============================================================================
// FOREGROUND TASK HANDLER - Multi-Task Coordinator
// ============================================================================
//
// This handler runs in a SEPARATE ISOLATE from the main app.
// It coordinates multiple background tasks based on BackgroundTasksConfig.
//
// ARCHITECTURE:
// - Single foreground service (Android best practice)
// - Multiple logical tasks dispatched based on config flags
// - Each task has its own interval tracked independently
// - Tasks share the same Isolate to save memory
//
// ============================================================================

/// Entry point for the foreground service.
/// The callback function should be a top-level function.
@pragma('vm:entry-point')
void appForegroundEntryPoint() {
  FlutterForegroundTask.setTaskHandler(AppForegroundTaskHandler());
}

class AppForegroundTaskHandler extends TaskHandler {
  // Track last execution time for each task
  final Map<String, DateTime> _lastExecutionTimes = {};

  // Timer for backup mechanism
  Timer? _backupTimer;

  @override
  Future<void> onStart(DateTime timestamp, TaskStarter starter) async {
    final logger = _ForegroundLoggerAdapter();
    logger.info('Foreground service started');
    logger.debug('Enabled tasks: ${BackgroundTasksConfig.enabledTaskNames}');
  }

  @override
  void onRepeatEvent(DateTime timestamp) {
    _dispatchTasks(timestamp);
  }

  /// Dispatches all enabled tasks that are due for execution.
  Future<void> _dispatchTasks(DateTime timestamp) async {
    final logger = _ForegroundLoggerAdapter();

    // Location Tracking
    if (BackgroundTasksConfig.locationTrackingEnabled) {
      if (_shouldExecute('location_tracking',
          BackgroundTasksConfig.locationTrackingIntervalMs, timestamp)) {
        await _executeTask('location_tracking', logger);
      }
    }

    // Data Sync
    if (BackgroundTasksConfig.dataSyncEnabled) {
      if (_shouldExecute(
          'data_sync', BackgroundTasksConfig.dataSyncIntervalMs, timestamp)) {
        await _executeTask('data_sync', logger);
      }
    }

    // Health Check
    if (BackgroundTasksConfig.healthCheckEnabled) {
      if (_shouldExecute('health_check',
          BackgroundTasksConfig.healthCheckIntervalMs, timestamp)) {
        await _executeTask('health_check', logger);
      }
    }

    // Cache Cleanup
    if (BackgroundTasksConfig.cacheCleanupEnabled) {
      if (_shouldExecute('cache_cleanup',
          BackgroundTasksConfig.cacheCleanupIntervalMs, timestamp)) {
        await _executeTask('cache_cleanup', logger);
      }
    }

    // Upload Queue
    if (BackgroundTasksConfig.uploadQueueEnabled) {
      if (_shouldExecute('upload_queue',
          BackgroundTasksConfig.uploadQueueIntervalMs, timestamp)) {
        await _executeTask('upload_queue', logger);
      }
    }

    // Notification Polling
    if (BackgroundTasksConfig.notificationPollingEnabled) {
      if (_shouldExecute('notification_polling',
          BackgroundTasksConfig.notificationPollingIntervalMs, timestamp)) {
        await _executeTask('notification_polling', logger);
      }
    }
  }

  /// Checks if a task should execute based on its interval.
  bool _shouldExecute(String taskName, int intervalMs, DateTime now) {
    final lastExecution = _lastExecutionTimes[taskName];
    if (lastExecution == null) {
      return true; // First execution
    }
    return now.difference(lastExecution).inMilliseconds >= intervalMs;
  }

  /// Executes a task and updates the last execution time.
  Future<void> _executeTask(String taskName, TaskLoggerPort logger) async {
    logger.debug('Executing task: $taskName');
    try {
      await AppTaskBootstrap.execute(
        task: taskName,
        inputData: {'source': 'foreground_scheduler'},
        logger: logger,
      );
      _lastExecutionTimes[taskName] = DateTime.now();
      logger.debug('Task $taskName completed successfully');
    } catch (e, st) {
      logger.error('Task $taskName failed', error: e, stackTrace: st);
    }
  }

  @override
  Future<void> onDestroy(DateTime timestamp) async {
    _backupTimer?.cancel();
    final logger = _ForegroundLoggerAdapter();
    logger.info('Foreground service destroyed');
  }

  /// Handle data sent from the main isolate.
  @override
  void onReceiveData(Object data) {
    print('[Foreground] onReceiveData: $data');
    if (data is Map<String, dynamic>) {
      final action = data['action'] as String?;
      if (action != null) {
        _handleAction(action);
      }
    } else if (data is String) {
      _handleAction(data);
    }
  }

  @override
  void onNotificationButtonPressed(String id) {
    print('[Foreground] Button pressed: $id');
    _handleAction(id);
  }

  Future<void> _handleAction(String action) async {
    final logger = _ForegroundLoggerAdapter();

    switch (action) {
      case 'Stop':
      case 'Termina':
        logger.info('Stopping service via action: $action');
        FlutterForegroundTask.stopService();
        break;

      case 'force_location':
        if (BackgroundTasksConfig.locationTrackingEnabled) {
          await _executeTask('location_tracking', logger);
        }
        break;

      case 'force_sync':
        if (BackgroundTasksConfig.dataSyncEnabled) {
          await _executeTask('data_sync', logger);
        }
        break;

      case 'force_all':
        logger.info('Force executing all enabled tasks');
        await _dispatchTasks(DateTime.now());
        break;

      default:
        logger.warning('Unknown action: $action');
    }
  }
}

class _ForegroundLoggerAdapter implements TaskLoggerPort {
  @override
  void debug(String message,
      {Map<String, dynamic>? data, Object? error, StackTrace? stackTrace}) {
    print('[Foreground] DEBUG: $message');
  }

  @override
  void info(String message,
      {Map<String, dynamic>? data, Object? error, StackTrace? stackTrace}) {
    print('[Foreground] INFO: $message');
  }

  @override
  void warning(String message,
      {Map<String, dynamic>? data, Object? error, StackTrace? stackTrace}) {
    print('[Foreground] WARN: $message');
  }

  @override
  void error(String message,
      {Map<String, dynamic>? data, Object? error, StackTrace? stackTrace}) {
    print('[Foreground] ERROR: $message');
  }

  @override
  void fatal(String message,
      {Map<String, dynamic>? data, Object? error, StackTrace? stackTrace}) {
    print('[Foreground] FATAL: $message');
  }
}
