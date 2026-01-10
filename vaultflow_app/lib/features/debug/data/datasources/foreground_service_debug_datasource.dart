import 'package:flutter/foundation.dart';
import 'package:vaultflow_app/core/tasks/domain/services/foreground_service.dart';
import 'package:vaultflow_app/core/tasks/data/datasources/task_storage_datasource.dart';
import 'package:vaultflow_app/features/debug/domain/entities/foreground_service_debug_info.dart';

/// GPS tracking interval: 2 minutes in debug, 1 hour in production
const Duration _gpsInterval =
    kDebugMode ? Duration(minutes: 2) : Duration(hours: 1);

/// Data source for ForegroundService debug information
abstract class ForegroundServiceDebugDataSource {
  /// Get current debug info for the foreground service
  Future<ForegroundServiceDebugInfo> getDebugInfo();

  /// Start the foreground service (for testing)
  Future<void> startService();

  /// Stop the foreground service
  Future<void> stopService();

  /// Force an immediate GPS tracking execution
  Future<void> forceGpsTracking();
}

class ForegroundServiceDebugDataSourceImpl
    implements ForegroundServiceDebugDataSource {
  final ForegroundService foregroundService;
  final TaskStorageDataSource taskStorage;

  static const String _taskId = 'location_tracking';

  ForegroundServiceDebugDataSourceImpl({
    required this.foregroundService,
    required this.taskStorage,
  });

  @override
  Future<ForegroundServiceDebugInfo> getDebugInfo() async {
    final isRunning = await foregroundService.isRunning();
    final executionCount = taskStorage.getExecutionCount(_taskId);
    final lastRun = taskStorage.getLastRunTime(_taskId);
    final lastStatus = taskStorage.getLastStatus(_taskId);

    return ForegroundServiceDebugInfo(
      isRunning: isRunning,
      gpsInterval: _gpsInterval,
      gpsExecutionCount: executionCount,
      lastGpsExecution: lastRun?.toIso8601String(),
      lastGpsStatus: lastStatus,
    );
  }

  @override
  Future<void> startService() async {
    await foregroundService.start(
      notificationTitle: 'Debug - Foreground Service',
      notificationBody: 'GPS tracking active (debug mode)',
    );
  }

  @override
  Future<void> stopService() async {
    await foregroundService.stop();
  }

  @override
  Future<void> forceGpsTracking() async {
    // This will be handled by the cubit calling AppTaskBootstrap directly
    // We don't import AppTaskBootstrap here to avoid circular dependencies
    throw UnimplementedError(
      'Force GPS should be triggered via WorkerDebugLocalDataSource.forceRunWorker',
    );
  }
}

