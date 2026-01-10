// lib/features/debug/data/datasources/worker_debug_local_data_source.dart

import 'package:vaultflow_app/core/tasks/domain/repositories/background_task_repository.dart';
import 'package:vaultflow_app/core/tasks/domain/entities/task_constraints.dart';
import 'package:vaultflow_app/core/tasks/data/datasources/task_storage_datasource.dart';

class TaskDefinition {
  final String id;
  final String name;
  final String description;
  final Duration interval;
  final String category;

  const TaskDefinition({
    required this.id,
    required this.name,
    required this.description,
    required this.interval,
    required this.category,
  });
}

abstract class WorkerDebugLocalDataSource {
  /// Get all registered workers
  List<TaskDefinition> getAllWorkers();

  /// Get scheduled workers status
  Future<Map<String, bool>> getScheduledWorkersStatus();

  /// Get execution count for a worker
  Future<int> getExecutionCount(String workerKey);

  /// Get last execution timestamp for a worker
  Future<String?> getLastExecution(String workerKey);

  /// Get last execution status for a worker
  Future<String?> getLastStatus(String workerKey);

  /// Force run a worker
  Future<void> forceRunWorker(String workerKey);

  /// Cancel a worker and clear its data
  Future<void> cancelWorker(String workerKey);

  /// Cancel all workers and clear all data
  Future<void> cancelAllWorkers();

  /// Refresh data from storage
  Future<void> refresh();
}

class WorkerDebugLocalDataSourceImpl implements WorkerDebugLocalDataSource {
  final BackgroundTaskRepository repository;
  final TaskStorageDataSource taskStorage;

  WorkerDebugLocalDataSourceImpl({
    required this.repository,
    required this.taskStorage,
  });

  @override
  List<TaskDefinition> getAllWorkers() {
    // Get all tasks that have ever been scheduled/run
    final storedTaskIds = taskStorage.getAllTaskIds();

    final workers = <TaskDefinition>[];

    for (final taskId in storedTaskIds) {
      // Get real frequency from storage if available
      final storedFrequency = taskStorage.getTaskFrequency(taskId);
      final storedName = taskStorage.getTaskName(taskId);

      // Determine interval: Stored > Default (1h)
      final interval = storedFrequency != null
          ? Duration(milliseconds: storedFrequency)
          : const Duration(hours: 1);

      workers.add(TaskDefinition(
        id: taskId,
        name: storedName ?? taskId,
        description: 'Dynamic background task',
        interval: interval,
        category: 'Background',
      ));
    }

    return workers;
  }

  @override
  Future<Map<String, bool>> getScheduledWorkersStatus() async {
    final scheduledTaskIds = taskStorage.getAllTaskIds();
    final statusMap = <String, bool>{};

    for (final worker in getAllWorkers()) {
      statusMap[worker.id] = scheduledTaskIds.contains(worker.id);
    }

    return statusMap;
  }

  @override
  Future<int> getExecutionCount(String workerKey) async {
    return taskStorage.getExecutionCount(workerKey);
  }

  @override
  Future<String?> getLastExecution(String workerKey) async {
    final lastRun = taskStorage.getLastRunTime(workerKey);
    if (lastRun == null) return null;
    return lastRun.toIso8601String();
  }

  @override
  Future<String?> getLastStatus(String workerKey) async {
    return taskStorage.getLastStatus(workerKey);
  }

  @override
  Future<void> forceRunWorker(String workerKey) async {
    // Schedule a one-off task immediately using the base workerKey
    // This ensures consistent task ID across logging, storage, and UI
    // WorkManager will handle running it even if a periodic task is pending
    // Use NetworkType.notRequired to allow force run even without network
    await repository.scheduleOneTime(
      taskId: workerKey,
      delay: Duration.zero,
      constraints: const TaskConstraints(
        networkType: NetworkType.notRequired,
        requiresBatteryNotLow: false,
      ),
      inputData: {'logicalTaskId': workerKey},
    );
  }

  @override
  Future<void> cancelWorker(String workerKey) async {
    await repository.cancelTask(workerKey);
    await taskStorage.clearTaskData(workerKey);
  }

  @override
  Future<void> cancelAllWorkers() async {
    await repository.cancelAllTasks();
    // repository.cancelAllTasks() already clears storage, but we can be explicit if needed
    // await taskStorage.clearAllTaskData();
  }

  @override
  Future<void> refresh() async {
    await taskStorage.reload();
  }
}

