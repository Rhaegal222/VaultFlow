import 'package:flutter/material.dart';
import 'package:phosphor_flutter/phosphor_flutter.dart';
import 'package:vaultflow_app/common/widgets/controls/base/ui_control.dart';

/// CardControl - Base component for card widgets
///
/// Provides consistent structure for cards with:
/// - Status strip on left edge (optional)
/// - Top chip slots (left and right corners)
/// - Rounded corners (24px)
/// - Standard padding (12px)
/// - Optional chevron footer
///
/// Extends [UiControl] for permission handling and sizing.
class CardControl extends UiControl {
  /// Color for the status strip on the left edge
  final Color? statusColor;

  /// Tap handler for the card
  final VoidCallback? onTap;

  /// Chip displayed in top-left corner (e.g., status label)
  final Widget? topLeftChip;

  /// Chip displayed in top-right corner (e.g., date badge)
  final Widget? topRightChip;

  /// Header widget (title, badges, etc.)
  final Widget? header;

  /// List of section widgets (label/value rows, etc.)
  final List<Widget> sections;

  /// Footer widget (avatars, actions, etc.)
  final Widget? footer;

  /// Whether to show the chevron icon in footer
  final bool showChevron;

  /// Border radius for the card
  final double borderRadius;

  /// Width of the status strip
  final double statusStripWidth;

  /// Content padding
  final EdgeInsetsGeometry contentPadding;

  const CardControl({
    super.key,
    this.statusColor,
    this.onTap,
    this.topLeftChip,
    this.topRightChip,
    this.header,
    this.sections = const [],
    this.footer,
    this.showChevron = true,
    this.borderRadius = 24,
    this.statusStripWidth = 5,
    this.contentPadding = const EdgeInsets.all(12),
    super.isEnabled,
    super.requiredPermissions,
    super.accessPolicy,
  }) : super(wrapWithDecorator: true);

  @override
  Widget buildCore(BuildContext context) {
    final theme = Theme.of(context);
    final cs = theme.colorScheme;

    return Material(
      color: Colors.transparent,
      child: InkWell(
        onTap: isEnabled ? onTap : null,
        borderRadius: BorderRadius.circular(borderRadius),
        child: Container(
          decoration: BoxDecoration(
            color: cs.surfaceContainerLowest,
            borderRadius: BorderRadius.circular(borderRadius),
          ),
          child: IntrinsicHeight(
            child: Row(
              children: [
                // Status Strip (left edge)
                if (statusColor != null)
                  Container(
                    width: statusStripWidth,
                    decoration: BoxDecoration(
                      color: statusColor,
                      borderRadius: BorderRadius.only(
                        topLeft: Radius.circular(borderRadius),
                        bottomLeft: Radius.circular(borderRadius),
                      ),
                    ),
                  ),
                // Content
                Expanded(
                  child: Padding(
                    padding: contentPadding,
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        // Top chips row
                        if (topLeftChip != null || topRightChip != null)
                          Padding(
                            padding: const EdgeInsets.only(bottom: 8),
                            child: Row(
                              mainAxisAlignment: MainAxisAlignment.spaceBetween,
                              children: [
                                topLeftChip ?? const SizedBox.shrink(),
                                topRightChip ?? const SizedBox.shrink(),
                              ],
                            ),
                          ),

                        // Header
                        if (header != null) header!,

                        // Sections
                        ...sections,

                        // Footer
                        if (footer != null || showChevron)
                          _buildFooter(context, cs),
                      ],
                    ),
                  ),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }

  Widget _buildFooter(BuildContext context, ColorScheme cs) {
    if (footer != null) {
      return Row(
        children: [
          Expanded(child: footer!),
          if (showChevron) _buildChevron(cs),
        ],
      );
    }

    // Just chevron
    return Row(
      mainAxisAlignment: MainAxisAlignment.end,
      children: [
        _buildChevron(cs),
      ],
    );
  }

  Widget _buildChevron(ColorScheme cs) {
    return Icon(
      PhosphorIcons.caretRight(PhosphorIconsStyle.bold),
      size: 20,
      color: cs.onSurfaceVariant.withValues(alpha: 0.6),
    );
  }
}

/// Helper widget for label-value rows inside cards
class CardLabelValue extends StatelessWidget {
  final String label;
  final String value;
  final int maxLines;

  const CardLabelValue({
    super.key,
    required this.label,
    required this.value,
    this.maxLines = 1,
  });

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final cs = theme.colorScheme;
    final tt = theme.textTheme;

    return Row(
      crossAxisAlignment: CrossAxisAlignment.baseline,
      textBaseline: TextBaseline.alphabetic,
      children: [
        Text(
          '$label: ',
          style: tt.labelMedium?.copyWith(
            color: cs.onSurfaceVariant,
            fontWeight: FontWeight.w500,
          ),
        ),
        Expanded(
          child: Text(
            value,
            style: tt.bodyMedium?.copyWith(
              color: cs.onSurface,
              fontWeight: FontWeight.w600,
            ),
            maxLines: maxLines,
            overflow: TextOverflow.ellipsis,
          ),
        ),
      ],
    );
  }
}

