// lib/common/widgets/controls/display/filter_icon.dart

import 'package:flutter/material.dart';
import 'package:phosphor_flutter/phosphor_flutter.dart';

/// Helper class for consistent filter icon styling across the app.
///
/// The icon is filled when filters are active, light when not.
/// This excludes sort-only states - sorting doesn't affect the icon.
///
/// Usage:
/// ```dart
/// Icon(FilterIcon.get(hasActiveFilters))
/// ```
class FilterIcon {
  const FilterIcon._();

  /// Returns the appropriate funnel icon based on filter state.
  ///
  /// [hasActiveFilters] should be true when any filter (except sort) is active.
  /// Returns filled style when active, light style when not.
  static IconData get(bool hasActiveFilters) {
    return PhosphorIcons.funnel(
      hasActiveFilters ? PhosphorIconsStyle.fill : PhosphorIconsStyle.light,
    );
  }
}
