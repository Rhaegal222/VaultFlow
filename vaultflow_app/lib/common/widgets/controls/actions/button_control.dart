import 'package:flutter/material.dart';
import 'package:vaultflow_app/common/widgets/layouts/constants.dart';
import 'package:vaultflow_app/common/widgets/controls/base/ui_control.dart';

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
    final theme = Theme.of(context);
    final cs = theme.colorScheme;
    final enabled = isEnabled && onPressed != null && !isLoading;
    final Color effectiveColor = !enabled
        ? cs.onSurface.withValues(alpha: 0.4)
        : (variant == ButtonVariant.filled ? cs.onPrimary : cs.primary);
    Widget child;
    if (isLoading) {
      child = SizedBox(
        width: 24,
        height: 24,
        child: CircularProgressIndicator(
          strokeWidth: 2.5,
          valueColor: AlwaysStoppedAnimation<Color>(
            effectiveColor,
          ),
        ),
      );
    } else {
      child = Row(
        mainAxisAlignment: MainAxisAlignment.center,
        children: [
          if (icon != null) ...[
            Icon(icon, size: 20, color: effectiveColor),
            const SizedBox(width: LayoutConstants.spacing8),
          ],
          Text(
            label!,
            style: TextStyle(
              color: effectiveColor,
              fontSize: 16,
              fontWeight: variant == ButtonVariant.link
                  ? FontWeight.w500
                  : FontWeight.w600,
            ),
          ),
        ],
      );
    }

    switch (variant) {
      case ButtonVariant.filled:
        return SizedBox(
          width: double.infinity,
          height: height,
          child: ElevatedButton(
            onPressed: enabled ? onPressed : null,
            style: ElevatedButton.styleFrom(
              backgroundColor: isDestructive ? cs.error : cs.primary,
              foregroundColor: isDestructive ? cs.onError : cs.onPrimary,
              shape: RoundedRectangleBorder(
                borderRadius: BorderRadius.circular(LayoutConstants.radius16),
              ),
              minimumSize: Size.fromHeight(height),
              padding: EdgeInsets.zero,
            ).copyWith(
              backgroundColor: WidgetStateProperty.resolveWith((states) =>
                  states.contains(WidgetState.disabled)
                      ? cs.surfaceContainerHigh
                      : (isDestructive ? cs.error : cs.primary)),
              foregroundColor: WidgetStateProperty.resolveWith((states) =>
                  states.contains(WidgetState.disabled)
                      ? cs.onSurface.withValues(alpha: .38)
                      : (isDestructive ? cs.onError : cs.onPrimary)),
            ),
            child: child,
          ),
        );

      case ButtonVariant.outlined:
        return SizedBox(
          width: double.infinity,
          height: height,
          child: OutlinedButton(
            onPressed: enabled ? onPressed : null,
            style: OutlinedButton.styleFrom(
              foregroundColor: isDestructive ? cs.error : cs.primary,
              side: BorderSide(
                color: isDestructive ? cs.error : cs.primary,
                width: LayoutConstants.borderWidth,
              ),
              shape: RoundedRectangleBorder(
                borderRadius: BorderRadius.circular(LayoutConstants.radius16),
              ),
              minimumSize: Size.fromHeight(height),
              padding: EdgeInsets.zero,
            ).copyWith(
              foregroundColor: WidgetStateProperty.resolveWith((states) =>
                  states.contains(WidgetState.disabled)
                      ? cs.onSurface.withValues(alpha: 0.38)
                      : (isDestructive ? cs.error : cs.primary)),
              side: WidgetStateProperty.resolveWith<BorderSide?>(
                  (states) => states.contains(WidgetState.disabled)
                      ? BorderSide(
                          color: cs.onSurface.withValues(alpha: 0.12),
                          width: LayoutConstants.borderWidth,
                        )
                      : BorderSide(
                          color: isDestructive ? cs.error : cs.primary,
                          width: LayoutConstants.borderWidth,
                        )),
            ),
            child: child,
          ),
        );

      case ButtonVariant.link:
        return TextButton(
          onPressed: enabled ? onPressed : null,
          style: TextButton.styleFrom(
            foregroundColor: isDestructive ? cs.error : cs.primary,
            shape: RoundedRectangleBorder(
              borderRadius: BorderRadius.circular(LayoutConstants.radius16),
            ),
            minimumSize: Size.fromHeight(height),
            padding: EdgeInsets.zero,
          ).copyWith(
            foregroundColor: WidgetStateProperty.resolveWith((states) =>
                states.contains(WidgetState.disabled)
                    ? cs.onSurface.withValues(alpha: 0.38)
                    : (isDestructive ? cs.error : cs.primary)),
          ),
          child: child,
        );
    }
  }
}

