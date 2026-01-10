import 'package:vaultflow_app/core/tasks/domain/entities/task_constraints.dart';

/// Repository interface for background task scheduling and management
abstract class BackgroundTaskRepository {
  /// Register a one-time background task
  ///
  /// [taskId] - Unique identifier for the task
  /// [delay] - Delay before task execution
  /// [constraints] - Execution constraints
  Future<void> scheduleOneTime({
    required String taskId,
    required Duration delay,
    TaskConstraints? constraints,
    Map<String, dynamic>? inputData,
  });

  /// Register a periodic background task
  ///
  /// [taskId] - Unique identifier for the task
  /// [frequency] - Interval between executions (minimum 15 minutes on Android)
  /// [constraints] - Execution constraints
  /// [initialDelay] - Optional delay before first execution
  /// [inputData] - Optional input data for the task
  Future<void> schedulePeriodic({
    required String taskId,
    required Duration frequency,
    TaskConstraints? constraints,
    Duration? initialDelay,
    Map<String, dynamic>? inputData,
  });

  /// Cancel a scheduled task
  ///
  /// [taskId] - Identifier of the task to cancel
  Future<void> cancelTask(String taskId);

  /// Cancel all scheduled tasks
  Future<void> cancelAllTasks();

  /// Check if a task is currently scheduled
  ///
  /// [taskId] - Identifier of the task to check
  /// Returns true if the task is scheduled, false otherwise
  Future<bool> isTaskScheduled(String taskId);
}

