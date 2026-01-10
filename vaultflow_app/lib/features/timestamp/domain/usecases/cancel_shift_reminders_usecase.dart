import 'package:dartz/dartz.dart';
import 'package:vaultflow_app/core/error/failure.dart';
import 'package:vaultflow_app/core/notifications/ports/notification_port.dart';
import 'package:vaultflow_app/features/timestamp/domain/logic/shift_notification_scheduling.dart';
import 'package:vaultflow_app/features/timestamp/domain/entities/work_schedule.dart';

/// Cancels shift reminders for specific work schedules on a given date
/// Note: With hash-based IDs, we need the actual schedules to generate the correct IDs
class CancelShiftRemindersUseCase {
  final NotificationPort _notificationPort;

  CancelShiftRemindersUseCase(this._notificationPort);

  /// Cancels shift reminders for the given schedules on the specified date
  Future<Either<Failure, void>> call(
    List<WorkSchedule> schedules,
    DateTime date,
  ) async {
    if (schedules.isEmpty) {
      return const Left(
          GeneralFailure('No schedules provided for cancellation'));
    }

    try {
      for (final schedule in schedules) {
        // Cancel start reminder
        final startId = ShiftNotificationScheduling.getShiftStartNotificationId(
          date,
          schedule,
        );
        await _notificationPort.cancelNotification(startId);

        // Cancel end reminder
        final endId = ShiftNotificationScheduling.getShiftEndNotificationId(
          date,
          schedule,
        );
        await _notificationPort.cancelNotification(endId);
      }

      return const Right(null);
    } catch (e) {
      return Left(GeneralFailure('Failed to cancel shift reminders: $e'));
    }
  }
}

