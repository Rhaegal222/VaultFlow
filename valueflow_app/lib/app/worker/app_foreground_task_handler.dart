import 'package:flutter_foreground_task/flutter_foreground_task.dart';
import 'package:vaultflow/app/worker/app_task_bootstrap.dart';
import 'package:vaultflow/core/tasks/domain/ports/task_logger_port.dart';

/// Entry point for the foreground service.
///
/// ## Architecture Note
///
/// This runs in a **separate isolate** from the main app. The GetIt
/// container from the main isolate is NOT accessible here.
///
/// For this reason, [_ForegroundLoggerAdapter] uses `print()` directly
/// instead of [LogMessageUseCase]. This is intentional, NOT a bug.
///
/// When executing tasks via [AppTaskBootstrap.execute], the bootstrap
/// initializes its own DI and uses [AppTaskLogger] for proper logging.
///
/// See: `protocols/WORKER_PROTOCOL_V1.json` - "important_clarification"
// The callback function should be a top-level function.
@pragma('vm:entry-point')
void appForegroundEntryPoint() {
  FlutterForegroundTask.setTaskHandler(AppForegroundTaskHandler());
}

class AppForegroundTaskHandler extends TaskHandler {
  @override
  Future<void> onStart(DateTime timestamp, TaskStarter starter) async {
    // ForegroundService started - only for keep-alive, no business logic
  }

  @override
  void onRepeatEvent(DateTime timestamp) {
    // GPS tracking: executes in foreground service context
    // This has high priority and won't be killed by Samsung/OEM optimizations
    _trackLocation();
  }

  Future<void> _trackLocation() async {
    final logger = _ForegroundLoggerAdapter();
    logger.debug('GPS tracking triggered by ForegroundTask repeat event');
    try {
      await AppTaskBootstrap.execute(
        task: 'location_tracking',
        inputData: {'source': 'foreground_repeat'},
        logger: logger,
      );
    } catch (e, st) {
      logger.error('GPS tracking failed', error: e, stackTrace: st);
    }
  }

  @override
  Future<void> onDestroy(DateTime timestamp) async {
    // Cleanup
  }

  @override
  void onNotificationButtonPressed(String id) {
    print('[Foreground] Button pressed: $id');
    _handleAction(id);
  }

  Future<void> _handleAction(String id) async {
    final logger = _ForegroundLoggerAdapter();
    print('[Foreground] _handleAction started for: $id');

    if (id == 'Termina') {
      logger.info('Stopping timestamp via notification button...');
      try {
        await AppTaskBootstrap.execute(
          task: 'stop_timestamp',
          inputData: {'source': 'notification_button'},
          logger: logger,
        );
      } catch (e) {
        logger.error('Error stopping timestamp', error: e);
      }
      logger.info('Stopping service via notification button');
      FlutterForegroundTask.stopService();
    } else if (id == 'Invia Pos') {
      logger.info('Forcing location_tracking execution...');
      print('[Foreground] Starting AppTaskBootstrap.execute...');
      try {
        // Execute task directly in foreground isolate using AppTaskBootstrap
        final result = await AppTaskBootstrap.execute(
          task: 'location_tracking',
          inputData: {'source': 'debug_button'},
          logger: logger,
        );
        print(
            '[Foreground] AppTaskBootstrap.execute completed with result: $result');
        logger.info('Task executed successfully, result: $result');
      } catch (e, st) {
        print('[Foreground] AppTaskBootstrap.execute FAILED: $e');
        print('[Foreground] Stack trace: $st');
        logger.error('Error executing task', error: e, stackTrace: st);
      }
    }
    print('[Foreground] _handleAction finished for: $id');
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
