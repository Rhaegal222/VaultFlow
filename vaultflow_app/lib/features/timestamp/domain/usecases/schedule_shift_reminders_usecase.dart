import 'dart:convert';
import 'dart:ui';
import 'package:dartz/dartz.dart';
import 'package:vaultflow_app/core/error/failure.dart';
import 'package:vaultflow_app/core/notifications/ports/notification_port.dart';
import 'package:vaultflow_app/features/timestamp/domain/entities/work_schedule.dart';
import 'package:vaultflow_app/features/timestamp/domain/logic/shift_notification_scheduling.dart';
import 'package:vaultflow_app/core/logging/domain/usecases/log_message_usecase.dart';
import 'package:vaultflow_app/core/logging/domain/extensions/logger_extensions.dart';
import 'package:vaultflow_app/features/timestamp/domain/repositories/timestamp_repository.dart';
import 'package:vaultflow_app/l10n/app_localizations.dart';
import 'package:vaultflow_app/core/notifications/domain/models/notification_action.dart';
import 'package:vaultflow_app/features/timestamp/domain/entities/timestamp_state.dart';

class ScheduleShiftRemindersUseCase {
  final NotificationPort _notificationPort;
  final LogMessageUseCase _logger;
  final TimestampRepository _timestampRepository;

  ScheduleShiftRemindersUseCase(
    this._notificationPort,
    this._logger,
    this._timestampRepository,
  );

