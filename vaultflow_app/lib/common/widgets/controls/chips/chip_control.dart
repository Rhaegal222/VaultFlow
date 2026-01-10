import 'package:flutter/material.dart';
import 'package:vaultflow_app/common/widgets/layouts/constants.dart';

/// Chip behavior variant
enum ChipVariant {
  /// Static, non-clickable info badge (e.g., date/time display)
  info,

  /// Clickable action button (e.g., Sort, Filter, Export)
  action,

  /// Selectable filter with toggle state
  filter,

  /// Input chip with optional avatar and delete button
  input,

  /// Single-select choice chip
  choice,
}

/// Chip visual style
enum ChipStyle {
  /// Border only, transparent/surface background
  outline,

  /// Solid color background
  filled,

  /// Low contrast background (surfaceContainerHighest)
  muted,
}

/// Unified chip component with multiple variants and styles.
///
/// Supports: info badges, action buttons, filter chips, input chips, choice chips.
///
/// Example usage:
/// ```dart
/// // Info badge (static)
/// ChipControl.info(label: '14/12 15:34')
///
/// // Action chip (clickable)
/// ChipControl.action(label: 'Ordina', icon: Icons.sort, onTap: () {})
///
/// // Filter chip (selectable)
/// ChipControl.filter(label: 'Attivi', isSelected: true, onTap: () {})
///
/// // Input chip (with delete)
/// ChipControl.input(label: 'Tag', onDelete: () {})
/// ```
class ChipControl extends StatelessWidget {
  /// Text label displayed in the chip
  final String label;

  /// Optional icon displayed before the label
  final IconData? icon;

  /// Optional avatar widget (for input variant)
  final Widget? avatar;

  /// Custom color for the chip (uses primary if null)
  final Color? color;

  /// Chip behavior variant
  final ChipVariant variant;

  /// Visual style of the chip
  final ChipStyle style;

  /// Tap callback
  final VoidCallback? onTap;

  /// Delete callback (for input variant)
  final VoidCallback? onDelete;

  /// Whether the chip is selected (for filter/choice variant)
  final bool isSelected;

  /// Whether the chip is enabled
  final bool isEnabled;

  /// Custom height (default: 32 for info, 36 for others)
  final double? height;

  const ChipControl({
    super.key,
    required this.label,
    this.icon,
    this.avatar,
    this.color,
    this.variant = ChipVariant.info,
    this.style = ChipStyle.outline,
    this.onTap,
    this.onDelete,
    this.isSelected = false,
    this.isEnabled = true,
    this.height,
  });

  /// Convenience constructor for info badges (static, muted style)
  const ChipControl.info({
    super.key,
    required this.label,
    this.icon,
    this.color,
  })  : variant = ChipVariant.info,
        style = ChipStyle.muted,
        avatar = null,
        onTap = null,
        onDelete = null,
        isSelected = false,
        isEnabled = true,
        height = null;

  /// Convenience constructor for action chips
  const ChipControl.action({
    super.key,
    required this.label,
    required this.onTap,
    this.icon,
    this.color,
    this.style = ChipStyle.outline,
    this.isEnabled = true,
  })  : variant = ChipVariant.action,
        avatar = null,
        onDelete = null,
        isSelected = false,
        height = null;

  /// Convenience constructor for filter chips
  const ChipControl.filter({
    super.key,
    required this.label,
    required this.onTap,
    required this.isSelected,
    this.icon,
    this.color,
    this.isEnabled = true,
  })  : variant = ChipVariant.filter,
        style = isSelected ? ChipStyle.filled : ChipStyle.outline,
        avatar = null,
        onDelete = null,
        height = null;

  /// Convenience constructor for input chips (with optional delete)
  const ChipControl.input({
    super.key,
    required this.label,
    this.avatar,
    this.onDelete,
    this.onTap,
    this.color,
    this.isEnabled = true,
  })  : variant = ChipVariant.input,
        style = ChipStyle.outline,
        icon = null,
        isSelected = false,
        height = null;

  /// Convenience constructor for choice chips (single-select)
  const ChipControl.choice({
    super.key,
    required this.label,
    required this.onTap,
    required this.isSelected,
    this.icon,
    this.color,
    this.isEnabled = true,
  })  : variant = ChipVariant.choice,
        style = isSelected ? ChipStyle.filled : ChipStyle.outline,
        avatar = null,
        onDelete = null,
        height = null;

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final cs = theme.colorScheme;
    final chipColor = color ?? cs.primary;

