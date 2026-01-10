import 'package:vaultflow_app/features/profile/domain/entities/navigation_bar_style.dart';

/// Extension providing JSON serialization for NavigationBarStyle enum.
/// Maps enum values to/from string representations for storage.
extension NavigationBarStyleModel on NavigationBarStyle {
  /// Converts this style to a JSON-serializable string
  String toJson() => name;

  /// Creates a NavigationBarStyle from a JSON string.
  /// Returns the default (rounded) style if the string doesn't match any value.
  static NavigationBarStyle fromJson(String json) {
    return NavigationBarStyle.values.firstWhere(
      (e) => e.name == json,
      orElse: () => NavigationBarStyle.rounded,
    );
  }
}

