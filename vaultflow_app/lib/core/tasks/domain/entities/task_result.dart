import 'package:equatable/equatable.dart';

/// Result of a background task execution
class TaskResult extends Equatable {
  /// Whether the task completed successfully
  final bool success;

  /// Optional message describing the result
  final String? message;

  /// Optional error if task failed
  final Object? error;

  /// Optional stack trace if task failed
  final StackTrace? stackTrace;

  const TaskResult({
    required this.success,
    this.message,
    this.error,
    this.stackTrace,
  });

  /// Create a successful result
  factory TaskResult.success([String? message]) {
    return TaskResult(
      success: true,
      message: message,
    );
  }

  /// Create a failure result
  factory TaskResult.failure(String message,
      {Object? error, StackTrace? stackTrace}) {
    return TaskResult(
      success: false,
      message: message,
      error: error,
      stackTrace: stackTrace,
    );
  }

  /// Create a skipped result (task didn't run due to constraints/policy)
  factory TaskResult.skipped(String reason) {
    return TaskResult(
      success: true,
      message: 'Skipped: $reason',
    );
  }

  @override
  List<Object?> get props => [success, message, error];

  @override
  String toString() {
    if (success) {
      return 'TaskResult.success${message != null ? '($message)' : ''}';
    } else {
      return 'TaskResult.failure($message)${error != null ? ' - $error' : ''}';
    }
  }
}
