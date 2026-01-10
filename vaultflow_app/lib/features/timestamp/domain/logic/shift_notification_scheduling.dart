import 'package:vaultflow_app/features/timestamp/domain/entities/work_schedule.dart';
import 'package:timezone/timezone.dart' as tz;

class ShiftNotificationScheduling {
  /// Calculates the DateTime for shift start reminder (5 minutes before start)
  static DateTime? calculateShiftStartReminderTime(
    WorkSchedule schedule,
    DateTime date,
  ) {
    final reminderTime = _parseTimeAndSubtractMinutes(
      schedule.start,
      date,
      5,
    );

    // Skip if time is in the past
    if (reminderTime != null && reminderTime.isBefore(DateTime.now())) {
      return null;
    }

    return reminderTime;
  }

  /// Calculates the DateTime for shift end reminder (10 minutes AFTER end)
  static DateTime? calculateShiftEndReminderTime(
    WorkSchedule schedule,
    DateTime date,
  ) {
    final reminderTime = _parseTimeAndAddMinutes(
      schedule.end,
      date,
      5,
    );

    // Skip if time is in the past
    if (reminderTime != null && reminderTime.isBefore(DateTime.now())) {
      return null;
    }

    return reminderTime;
  }

  /// Parses "HH:MM" or "HH:MM:SS" string and creates DateTime, then subtracts minutes
  static DateTime? _parseTimeAndSubtractMinutes(
    String timeString,
    DateTime date,
    int minutesToSubtract,
  ) {
    try {
      final parts = timeString.split(':');
      if (parts.length < 2) return null;

      final hour = int.parse(parts[0]);
      final minute = int.parse(parts[1]);

      // Create datetime for the given date and time
      final shiftTime = DateTime(
        date.year,
        date.month,
        date.day,
        hour,
        minute,
      );

      // Subtract minutes
      return shiftTime.subtract(Duration(minutes: minutesToSubtract));
    } catch (e) {
      return null;
    }
  }

  /// Parses "HH:MM" or "HH:MM:SS" string and creates DateTime, then adds minutes
  static DateTime? _parseTimeAndAddMinutes(
    String timeString,
    DateTime date,
    int minutesToAdd,
  ) {
    try {
      final parts = timeString.split(':');
      if (parts.length < 2) return null;

      final hour = int.parse(parts[0]);
      final minute = int.parse(parts[1]);

      // Create datetime for the given date and time
      final shiftTime = DateTime(
        date.year,
        date.month,
        date.day,
        hour,
        minute,
      );

      // Add minutes
      return shiftTime.add(Duration(minutes: minutesToAdd));
    } catch (e) {
      return null;
    }
  }

  /// Calculates the DateTime for shift late reminder (15 minutes AFTER start)
  static DateTime? calculateShiftLateReminderTime(
    WorkSchedule schedule,
    DateTime date,
  ) {
    final reminderTime = _parseTimeAndAddMinutes(
      schedule.start,
      date,
      10,
    );

    // Skip if time is in the past
    if (reminderTime != null && reminderTime.isBefore(DateTime.now())) {
      return null;
    }

    return reminderTime;
  }

  /// Generates deterministic notification ID for shift start reminder
  /// Uses hash of date + schedule times to support multiple shifts per day
  static int getShiftStartNotificationId(DateTime date, WorkSchedule schedule) {
    // Create unique identifier from date and shift times
    final identifier =
        '${date.year}_${date.month}_${date.day}_start_${schedule.start}_${schedule.end}';
    final hash = identifier.hashCode.abs();
    // Map to safe range: 1000-99999 (avoiding conflict with other notification types)
    return 1000 + (hash % 99000);
  }

  /// Generates deterministic notification ID for shift late reminder
  /// Uses hash of date + schedule times to support multiple shifts per day
  static int getShiftLateNotificationId(DateTime date, WorkSchedule schedule) {
    // Create unique identifier from date and shift times
    final identifier =
        '${date.year}_${date.month}_${date.day}_late_${schedule.start}_${schedule.end}';
    final hash = identifier.hashCode.abs();
    // Map to safe range: 200000-299999 (avoiding conflict with start/end reminders)
    return 200000 + (hash % 99000);
  }

  /// Generates deterministic notification ID for shift end reminder
  /// Uses hash of date + schedule times to support multiple shifts per day
  static int getShiftEndNotificationId(DateTime date, WorkSchedule schedule) {
    // Create unique identifier from date and shift times
    final identifier =
        '${date.year}_${date.month}_${date.day}_end_${schedule.start}_${schedule.end}';
    final hash = identifier.hashCode.abs();
    // Map to safe range: 100000-199999 (avoiding conflict with start reminders)
    return 100000 + (hash % 99000);
  }

  /// Converts DateTime to TZDateTime for notification scheduling
  static tz.TZDateTime toTZDateTime(DateTime dateTime) {
    return tz.TZDateTime.from(dateTime, tz.local);
  }
}

