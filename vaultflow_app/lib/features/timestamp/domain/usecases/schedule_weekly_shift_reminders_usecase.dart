import 'package:dartz/dartz.dart';
import 'package:flutter/material.dart' show TimeOfDay;
import 'package:intl/intl.dart';
import 'package:vaultflow_app/core/error/failure.dart';
import 'package:vaultflow_app/core/logging/domain/extensions/logger_extensions.dart';
import 'package:vaultflow_app/core/logging/domain/usecases/log_message_usecase.dart';
import 'package:vaultflow_app/core/usecases/usecase.dart';
import 'package:vaultflow_app/features/permissions/domain/enums/permission_type_enum.dart';
import 'package:vaultflow_app/features/timestamp/domain/entities/daily_update.dart';
import 'package:vaultflow_app/features/timestamp/domain/entities/work_schedule.dart';
import 'package:vaultflow_app/features/timestamp/domain/repositories/timestamp_repository.dart';
import 'package:vaultflow_app/features/timestamp/domain/usecases/cancel_all_shift_reminders_usecase.dart';
import 'package:vaultflow_app/features/timestamp/domain/usecases/schedule_shift_reminders_usecase.dart';
import 'package:shared_preferences/shared_preferences.dart';

class ScheduleWeeklyShiftRemindersUseCase {
  final TimestampRepository _timestampRepository;
  final ScheduleShiftRemindersUseCase _scheduleShiftRemindersUseCase;
  final CancelAllShiftRemindersUseCase _cancelAllShiftRemindersUseCase;
  final LogMessageUseCase _logger;

  static const String _lastRunKey = 'last_schedule_run_timestamp';
  static const Duration _throttleDuration = Duration(hours: 4);

  ScheduleWeeklyShiftRemindersUseCase(
    this._timestampRepository,
    this._scheduleShiftRemindersUseCase,
    this._cancelAllShiftRemindersUseCase,
    this._logger,
  );

