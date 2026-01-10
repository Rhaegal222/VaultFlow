import 'package:flutter/material.dart';
import 'package:vaultflow_app/common/widgets/layouts/constants.dart';
import 'package:vaultflow_app/common/widgets/theme/colors/vaultflow_colors.dart';

/// VaultFlowCard - Standard card component for the design system.
///
/// Features:
/// - Rounded-2xl (16px) corners
/// - Subtle shadows (consistent with VaultFlow web)
/// - Adaptive background color (White/Slate900)
/// - Optional header, footer, and status strip
/// - Interactive states (onTap)
class VaultFlowCard extends StatelessWidget {
  final Widget child;
  final VoidCallback? onTap;
  final Color? backgroundColor;
  final EdgeInsetsGeometry padding;
  final Widget? header;
  final Widget? footer;
  final bool showShadow;
  final Color? borderColor;

  const VaultFlowCard({
    super.key,
    required this.child,
    this.onTap,
    this.backgroundColor,
    this.padding = const EdgeInsets.all(LayoutConstants.kCardPadding),
    this.header,
    this.footer,
    this.showShadow = true,
    this.borderColor,
  });

  @override
  Widget build(BuildContext context) {
    // Determine effective background color
    final effectiveBgColor =
        backgroundColor ?? VaultFlowColors.cardBackground(context);

    // Determine border
    final effectiveBorderColor = borderColor ?? VaultFlowColors.border(context);

    return Container(
      decoration: BoxDecoration(
        color: effectiveBgColor,
        borderRadius: BorderRadius.circular(LayoutConstants.radius16),
        border: Border.all(
          color: effectiveBorderColor,
          width: 1.0,
        ),
        boxShadow: showShadow ? LayoutConstants.shadowSm : null,
      ),
      child: Material(
        color: Colors.transparent,
        child: InkWell(
          onTap: onTap,
          borderRadius: BorderRadius.circular(LayoutConstants.radius16),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              // Header
              if (header != null) ...[
                Padding(
                  padding: const EdgeInsets.all(LayoutConstants.kCardPadding),
                  child: header,
                ),
                Divider(height: 1, color: effectiveBorderColor),
              ],

              // Body content
              Padding(
                padding: padding,
                child: child,
              ),

              // Footer
              if (footer != null) ...[
                Divider(height: 1, color: effectiveBorderColor),
                Padding(
                  padding: const EdgeInsets.symmetric(
                    horizontal: LayoutConstants.kCardPadding,
                    vertical: LayoutConstants.spacing12,
                  ),
                  child: footer,
                ),
              ],
            ],
          ),
        ),
      ),
    );
  }
}
