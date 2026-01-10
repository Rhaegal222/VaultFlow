import 'package:flutter/material.dart';
import 'package:vaultflow_app/common/widgets/common_widgets.dart';
import 'package:vaultflow_app/common/widgets/containers/bordered_box.dart';

/// A clickable selector widget that uses [BorderedBox] for visual design.
///
/// This is the interactive version of [BorderedBox]. Use this when you need
/// a bordered box that can be tapped to trigger an action (e.g., opening a picker).
class StandardSelector extends StatelessWidget {
  final String label;
  final String? value;
  final String? subtitle;
  final IconData icon;
  final Color? color;
  final bool isSelected;
  final VoidCallback onTap;
  final Widget? trailing;

  const StandardSelector({
    super.key,
    required this.label,
    this.value,
    this.subtitle,
    required this.icon,
    this.color,
    required this.isSelected,
    required this.onTap,
    this.trailing,
  });

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final cs = theme.colorScheme;
    final r = BorderRadius.circular(12);

    // Default to primary color if not specified
    final effectiveColor = color ?? cs.primary;

    // If value is present, we are in "Input Mode" (selected date).
    // We hide the icon and show the value in a larger font.
    final showValue = value != null;

    // Build the child content for BorderedBox
    Widget? childContent;
    if (showValue) {
      childContent = Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        mainAxisAlignment: MainAxisAlignment.center,
        mainAxisSize: MainAxisSize.min,
        spacing: 2,
        children: [
          Text(
            value!,
            style: theme.textTheme.titleMedium?.copyWith(
              fontWeight: FontWeight.w600,
              color: cs.onSurface,
              fontSize: 16,
            ),
          ),
          if (subtitle != null)
            Text(
              subtitle!,
              style: theme.textTheme.bodySmall
                  ?.copyWith(color: cs.onSurfaceVariant, fontSize: 14),
            ),
        ],
      );
    }

    // Build trailing widget
    Widget? effectiveTrailing = trailing;
    if (effectiveTrailing == null && isSelected && !showValue) {
      effectiveTrailing = Padding(
        padding: const EdgeInsets.all(12),
        child: Icon(Icons.check_circle, color: effectiveColor, size: 20),
      );
    }

    return InkWell(
      onTap: onTap,
      borderRadius: r,
      child: BorderedBox(
        label: label,
        labelIcon: showValue ? null : icon,
        labelIconColor: effectiveColor,
        borderColor: isSelected
            ? effectiveColor
            : cs.outlineVariant.withValues(alpha: 0.5),
        backgroundColor: isSelected
            ? effectiveColor.withValues(alpha: 0.15)
            : cs.surfaceContainerLow,
        borderWidth: isSelected ? 2 : 1,
        isHighlighted: isSelected,
        trailing: effectiveTrailing,
        contentPadding: const EdgeInsets.symmetric(horizontal: 16, vertical: 8),
        hasContent: showValue,
        child: childContent ?? const SizedBox.shrink(),
      ),
    );
  }
}

