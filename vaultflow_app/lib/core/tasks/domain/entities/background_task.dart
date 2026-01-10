import 'package:vaultflow_app/core/tasks/domain/entities/task_constraints.dart';
import 'package:vaultflow_app/core/tasks/domain/entities/task_result.dart';

/// Base class for all background tasks
///
/// Background tasks are executed in a separate isolate and should be:
/// - Stateless
/// - Self-contained
/// - Injected via dependency injection
abstract class BackgroundTask {
  /// Unique identifier for this task
  ///
  /// Used for scheduling, cancellation, and tracking.
  /// Must be unique across all tasks in the app.
  String get taskId;

  /// Human-readable display name for this task
  ///
  /// Used for debugging and UI display in development builds.
  String get displayName;

  /// Constraints that must be met for task execution
  ///
  /// Defines conditions like network availability, battery state, etc.
  /// that must be satisfied before the task runs.
  TaskConstraints get constraints => const TaskConstraints.none();

  /// Execute the background task
  ///
  /// This method is called when the system determines it's appropriate
  /// to run this task based on the defined constraints.
  ///
  /// Returns a [TaskResult] indicating success or failure.
  Future<TaskResult> execute();
}

/// Base class for periodic background tasks
///
/// Periodic tasks run at regular intervals when constraints are met.
abstract class PeriodicBackgroundTask extends BackgroundTask {
  /// Interval between task executions
  ///
  /// Note: Actual execution frequency depends on system constraints
  /// and may be less frequent than requested.
  Duration get frequency;
}

/// Base class for one-time background tasks
///
/// One-time tasks run once after a specified delay.
abstract class OneShotBackgroundTask extends BackgroundTask {
  /// Delay before task execution
  ///
  /// Minimum delay before the task should be executed.
  /// Actual execution may be delayed further based on constraints.
  Duration get delay => Duration.zero;
}

