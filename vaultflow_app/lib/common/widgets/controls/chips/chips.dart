/// Unified Chip Components Package
///
/// Provides consistent chip components following Material 3 guidelines.
///
/// **Core Components:**
/// - [ChipControl] - Base chip widget with variants (info, action, filter, input, choice)
/// - [ChipGroupControl] - Scrollable or wrapping group of chips
/// - [FilterChipControl] - Filter chips with selection support
/// - [ActionChipsControl] - Action button chips
///
/// **Config Classes:**
/// - [ActionChipConfig] / [ActionChipControl] - Configuration for action chips
/// - [FilterOption] - Configuration for filter options
/// - [FilterChipOption] - Alternative name for FilterOption
/// - [InputChipConfig] - Configuration for input chips
///
/// Example usage:
/// ```dart
/// // Single chip
/// ChipControl.info(label: '14/12')
/// ChipControl.action(label: 'Sort', icon: Icons.sort, onTap: () {})
///
/// // Filter chips
/// FilterChipControl<String>(
///   options: [FilterOption(label: 'All', value: 'all')],
///   selectedValue: 'all',
///   onChanged: (v) {},
/// )
/// ```
library;

export 'chip_control.dart';
export 'chip_group_control.dart';
export 'chip_config.dart';
export 'filter_chip_control.dart';
export 'action_chips_control.dart';