  /// Schedules shift reminders for the next 7 days.
  ///
  /// [defaultSchedules]: Fallback schedules (e.g. from contract) if no specific activity is planned.
  /// [forceRefresh]: If true, ignores throttling.
  Future<Either<Failure, void>> call({
    required List<WorkSchedule> defaultSchedules,
    bool forceRefresh = false,
  }) async {
    try {
      if (!forceRefresh) {
        final shouldRun = await _checkThrottle();
        if (!shouldRun) {
          _logger.debug('Scheduling throttled', tag: 'ScheduleWeekly');
          return const Right(null);
        }
      }

      final now = DateTime.now();
      final startDate = DateTime(now.year, now.month, now.day);

      _logger.info('Fetching state and weekly schedule', tag: 'ScheduleWeekly');

      final result =
          await _timestampRepository.getState(forceRefresh: forceRefresh);

      return result.fold(
        (failure) {
          _logger.warning('Failed to fetch state: ${failure.message}',
              tag: 'ScheduleWeekly');
          return Left(failure);
        },
        (state) async {
          final scheduleMap = state.weeklySchedule;
          if (scheduleMap == null || scheduleMap.isEmpty) {
            _logger.warning('No weekly schedule found in state',
                tag: 'ScheduleWeekly');
            return const Right(null);
          }

          // Successfully fetched schedule, so we can clear old reminders
          await _cancelAllShiftRemindersUseCase(NoParams());

          int successCount = 0;

          // Iterate through the next 7 days
          for (int i = 0; i < 7; i++) {
            final date = startDate.add(Duration(days: i));

            // Find daily update for this date (match YMD)
            DailyUpdate? dailyUpdate;
            for (final entry in scheduleMap.entries) {
              if (entry.key.year == date.year &&
                  entry.key.month == date.month &&
                  entry.key.day == date.day) {
                dailyUpdate = entry.value;
                break;
              }
            }

            if (dailyUpdate == null) {
              _logger.debug(
                  'No schedule data for ${DateFormat('yyyy-MM-dd').format(date)}',
                  tag: 'ScheduleWeekly');
              continue;
            }

            // 1. Check for full-day leave/permission (skip entire day)
            // Full-day permissions are non-hourlyLeave types (illness, vacation, leave, other)
            // For hourly permissions, we still schedule non-overlapping slots
            final permission = dailyUpdate.permission;
            final isFullDayPermission = permission != null &&
                permission.type != PermissionType.hourlyLeave;

            if (isFullDayPermission) {
              _logger.debug(
                  'Skipping ${DateFormat('yyyy-MM-dd').format(date)}: Full-day permission (${permission.type})',
                  tag: 'ScheduleWeekly');
              continue;
            }

            // 2. Check working day & activity
            // If not working day AND no activity -> Skipping.
            if (!dailyUpdate.isWorkingDay && dailyUpdate.activity == null) {
              _logger.debug(
                  'Skipping ${DateFormat('yyyy-MM-dd').format(date)}: Non-working day & no activity',
                  tag: 'ScheduleWeekly');
              continue;
            }

            List<WorkSchedule> schedulesToUse = [];
            bool isActivityBased = false;
            String? activityTitle;

            if (dailyUpdate.activity != null) {
              // Use activity planning
              final planning = dailyUpdate.activity!.planning;
              if (planning != null) {
                isActivityBased = true;
                activityTitle = dailyUpdate.activity!.job?.customer?.name ??
                    dailyUpdate.activity!.job?.description ??
                    'Attività';
                schedulesToUse.add(WorkSchedule(
                  start: DateFormat('HH:mm').format(planning.start),
                  end: DateFormat('HH:mm').format(planning.end),
                ));
              }
            } else {
              // Use default schedules
              schedulesToUse = defaultSchedules;
            }

            if (schedulesToUse.isEmpty) continue;

            // 3. Filter out schedules that overlap with hourly permission
            // Only process if permission is hourlyLeave and has time range
            if (permission != null &&
                permission.type == PermissionType.hourlyLeave &&
                permission.activityStartDate != null &&
                permission.activityEndDate != null) {
              final permStart = TimeOfDay(
                  hour: permission.activityStartDate!.hour,
                  minute: permission.activityStartDate!.minute);
              final permEnd = TimeOfDay(
                  hour: permission.activityEndDate!.hour,
                  minute: permission.activityEndDate!.minute);

              schedulesToUse = schedulesToUse.where((schedule) {
                final scheduleStart = _parseTimeOfDay(schedule.start);
                final scheduleEnd = _parseTimeOfDay(schedule.end);

                // Check if schedule overlaps with permission
                // Permission covers shift if permStart <= scheduleStart && permEnd >= scheduleEnd
                final overlaps = _timeOfDayToMinutes(permStart) <=
                        _timeOfDayToMinutes(scheduleStart) &&
                    _timeOfDayToMinutes(permEnd) >=
                        _timeOfDayToMinutes(scheduleEnd);

                if (overlaps) {
                  _logger.debug(
                      'Skipping ${schedule.start}-${schedule.end} on $date: Covered by permission ${_formatTimeOfDay(permStart)}-${_formatTimeOfDay(permEnd)}',
                      tag: 'ScheduleWeekly');
                }

                return !overlaps;
              }).toList();
            }

            if (schedulesToUse.isEmpty) {
              _logger.debug(
                  'Skipping ${DateFormat('yyyy-MM-dd').format(date)}: All schedules covered by permission',
                  tag: 'ScheduleWeekly');
              continue;
            }

            for (final schedule in schedulesToUse) {
              final scheduleResult = await _scheduleShiftRemindersUseCase(
                schedule,
                date,
                state: state,
                isActivity: isActivityBased,
                activityTitle: activityTitle,
              );
              scheduleResult.fold(
                (f) => _logger.warning(
                    'Failed to schedule for $date: ${f.message}',
                    tag: 'ScheduleWeekly'),
                (_) => successCount++,
              );
            }
          }

          // Update throttle timestamp
          await _updateThrottleTimestamp();

          _logger.info(
              'Weekly scheduling complete. Scheduled $successCount reminders.',
              tag: 'ScheduleWeekly');
          return const Right(null);
        },
      );
    } catch (e, st) {
      _logger.error('Unexpected error in ScheduleWeekly',
          error: e, stackTrace: st, tag: 'ScheduleWeekly');
      return Left(GeneralFailure('Unexpected error: $e'));
    }
  }

  /// Parses a time string (HH:mm) to TimeOfDay
  TimeOfDay _parseTimeOfDay(String timeStr) {
    final parts = timeStr.split(':');
    return TimeOfDay(
      hour: int.tryParse(parts[0]) ?? 0,
      minute: int.tryParse(parts.length > 1 ? parts[1] : '0') ?? 0,
    );
  }

  /// Converts TimeOfDay to total minutes since midnight
  int _timeOfDayToMinutes(TimeOfDay time) {
    return time.hour * 60 + time.minute;
  }

  /// Formats TimeOfDay as HH:mm string
  String _formatTimeOfDay(TimeOfDay time) {
    return '${time.hour.toString().padLeft(2, '0')}:${time.minute.toString().padLeft(2, '0')}';
  }

  Future<bool> _checkThrottle() async {
    final prefs = await SharedPreferences.getInstance();
    final lastRunStr = prefs.getString(_lastRunKey);
    if (lastRunStr == null) return true;

    final lastRun = DateTime.tryParse(lastRunStr);
    if (lastRun == null) return true;

    final diff = DateTime.now().difference(lastRun);
    return diff > _throttleDuration;
  }

  Future<void> _updateThrottleTimestamp() async {
    final prefs = await SharedPreferences.getInstance();
    await prefs.setString(_lastRunKey, DateTime.now().toIso8601String());
  }
}

