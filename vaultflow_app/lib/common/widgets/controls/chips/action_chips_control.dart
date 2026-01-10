import 'package:flutter/material.dart';
import 'package:vaultflow_app/common/widgets/controls/base/ui_control.dart';
import 'package:vaultflow_app/common/widgets/controls/chips/chip_control.dart';
import 'package:vaultflow_app/common/widgets/layouts/constants.dart';

/// Immutable action chip configuration
@immutable
class ActionChipConfig {
  final String label;
  final IconData icon;
  final Color? color;
  final VoidCallback onTap;

  const ActionChipConfig({
    required this.label,
    required this.icon,
    required this.onTap,
    this.color,
  });
}

/// Horizontal scrollable action chips bar.
///
/// Example:
/// ```dart
/// ActionChipsControl(
///   actions: [
///     ActionChipConfig(
///       label: 'Ordina',
///       icon: Icons.sort,
///       onTap: () => showSortSheet(),
///     ),
///   ],
/// )
/// ```
class ActionChipsControl extends UiControl {
  /// List of action chips
  final List<ActionChipConfig> actions;

  /// Spacing between chips
  final double spacing;

  /// Whether to use filled or outlined style
  final bool filled;

  const ActionChipsControl({
    super.key,
    required this.actions,
    this.spacing = 8.0,
    this.filled = false,
    super.isEnabled = true,
    super.wrapWithDecorator = false,
    super.label,
  });

  @override
  Widget buildCore(BuildContext context) {
    if (actions.isEmpty) return const SizedBox.shrink();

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

        // Horizontal scrollable action chips
        SingleChildScrollView(
          scrollDirection: Axis.horizontal,
          padding:
              const EdgeInsets.symmetric(horizontal: LayoutConstants.spacing4),
          child: Row(
            children: _buildActionChips(),
          ),
        ),
      ],
    );
  }

  List<Widget> _buildActionChips() {
    final chips = <Widget>[];

    for (int i = 0; i < actions.length; i++) {
      final action = actions[i];
      chips.add(
        ChipControl.action(
          label: action.label,
          icon: action.icon,
          color: action.color,
          style: filled ? ChipStyle.filled : ChipStyle.outline,
          onTap: isEnabled ? action.onTap : null,
          isEnabled: isEnabled,
        ),
      );

      // Add spacing between chips (except after last)
      if (i < actions.length - 1) {
        chips.add(SizedBox(width: spacing));
      }
    }

    return chips;
  }
}

// Alias for compatibility
typedef ActionChipControl = ActionChipConfig;

