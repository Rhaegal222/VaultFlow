import 'package:workmanager/workmanager.dart' as wm;
import 'package:vaultflow_app/core/tasks/domain/entities/task_constraints.dart';

/// Data source that wraps the workmanager package
class WorkManagerDataSource {
  WorkManagerDataSource();

  /// Initialize the workmanager
  Future<void> initialize({
    required Function callbackDispatcher,
  }) async {
    await wm.Workmanager().initialize(
      callbackDispatcher,
    );
  }

  /// Register a one-time task
  Future<void> registerOneTimeTask({
    required String taskId,
    required Duration delay,
    TaskConstraints? constraints,
    Map<String, dynamic>? inputData,
  }) async {
    await wm.Workmanager().registerOneOffTask(
      taskId,
      taskId, // simpleTaskName = taskId for simplicity
      initialDelay: delay,
      constraints: _convertConstraints(constraints),
      inputData: inputData,
      existingWorkPolicy: wm.ExistingWorkPolicy.replace,
    );
  }

  /// Register a periodic task
  Future<void> registerPeriodicTask({
    required String taskId,
    required Duration frequency,
    TaskConstraints? constraints,
    Duration? initialDelay,
    Map<String, dynamic>? inputData,
  }) async {
    await wm.Workmanager().registerPeriodicTask(
      taskId,
      taskId, // simpleTaskName = taskId for simplicity
      frequency: frequency,
      initialDelay: initialDelay ?? Duration.zero,
      constraints: _convertConstraints(constraints),
      inputData: inputData,
      existingWorkPolicy: wm.ExistingPeriodicWorkPolicy.replace,
    );
  }

  /// Cancel a specific task
  Future<void> cancelTask(String taskId) async {
    // Cancel both the periodic task and its immediate variant
    // cancelByTag is not supported on iOS, so we use cancelByUniqueName
    try {
      await wm.Workmanager().cancelByUniqueName(taskId);
      await wm.Workmanager().cancelByUniqueName('${taskId}_immediate');
    } catch (e) {
      rethrow;
    }
  }

  /// Cancel all tasks
  Future<void> cancelAllTasks() async {
    await wm.Workmanager().cancelAll();
  }

  /// Convert our TaskConstraints to Workmanager Constraints
  wm.Constraints? _convertConstraints(TaskConstraints? constraints) {
    if (constraints == null) return null;

    return wm.Constraints(
      networkType: _convertNetworkType(constraints.networkType),
      requiresBatteryNotLow: constraints.requiresBatteryNotLow,
      requiresCharging: constraints.requiresCharging,
      requiresStorageNotLow: constraints.requiresStorageNotLow,
      requiresDeviceIdle: constraints.requiresDeviceIdle,
    );
  }

  /// Convert our NetworkType enum to Workmanager NetworkType
  wm.NetworkType _convertNetworkType(NetworkType networkType) {
    switch (networkType) {
      case NetworkType.notRequired:
        return wm.NetworkType.notRequired;
      case NetworkType.connected:
        return wm.NetworkType.connected;
      case NetworkType.unmetered:
        return wm.NetworkType.unmetered;
      case NetworkType.metered:
        return wm.NetworkType.metered;
    }
  }
}

