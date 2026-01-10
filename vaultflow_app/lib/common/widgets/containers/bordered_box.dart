import 'package:flutter/material.dart';

/// A primitive visual component that provides a bordered box with a floating label.
///
/// The label intersects the top border, similar to [InputDecorator].
/// This is the base design component used by [StandardSelector] and other widgets
/// that need the bordered-box-with-label design.
///
/// This widget is NOT interactive by itself. Wrap it with [InkWell] or [GestureDetector]
/// for interactivity.
class BorderedBox extends StatelessWidget {
  /// The label text that floats on the top border
  final String label;

  /// Optional icon shown before the label
  final IconData? labelIcon;

  /// Color for the label icon
  final Color? labelIconColor;

  /// Border color (defaults to outlineVariant)
  final Color? borderColor;

  /// Background color (defaults to surfaceContainerLow)
  final Color? backgroundColor;

  /// Border width
  final double borderWidth;

  /// Border radius
  final double borderRadius;

  /// Content padding inside the box
  final EdgeInsetsGeometry contentPadding;

  /// The child widget to display inside the box
  final Widget child;

  /// Whether the box is properly filled (controls label floating behavior)
  final bool hasContent;

  /// Whether the box is in a "selected" state (highlighted border)
  final bool isHighlighted;

  /// Optional trailing widget (shown on the right side of the label area)
  final Widget? trailing;

  /// Padding for the label icon
  final EdgeInsetsGeometry labelIconPadding;

  /// Size of the label icon
  final double labelIconSize;

  const BorderedBox({
    super.key,
    required this.label,
    this.labelIcon,
    this.labelIconColor,
    this.borderColor,
    this.backgroundColor,
    this.borderWidth = 1,
    this.borderRadius = 12,
    this.contentPadding =
        const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
    required this.child,
    this.isHighlighted = false,
    this.trailing,
    this.hasContent = true,
    this.labelIconPadding = const EdgeInsets.all(12),
    this.labelIconSize = 24.0,
  });

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final cs = theme.colorScheme;

    final effectiveBorderColor =
        borderColor ?? cs.outlineVariant.withValues(alpha: 0.5);
    final effectiveBackgroundColor = backgroundColor ?? cs.surfaceContainerLow;
    final effectiveIconColor = labelIconColor ?? cs.primary;
    final r = BorderRadius.circular(borderRadius);

    return InputDecorator(
      textAlign: TextAlign.start,
      textAlignVertical: TextAlignVertical.center,
      isFocused: false,
      isEmpty: !hasContent,
      decoration: InputDecoration(
        labelText: label,
        prefixIcon: labelIcon != null
            ? Padding(
                padding: labelIconPadding,
                child: Icon(labelIcon,
                    color: effectiveIconColor, size: labelIconSize),
              )
            : null,
        suffixIcon: trailing,
        filled: true,
        fillColor: isHighlighted
            ? effectiveBorderColor.withValues(alpha: 0.15)
            : effectiveBackgroundColor,
        contentPadding: contentPadding,
        border: OutlineInputBorder(
          borderRadius: r,
          borderSide: BorderSide(
            color: effectiveBorderColor,
            width: isHighlighted ? 2 : borderWidth,
          ),
        ),
        enabledBorder: OutlineInputBorder(
          borderRadius: r,
          borderSide: BorderSide(
            color: effectiveBorderColor,
            width: isHighlighted ? 2 : borderWidth,
          ),
        ),
        floatingLabelStyle: TextStyle(
            color: cs.onSurfaceVariant,
            fontWeight: FontWeight.w600,
            fontSize: 18),
        labelStyle: TextStyle(
          color: cs.onSurface,
          fontWeight: FontWeight.normal,
          fontSize: 16,
        ),
      ),
      child: child,
    );
  }
}
