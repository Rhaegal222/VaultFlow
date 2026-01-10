import 'package:intl/intl.dart';
import 'package:vaultflow_app/features/permissions/domain/entities/permission.dart';
import 'package:vaultflow_app/features/permissions/domain/enums/permission_sort.dart';

/// Helper to group permissions by month while respecting sort order
class PermissionGrouping {
  /// Groups permissions by month (MMMM yyyy format, e.g., "Novembre 2025")
  /// Returns a LinkedHashMap to preserve insertion order
  static Map<String, List<Permission>> groupByMonth(
    List<Permission> permissions,
    PermissionSort sort,
  ) {
    if (permissions.isEmpty) return {};

    // Group by month key
    final groups = <String, List<Permission>>{};
    for (final permission in permissions) {
      final date = permission.activityStartDate;
      if (date == null) continue;

      final monthKey = _formatMonthKey(date);
      groups.putIfAbsent(monthKey, () => []).add(permission);
    }

    // Sort groups by month
    final sortedKeys = groups.keys.toList();
    sortedKeys.sort((a, b) {
      final dateA = _parseMonthKey(a);
      final dateB = _parseMonthKey(b);

      // Sort based on sort order
      if (sort == PermissionSort.oldest) {
        return dateA.compareTo(dateB); // Ascending
      } else {
        return dateB.compareTo(dateA); // Descending (newest first)
      }
    });

    // Return sorted map
    final sortedGroups = <String, List<Permission>>{};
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

