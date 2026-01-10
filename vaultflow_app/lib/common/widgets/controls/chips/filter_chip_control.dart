import 'package:flutter/material.dart';
import 'package:vaultflow_app/common/widgets/controls/base/ui_control.dart';
import 'package:vaultflow_app/common/widgets/controls/chips/chip_control.dart';
import 'package:vaultflow_app/common/widgets/layouts/constants.dart';

/// Immutable filter option with value and visual properties
@immutable
class FilterOption<T> {
  final String label;
  final T value;
  final IconData? icon;
  final Color? color;

  const FilterOption({
    required this.label,
    required this.value,
    this.icon,
    this.color,
  });
}

/// Horizontal scrollable filter chips with selection support.
///
/// Example:
/// ```dart
/// FilterChipControl<String>(
///   options: [
///     FilterOption(label: 'All', value: 'all'),
///     FilterOption(label: 'Active', value: 'active'),
///   ],
///   selectedValue: 'all',
///   onChanged: (value) => setState(() => filter = value),
/// )
/// ```
class FilterChipControl<T> extends UiControl {
  /// List of filter options
  final List<FilterOption<T>> options;

  /// Currently selected value
  final T? selectedValue;

  /// Callback when selection changes
  final ValueChanged<T>? onChanged;

  /// Spacing between chips
  final double spacing;

  const FilterChipControl({
    super.key,
    required this.options,
    this.selectedValue,
    this.onChanged,
    this.spacing = 8.0,
    super.isEnabled = true,
    super.wrapWithDecorator = false,
    super.label,
  });

  @override
  Widget buildCore(BuildContext context) {
    if (options.isEmpty) return const SizedBox.shrink();

    return Column(
      mainAxisSize: MainAxisSize.min,
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        // Optional label above chips
        if (label != null && label!.isNotEmpty) ...[
          Padding(
            padding: const EdgeInsets.only(
              left: LayoutConstants.spacing4,
              bottom: LayoutConstants.spacing8,
            ),
            child: Text(
              label!,
              style: Theme.of(context).textTheme.labelMedium?.copyWith(
                    color: Theme.of(context).colorScheme.onSurfaceVariant,
                    fontWeight: FontWeight.w600,
                  ),
            ),
          ),
        ],

        // Horizontal scrollable chips
        SingleChildScrollView(
          scrollDirection: Axis.horizontal,
          padding:
              const EdgeInsets.symmetric(horizontal: LayoutConstants.spacing4),
          child: Row(
            children: _buildChips(),
          ),
        ),
      ],
    );
  }

  List<Widget> _buildChips() {
    final chips = <Widget>[];

    for (int i = 0; i < options.length; i++) {
      final option = options[i];
      final isSelected = option.value == selectedValue;

      chips.add(
        ChipControl.filter(
          label: option.label,
          icon: option.icon,
          color: option.color,
          isSelected: isSelected,
          onTap: isEnabled && onChanged != null
              ? () => onChanged!(option.value)
              : null,
          isEnabled: isEnabled,
        ),
      );

      // Add spacing between chips (except after last)
      if (i < options.length - 1) {
        chips.add(SizedBox(width: spacing));
      }
    }

    return chips;
  }
}

