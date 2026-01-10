import 'package:dartz/dartz.dart';
import 'package:vaultflow_app/core/error/failure.dart';

/// High-level domain use cases for notifications.
/// Feature modules should use these instead of accessing NotificationPort directly.
abstract class DomainNotificationUseCases {
  /// Notify the user about a critical business event.
  Future<Either<Failure, void>> notifyBusinessEvent({
    required String title,
    required String body,
    required String eventType,
    Map<String, dynamic>? metadata,
  });

  /// Notify the user about a task assignment.
  Future<Either<Failure, void>> notifyTaskAssigned({
    required String taskId,
    required String taskName,
  });

  /// Notify the user about a shift reminder.
  Future<Either<Failure, void>> notifyShiftReminder({
    required String shiftId,
    required DateTime startTime,
  });
}