    // Determine effective style based on variant and selection state
    final effectiveStyle = _getEffectiveStyle();

    // Calculate colors
    final (backgroundColor, foregroundColor, border) =
        _getColors(cs, chipColor, effectiveStyle);

    // Calculate height
    final effectiveHeight =
        height ?? (variant == ChipVariant.info ? 32.0 : 36.0);

    // Build chip content
    final content = _buildContent(context, foregroundColor, cs);

    // Wrap with interaction if needed
    final isInteractive =
        variant != ChipVariant.info && onTap != null && isEnabled;

    Widget chip = AnimatedContainer(
      duration: const Duration(milliseconds: 200),
      curve: Curves.easeInOut,
      height: effectiveHeight,
      decoration: BoxDecoration(
        color: backgroundColor,
        borderRadius: BorderRadius.circular(LayoutConstants.radius16),
        border: border,
        boxShadow:
            ((variant == ChipVariant.filter || variant == ChipVariant.choice) &&
                    isSelected)
                ? [
                    BoxShadow(
                      color: chipColor.withValues(alpha: 0.3),
                      blurRadius: 8,
                      offset: const Offset(0, 2),
                    ),
                  ]
                : null,
      ),
      child: content,
    );

    if (isInteractive) {
      chip = Material(
        color: Colors.transparent,
        child: InkWell(
          onTap: onTap,
          borderRadius: BorderRadius.circular(LayoutConstants.radius16),
          child: chip,
        ),
      );
    }

    return Semantics(
      label: label,
      button: isInteractive,
      selected: isSelected,
      enabled: isEnabled,
      child: chip,
    );
  }

  ChipStyle _getEffectiveStyle() {
    if (variant == ChipVariant.filter || variant == ChipVariant.choice) {
      return isSelected ? ChipStyle.filled : ChipStyle.outline;
    }
    return style;
  }

  (Color, Color, BoxBorder?) _getColors(
    ColorScheme cs,
    Color chipColor,
    ChipStyle effectiveStyle,
  ) {
    switch (effectiveStyle) {
      case ChipStyle.filled:
        return (
          chipColor,
          _getContrastColor(chipColor),
          null,
        );

      case ChipStyle.outline:
        return (
          chipColor.withValues(alpha: 0.1),
          chipColor,
          Border.all(
            color: chipColor.withValues(alpha: 0.3),
            width: 1.5,
          ),
        );

      case ChipStyle.muted:
        return (
          cs.surfaceContainerHighest,
          cs.onSurface,
          null,
        );
    }
  }

  Color _getContrastColor(Color background) {
    final luminance = background.computeLuminance();
    return luminance > 0.5 ? Colors.black87 : Colors.white;
  }

  Widget _buildContent(
      BuildContext context, Color foregroundColor, ColorScheme cs) {
    return Padding(
      padding: EdgeInsets.symmetric(
        horizontal: (icon != null || avatar != null || onDelete != null)
            ? LayoutConstants.spacing8
            : LayoutConstants.spacing16,
        vertical: LayoutConstants.spacing4,
      ),
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          // Avatar (for input variant)
          if (avatar != null) ...[
            SizedBox(
              width: 24,
              height: 24,
              child: ClipOval(child: avatar),
            ),
            const SizedBox(width: LayoutConstants.spacing6),
          ],

          // Icon
          if (icon != null) ...[
            Icon(
              icon,
              size: 18,
              color: foregroundColor,
            ),
            const SizedBox(width: LayoutConstants.spacing6),
          ],

          // Label
          AnimatedDefaultTextStyle(
            duration: const Duration(milliseconds: 200),
            style: TextStyle(
              fontSize: variant == ChipVariant.info ? 12 : 14,
              fontWeight: ((variant == ChipVariant.filter ||
                              variant == ChipVariant.choice) &&
                          isSelected) ||
                      variant == ChipVariant.action
                  ? FontWeight.w600
                  : FontWeight.w500,
              color: foregroundColor,
              height: 1,
            ),
            child: Text(
              label,
              maxLines: 1,
              overflow: TextOverflow.ellipsis,
            ),
          ),

          // Delete button (for input variant)
          if (onDelete != null) ...[
            const SizedBox(width: LayoutConstants.spacing4),
            GestureDetector(
              onTap: isEnabled ? onDelete : null,
              child: Icon(
                Icons.close,
                size: 18,
                color: foregroundColor.withValues(alpha: 0.7),
              ),
            ),
          ],
        ],
      ),
    );
  }
}

