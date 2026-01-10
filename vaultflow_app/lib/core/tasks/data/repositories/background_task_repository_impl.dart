import 'package:vaultflow_app/core/tasks/domain/repositories/background_task_repository.dart';
import 'package:vaultflow_app/core/tasks/domain/entities/task_constraints.dart';
import 'package:vaultflow_app/core/tasks/data/datasources/workmanager_datasource.dart';
import 'package:vaultflow_app/core/tasks/data/datasources/task_storage_datasource.dart';
import 'package:get_it/get_it.dart';
import 'package:vaultflow_app/core/logging/domain/usecases/log_message_usecase.dart';
import 'package:vaultflow_app/core/logging/domain/extensions/logger_extensions.dart';

/// Implementation of BackgroundTaskRepository using WorkManager
class BackgroundTaskRepositoryImpl implements BackgroundTaskRepository {
  static const _source = 'BackgroundTaskRepo';

  final WorkManagerDataSource _workManagerDataSource;
  final TaskStorageDataSource _taskStorageDataSource;
  final LogMessageUseCase _logger;

  BackgroundTaskRepositoryImpl({
    required WorkManagerDataSource workManagerDataSource,
    required TaskStorageDataSource taskStorageDataSource,
    LogMessageUseCase? logger,
  })  : _workManagerDataSource = workManagerDataSource,
        _taskStorageDataSource = taskStorageDataSource,
        _logger = logger ?? GetIt.I<LogMessageUseCase>();

  @override
  Future<void> scheduleOneTime({
    required String taskId,
    required Duration delay,
    TaskConstraints? constraints,
    Map<String, dynamic>? inputData,
  }) async {
    try {
      // Ensure logicalTaskId is present (default to taskId if not provided)
      final effectiveInputData = Map<String, dynamic>.from(inputData ?? {});
      effectiveInputData.putIfAbsent('logicalTaskId', () => taskId);

      await _workManagerDataSource.registerOneTimeTask(
        taskId: taskId,
        delay: delay,
        constraints: constraints,
        inputData: effectiveInputData,
      );

      // Only save to storage if this is the primary logical task
      // Auxiliary tasks (forced runs, immediate copies) should not appear in the UI list
      final logicalTaskId = effectiveInputData['logicalTaskId'];
      if (logicalTaskId == taskId) {
        await _taskStorageDataSource.saveTaskInfo(
          taskId: taskId,
          displayName: taskId,
        );
      }
    } catch (e, st) {
      _logger.error('Failed to schedule one-time task: $taskId [$_source] ❌',
          error: e, stackTrace: st);
      rethrow;
    }
  }

  @override
  Future<void> schedulePeriodic({
    required String taskId,
    required Duration frequency,
    TaskConstraints? constraints,
    Duration? initialDelay,
    Map<String, dynamic>? inputData,
  }) async {
    try {
      // Ensure logicalTaskId is present (default to taskId)
      final effectiveInputData = Map<String, dynamic>.from(inputData ?? {});
      effectiveInputData.putIfAbsent('logicalTaskId', () => taskId);

      // 1. Schedule periodic task
      await _workManagerDataSource.registerPeriodicTask(
        taskId: taskId,
        frequency: frequency,
        constraints: constraints,
        initialDelay: initialDelay,
        inputData: effectiveInputData,
      );

      // 2. Schedule immediate one-time task (Standard behavior)
      // This ensures the worker runs once immediately to confirm scheduling
      // Use relaxed constraints (no network) so it can run immediately for debugging
      final immediateTaskId = '${taskId}_immediate';
      await _workManagerDataSource.registerOneTimeTask(
        taskId: immediateTaskId,
        delay: Duration.zero,
        constraints: const TaskConstraints(
          networkType: NetworkType.notRequired,
          requiresBatteryNotLow: false,
        ),
        inputData: effectiveInputData,
      );

      await _taskStorageDataSource.saveTaskInfo(
        taskId: taskId,
        displayName: taskId,
      );

      await _taskStorageDataSource.saveTaskFrequency(
        taskId,
        frequency.inMilliseconds,
      );
    } catch (e, st) {
      _logger.error('Failed to schedule periodic task: $taskId [$_source] ❌',
          error: e, stackTrace: st);
      rethrow;
    }
  }

  @override
  Future<void> cancelTask(String taskId) async {
    try {
      await _workManagerDataSource.cancelTask(taskId);
    } catch (e, st) {
      _logger.error('Failed to cancel task: $taskId [$_source] ❌',
          error: e, stackTrace: st);
      rethrow;
    }
  }

  @override
  Future<void> cancelAllTasks() async {
    try {
      await _workManagerDataSource.cancelAllTasks();
      await _taskStorageDataSource.clearAllTaskData();
    } catch (e, st) {
      _logger.error('Failed to cancel all tasks [$_source] ❌',
          error: e, stackTrace: st);
      rethrow;
    }
  }

  @override
  Future<bool> isTaskScheduled(String taskId) async {
    // WorkManager doesn't provide a direct API to check if task is scheduled
    // We use local storage as a workaround
    final allTaskIds = _taskStorageDataSource.getAllTaskIds();
    return allTaskIds.contains(taskId);
  }
}

