import 'package:flutter/material.dart';
import 'package:vaultflow_app/common/widgets/controls/actions/button_control.dart';
import 'package:vaultflow_app/common/widgets/layouts/constants.dart';

class DetailButtonControl extends ControlButton {
  final String detail;

  const DetailButtonControl({
    super.key,
    required super.label,
    required this.detail,
    super.onPressed,
    super.isEnabled,
    super.isLoading,
    super.height,
    super.variant,
    super.isDestructive,
  });

  @override
  Widget buildCore(BuildContext context) {
    if (isLoading) {
      return super.buildCore(context);
    }

    final theme = Theme.of(context);
    final cs = theme.colorScheme;
    final enabled = isEnabled && onPressed != null;

    // Use similar logic to ControlButton for styling, but focused on Filled for now or adaptable.
    // Since ControlButton logic is inside buildCore and not reusable easily without copy-paste,
    // and this component specifically replaces JoinMeetingButtonControl which was an ElevatedButton:

    final Widget child = Row(
      mainAxisAlignment: MainAxisAlignment.center,
      children: [
        Text(
          label!,
          style: const TextStyle(
            fontSize: 16,
            fontWeight: FontWeight.bold,
          ),
        ),
        const SizedBox(width: 8),
        Container(
          width: 1,
          height: 16,
          color: (variant == ButtonVariant.filled ? cs.onPrimary : cs.primary)
              .withValues(alpha: 0.5),
        ),
        const SizedBox(width: 8),
        Text(
          detail,
          style: const TextStyle(
            fontSize: 14,
            fontWeight: FontWeight.normal,
          ),
        ),
      ],
    );

    // Reuse ControlButton styling logic would be best but it's private/internal to buildCore.
    // I will reimplement the Button container.

    // Copied and adapted from ControlButton to support the specific child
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

