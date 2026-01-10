import 'package:flutter/material.dart';
import 'package:vaultflow_app/common/widgets/layouts/constants.dart';
import 'package:vaultflow_app/common/widgets/theme/decorators/extensions/dynamic_decorator_extensions.dart'; // Assuming this path

/// Extension to apply standard control decorations.
extension ControlDecoration on Widget {
  /// Wraps the control in a decorator or a default container.
  Widget applyControlWrapper({
    required BuildContext context,
    required bool wrapWithDecorator,
  }) {
    if (wrapWithDecorator) {
      // Uses the existing decorator from the original implementation.
      return Container(child: this).applyCurrentDecorator(context);
    }

    final theme = Theme.of(context);
    final cs = theme.colorScheme;
    return Container(
      decoration: BoxDecoration(
        color: cs.surface,
        borderRadius: BorderRadius.circular(LayoutConstants.kCardRadius),
        border: Border.all(
          color: cs.outlineVariant.withValues(alpha: 0.5),
        ),
      ),
      child: ClipRRect(
        borderRadius: BorderRadius.circular(LayoutConstants.radius16),
        child: this,
      ),
    );
  }
}

/// A widget that renders the small pill-style badge on a control.
class ControlPill extends StatelessWidget {
  final String text;
  final Color? color;

  const ControlPill({super.key, required this.text, this.color});

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final cs = theme.colorScheme;
    final effectivePillColor = color ?? cs.primary;

    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
      decoration: BoxDecoration(
        color: effectivePillColor.withValues(alpha: 0.1),
        borderRadius: BorderRadius.circular(LayoutConstants.radius16),
        border: Border.all(
          color: effectivePillColor.withValues(alpha: 0.4),
          width: 1,
        ),
      ),
      child: Text(
        text.toUpperCase(),
        style: TextStyle(
          color: effectivePillColor,
          fontWeight: FontWeight.w600,
          letterSpacing: 0.5,
          fontSize: 10,
        ),
      ),
    );
  }
}

