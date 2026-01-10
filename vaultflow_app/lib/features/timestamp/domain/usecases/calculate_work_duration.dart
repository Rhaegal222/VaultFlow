/// Use case to calculate work duration between two timestamps.
///
/// Calculates the duration in minutes, applying business rules such as
/// minimum duration requirements.
class CalculateWorkDuration {
  /// Minimum duration in minutes for a valid timestamp
  static const int minimumDurationMinutes = 15;

  /// Calculate duration in minutes between start and end times.
  ///
  /// Returns the duration in minutes, or 0 if invalid.
  int call({
    required DateTime start,
    required DateTime end,
  }) {
    if (end.isBefore(start)) {
      return 0;
    }

    final duration = end.difference(start);
    return duration.inMinutes;
  }

  /// Check if the duration meets the minimum requirement.
  bool meetsMinimumDuration({
    required DateTime start,
    required DateTime end,
  }) {
    final minutes = call(start: start, end: end);
    return minutes >= minimumDurationMinutes;
  }
}