  Future<Either<Failure, void>> call(WorkSchedule schedule, DateTime date,
      {TimestampState? state,
      bool isActivity = false,
      String? activityTitle}) async {
    try {
      // Get localized strings (force IT locale for background tasks as fallback/standard)
      final l10n = lookupAppLocalizations(const Locale('it'));

      final now = DateTime.now();
      final isToday = date.year == now.year &&
          date.month == now.month &&
          date.day == now.day;

      // Get current timestamp state for smart scheduling ONLY if today
      // For future dates, we assume no active timestamp and not started yet
      TimestampState? currentState = state;
      if (isToday && currentState == null) {
        final stateResult =
            await _timestampRepository.getState(forceRefresh: false);
        currentState = stateResult.fold((_) => null, (s) => s);
      }

      final bool hasActiveTimestamp =
          isToday && currentState?.activeTimestamp != null;

      // Calculate reminder times
      final startReminderTime =
          ShiftNotificationScheduling.calculateShiftStartReminderTime(
        schedule,
        date,
      );
      final endReminderTime =
          ShiftNotificationScheduling.calculateShiftEndReminderTime(
        schedule,
        date,
      );

      // 1. Schedule start reminder if time is valid AND user hasn't already started
      if (startReminderTime != null && !hasActiveTimestamp) {
        final startId = ShiftNotificationScheduling.getShiftStartNotificationId(
            date, schedule);
        final payloadMap = {
          'type': 'shift_start_reminder',
          'createdAt': now.toIso8601String(),
          'scheduledAt': startReminderTime.toIso8601String(),
          'scheduleInfo': {
            'start': schedule.start,
            'end': schedule.end,
          }
        };

        final result = await _notificationPort.scheduleNotification(
          id: startId,
          title: isActivity
              ? 'Inizio Attività'
              : l10n.timestamp_notification_reminderStartTitle,
          body: isActivity
              ? (activityTitle ?? schedule.start)
              : l10n.timestamp_notification_reminderStartBody(schedule.start),
          scheduledDate: startReminderTime,
          payload: jsonEncode(payloadMap),
          subText: 'Marcatempo',
          actions: [
            const NotificationAction(
                id: 'TIMESTAMP_START',
                title: 'Avvia',
                showsUserInterface: true),
          ],
        );

        result.fold(
          (failure) => _logger.warning(
            'Failed to schedule START: ${failure.message}',
            tag: 'ScheduleShiftReminders',
            loggerName: 'Timestamp',
          ),
          (_) {},
        );
      } else if (startReminderTime != null && hasActiveTimestamp) {
        _logger.info(
          'Skipping START reminder: user already has active timestamp',
          tag: 'ScheduleShiftReminders',
          loggerName: 'Timestamp',
        );
        final startId = ShiftNotificationScheduling.getShiftStartNotificationId(
            date, schedule);
        await _notificationPort.cancelNotification(startId);
      }

      // 2. Schedule late reminder (10 min after start)
      // Only check if started if it's today and we have state
      bool hasStartedShift = false;
      if (isToday && currentState != null) {
        hasStartedShift = _checkIfStartedShift(currentState, schedule, date);
      }

      if (!hasStartedShift) {
        final lateReminderTime =
            ShiftNotificationScheduling.calculateShiftLateReminderTime(
          schedule,
          date,
        );

        if (lateReminderTime != null) {
          final lateId = ShiftNotificationScheduling.getShiftLateNotificationId(
              date, schedule);
          final payloadMap = {
            'type': 'shift_late_reminder',
            'createdAt': now.toIso8601String(),
            'scheduledAt': lateReminderTime.toIso8601String(),
            'scheduleInfo': {
              'start': schedule.start,
              'end': schedule.end,
            }
          };

          final result = await _notificationPort.scheduleNotification(
            id: lateId,
            title: isActivity
                ? (activityTitle ?? 'Attività non avviata')
                : l10n.timestamp_notification_missedStartTitle,
            body: isActivity
                ? (activityTitle ?? 'Attività')
                : l10n.timestamp_notification_missedStartBody,
            scheduledDate: lateReminderTime,
            payload: jsonEncode(payloadMap),
            subText: 'Marcatempo',
            actions: [
              const NotificationAction(
                  id: 'TIMESTAMP_START',
                  title: 'Avvia',
                  showsUserInterface: true),
            ],
          );

          result.fold(
            (failure) => _logger.warning(
              'Failed to schedule LATE: ${failure.message}',
              tag: 'ScheduleShiftReminders',
              loggerName: 'Timestamp',
            ),
            (_) {},
          );
        }
      }

      // 3. Schedule end reminder if time is valid AND user has an active timestamp
      if (endReminderTime != null && hasActiveTimestamp) {
        final endId = ShiftNotificationScheduling.getShiftEndNotificationId(
            date, schedule);
        final payloadMap = {
          'type': 'shift_end_reminder',
          'createdAt': now.toIso8601String(),
          'scheduledAt': endReminderTime.toIso8601String(),
          'scheduleInfo': {
            'start': schedule.start,
            'end': schedule.end,
          }
        };

        final result = await _notificationPort.scheduleNotification(
          id: endId,
          title: l10n.timestamp_notification_reminderEndTitle,
          body: l10n.timestamp_notification_reminderEndBody,
          scheduledDate: endReminderTime,
          payload: jsonEncode(payloadMap),
          subText: 'Marcatempo',
          actions: [
            const NotificationAction(
                id: 'TIMESTAMP_STOP', title: 'Ferma', showsUserInterface: true),
          ],
        );

        result.fold(
          (failure) => _logger.warning(
            'Failed to schedule END: ${failure.message}',
            tag: 'ScheduleShiftReminders',
            loggerName: 'Timestamp',
          ),
          (_) {},
        );
      } else if (endReminderTime != null && !hasActiveTimestamp && isToday) {
        // Only cancel if today and no active timestamp.
        // For future dates, we don't have an active timestamp yet, but we still want to schedule the reminder.
        _logger.info(
          'Skipping END reminder for TODAY: user does not have an active timestamp',
          tag: 'ScheduleShiftReminders',
          loggerName: 'Timestamp',
        );
        final endId = ShiftNotificationScheduling.getShiftEndNotificationId(
            date, schedule);
        await _notificationPort.cancelNotification(endId);
      }

      return const Right(null);
    } catch (e) {
      _logger.error(
        'Exception: $e',
        tag: 'ScheduleShiftReminders',
        error: e,
        loggerName: 'Timestamp',
      );
      return Left(GeneralFailure('Failed to schedule shift reminders: $e'));
    }
  }

  /// Checks if the user has already started a timestamp for the given schedule.
  bool _checkIfStartedShift(
      TimestampState state, WorkSchedule schedule, DateTime date) {
    // Let's parse the schedule start time
    final parts = schedule.start.split(':');
    if (parts.length < 2) return false;
    final schedHour = int.parse(parts[0]);
    final schedMinute = int.parse(parts[1]);
    final schedStart = DateTime(
      date.year,
      date.month,
      date.day,
      schedHour,
      schedMinute,
    );

    // Tolerance window: e.g. started within 2 hours before or 4 hours after sched start
    final windowStart = schedStart.subtract(const Duration(hours: 1));
    final windowEnd = schedStart.add(const Duration(hours: 4));

    for (final timestamp in state.dailyTimestamps) {
      if (timestamp.start.isAfter(windowStart) &&
          timestamp.start.isBefore(windowEnd)) {
        return true;
      }
    }

    if (state.activeTimestamp != null) {
      final active = state.activeTimestamp!;
      if (active.start.isAfter(windowStart) &&
          active.start.isBefore(windowEnd)) {
        return true;
      }
    }

    return false;
  }
}

