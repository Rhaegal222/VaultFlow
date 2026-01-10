import 'package:dartz/dartz.dart';
import 'package:vaultflow_app/core/error/failure.dart';
import 'package:vaultflow_app/core/notifications/ports/notification_port.dart';
import 'package:vaultflow_app/features/auth/domain/usecases/get_current_user_usecase.dart';
import 'package:vaultflow_app/features/timestamp/domain/entities/work_schedule.dart';
import 'package:vaultflow_app/features/timestamp/domain/logic/shift_notification_scheduling.dart';

class CancelPendingShiftRemindersUseCase {
  final NotificationPort _notificationPort;
  final GetCurrentUserUseCase _getCurrentUserUseCase;

  CancelPendingShiftRemindersUseCase(
    this._notificationPort,
    this._getCurrentUserUseCase,
  );

  Future<Either<Failure, void>> call() async {
    try {
      // 1. Get current user to access schedules
      final userResult = await _getCurrentUserUseCase(GetCurrentUserParams());

      return userResult.fold(
        (failure) => Left(failure),
        (user) async {
          final employee = user.dipendente;
          if (employee == null || employee.orariLavorativi.isEmpty) {
            return const Right(null);
          }

          // 2. Find relevant shift (Start <= Now <= Start + 20min)
          // We look for a shift that started recently, as that's the one we want to cancel the late reminder for.
          final now = DateTime.now();
          final schedules = employee.orariLavorativi
              .map((model) => WorkSchedule(start: model.start, end: model.end))
              .toList();

          for (final schedule in schedules) {
            if (_isShiftRelevant(schedule, now)) {
              // Cancel START reminder (if still pending)
              final startId =
                  ShiftNotificationScheduling.getShiftStartNotificationId(
                now,
                schedule,
              );
              await _notificationPort.cancelNotification(startId);

              // Cancel LATE reminder
              final lateId =
                  ShiftNotificationScheduling.getShiftLateNotificationId(
                now,
                schedule,
              );
              await _notificationPort.cancelNotification(lateId);
            }
          }

          return const Right(null);
        },
      );
    } catch (e) {
      return Left(
          GeneralFailure('Failed to cancel pending shift reminders: $e'));
    }
  }

  bool _isShiftRelevant(WorkSchedule schedule, DateTime now) {
    try {
      final parts = schedule.start.split(':');
      if (parts.length != 2) return false;

      final hour = int.parse(parts[0]);
      final minute = int.parse(parts[1]);

      final shiftStart = DateTime(
        now.year,
        now.month,
        now.day,
        hour,
        minute,
      );

      // Check if we are within the "late window" (e.g., from start up to 30 mins after)
      // If user clocks in during this window, we cancel the late reminder.
      final windowEnd = shiftStart.add(const Duration(minutes: 30));

      // Also check slightly before start (e.g. 15 mins before) in case they clock in early
      final windowStart = shiftStart.subtract(const Duration(minutes: 15));

      return now.isAfter(windowStart) && now.isBefore(windowEnd);
    } catch (_) {
      return false;
    }
  }
}

