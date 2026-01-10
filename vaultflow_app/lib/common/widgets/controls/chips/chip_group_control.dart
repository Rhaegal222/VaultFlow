import 'package:flutter/material.dart';
import 'package:vaultflow_app/common/widgets/controls/base/ui_control.dart';
import 'package:vaultflow_app/common/widgets/controls/chips/chip_control.dart';
import 'package:vaultflow_app/common/widgets/layouts/constants.dart';

/// Horizontal (or vertical) scrollable group of chips.
///
/// Example:
/// ```dart
/// ChipGroupControl(
///   chips: [
///     ChipControl.action(label: 'Sort', icon: Icons.sort, onTap: () {}),
///     ChipControl.action(label: 'Filter', icon: Icons.filter, onTap: () {}),
///   ],
/// )
/// ```
class ChipGroupControl extends UiControl {
  /// List of chips to display
  final List<ChipControl> chips;

  /// Spacing between chips
  final double spacing;

  /// Scroll direction
  final Axis direction;

  /// Padding around the chip list
  final EdgeInsetsGeometry? padding;

  /// Whether to wrap chips instead of scrolling
  final bool wrap;

  const ChipGroupControl({
    super.key,
    required this.chips,
    this.spacing = 8.0,
    this.direction = Axis.horizontal,
    this.padding,
    this.wrap = false,
    super.label,
    super.isEnabled = true,
    super.wrapWithDecorator = false,
  });

  @override
  Widget buildCore(BuildContext context) {
    if (chips.isEmpty) return const SizedBox.shrink();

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

        // Chip list
        if (wrap)
          Wrap(
            spacing: spacing,
            runSpacing: spacing,
            children: chips,
          )
        else
          SingleChildScrollView(
            scrollDirection: direction,
            padding: padding ??
                const EdgeInsets.symmetric(
                    horizontal: LayoutConstants.spacing4),
            child: direction == Axis.horizontal
                ? Row(children: _buildChipsWithSpacing())
                : Column(children: _buildChipsWithSpacing()),
          ),
      ],
    );
  }

  List<Widget> _buildChipsWithSpacing() {
    final result = <Widget>[];

    for (int i = 0; i < chips.length; i++) {
      result.add(chips[i]);

      // Add spacing between chips (except after last)
      if (i < chips.length - 1) {
        result.add(
          direction == Axis.horizontal
              ? SizedBox(width: spacing)
              : SizedBox(height: spacing),
        );
      }
    }

    return result;
  }
}

