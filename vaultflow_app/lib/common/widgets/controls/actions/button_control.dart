import 'package:flutter/material.dart';
import 'package:vaultflow_app/common/widgets/layouts/constants.dart';
import 'package:vaultflow_app/common/widgets/controls/base/ui_control.dart';
import 'package:vaultflow_app/common/widgets/theme/colors/vaultflow_colors.dart';

enum ButtonVariant { filled, outlined, link }

class ControlButton extends UiControl {
  final VoidCallback? onPressed;
  final IconData? icon;
  final ButtonVariant variant;
  final bool isLoading;
  final double height;

  const ControlButton({
    super.key,
    required super.label,
    this.onPressed,
    this.icon,
    this.variant = ButtonVariant.filled,
    this.isLoading = false,
    this.height = 56.0,
    super.isEnabled,
    super.isDestructive,
    super.size,
  }) : super(wrapWithDecorator: false);

  @override
  Widget buildCore(BuildContext context) {
    final enabled = isEnabled && onPressed != null && !isLoading;

    // Determine base colors using VaultFlow tokens
    final primaryColor = isDestructive
        ? VaultFlowColors.danger(context)
        : VaultFlowColors.primary(context);

    final effectiveTextColor = !enabled
        ? VaultFlowColors.textMuted(context).withValues(alpha: 0.5)
        : (variant == ButtonVariant.filled ? Colors.white : primaryColor);

    Widget child;
    if (isLoading) {
      child = SizedBox(
        width: 24,
        height: 24,
        child: CircularProgressIndicator(
          strokeWidth: 2.5,
          valueColor: AlwaysStoppedAnimation<Color>(effectiveTextColor),
        ),
      );
    } else {
      child = Row(
        mainAxisAlignment: MainAxisAlignment.center,
        children: [
          if (icon != null) ...[
            Icon(icon, size: 20, color: effectiveTextColor),
            const SizedBox(width: LayoutConstants.spacing8),
          ],
          Text(
            label!,
            style: TextStyle(
              color: effectiveTextColor,
              fontSize: 16,
              fontWeight: FontWeight.w600,
            ),
          ),
        ],
      );
    }

    // Common shape for all buttons (rounded-xl / 12px)
    final shape = RoundedRectangleBorder(
      borderRadius: BorderRadius.circular(LayoutConstants.radius12),
    );

    switch (variant) {
      case ButtonVariant.filled:
        return Container(
          decoration: enabled
              ? BoxDecoration(
                  borderRadius: BorderRadius.circular(LayoutConstants.radius12),
                  boxShadow: LayoutConstants.shadowSm,
                )
              : null,
          child: SizedBox(
            width: double.infinity,
            height: height,
            child: ElevatedButton(
              onPressed: enabled ? onPressed : null,
              style: ElevatedButton.styleFrom(
                backgroundColor: primaryColor,
                foregroundColor: Colors.white,
                shape: shape,
                elevation: 0, // We use custom shadow
                minimumSize: Size.fromHeight(height),
                padding: EdgeInsets.zero,
              ).copyWith(
                backgroundColor: WidgetStateProperty.resolveWith((states) =>
                    states.contains(WidgetState.disabled)
                        ? VaultFlowColors.slate200
                        : primaryColor),
                foregroundColor: WidgetStateProperty.resolveWith((states) =>
                    states.contains(WidgetState.disabled)
                        ? VaultFlowColors.textMuted(context)
                        : Colors.white),
              ),
              child: child,
            ),
          ),
        );

      case ButtonVariant.outlined:
        return SizedBox(
          width: double.infinity,
          height: height,
          child: OutlinedButton(
            onPressed: enabled ? onPressed : null,
            style: OutlinedButton.styleFrom(
              foregroundColor: primaryColor,
              side: BorderSide(
                color: enabled ? primaryColor : VaultFlowColors.border(context),
                width: LayoutConstants.borderWidth,
              ),
              shape: shape,
              minimumSize: Size.fromHeight(height),
              padding: EdgeInsets.zero,
            ),
            child: child,
          ),
        );

      case ButtonVariant.link:
        return TextButton(
          onPressed: enabled ? onPressed : null,
          style: TextButton.styleFrom(
            foregroundColor: primaryColor,
            shape: shape,
            minimumSize: Size.fromHeight(height),
            padding: EdgeInsets.zero,
          ),
          child: child,
        );
    }
  }
}
