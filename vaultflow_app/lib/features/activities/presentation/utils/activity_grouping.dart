import 'package:intl/intl.dart';
import 'package:vaultflow_app/features/activities/domain/entities/activity.dart';
import 'package:vaultflow_app/features/activities/domain/enums/activity_sort.dart';

/// Helper to group activities by month
class ActivityGrouping {
  /// Groups activities by month (MMMM yyyy format, e.g., "Novembre 2025")
  /// Returns a LinkedHashMap to preserve insertion order
  static Map<String, List<Activity>> groupByMonth(
    List<Activity> activities,
    ActivitySort sort,
  ) {
    if (activities.isEmpty) return {};

    // Sort activities based on sort order
    final sortedActivities = List<Activity>.from(activities);
    sortedActivities.sort((a, b) {
      final dateA = a.planning?.start ?? DateTime(0);
      final dateB = b.planning?.start ?? DateTime(0);

      if (sort == ActivitySort.oldest) {
        return dateA.compareTo(dateB);
      } else {
        return dateB.compareTo(dateA);
      }
    });

    // Group by month key
    final groups = <String, List<Activity>>{};
    for (final activity in sortedActivities) {
      final date = activity.planning?.start;
      if (date == null) continue;

      final monthKey = _formatMonthKey(date);
      groups.putIfAbsent(monthKey, () => []).add(activity);
    }

    // Sort groups by month
    final sortedKeys = groups.keys.toList();
    sortedKeys.sort((a, b) {
      final dateA = _parseMonthKey(a);
      final dateB = _parseMonthKey(b);

      if (sort == ActivitySort.oldest) {
        return dateA.compareTo(dateB);
      } else {
        return dateB.compareTo(dateA);
      }
    });

    // Return sorted map
    final sortedGroups = <String, List<Activity>>{};
    for (final key in sortedKeys) {
      sortedGroups[key] = groups[key]!;
    }

    return sortedGroups;
  }

  /// Formats a DateTime into a month key (e.g., "Novembre 2025")
  static String _formatMonthKey(DateTime date) {
    final formatted = DateFormat('MMMM yyyy', 'it').format(date);
    // Capitalize first letter
    return formatted[0].toUpperCase() + formatted.substring(1);
  }

  /// Parses a month key back to DateTime (first day of that month)
  static DateTime _parseMonthKey(String key) {
    try {
      return DateFormat('MMMM yyyy', 'it').parse(key);
    } catch (e) {
      // Fallback: return epoch if parsing fails
      return DateTime(1970);
    }
  }
}

