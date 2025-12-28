// effects/clay_effect.dart
import 'package:flutter/material.dart';

class ClayEffect extends StatelessWidget {
  final Widget child;
  final double intensity;
  final Color? backgroundColor;
  final Color? shadowColor;
  final double borderRadius;
  final double borderWidth;

  const ClayEffect({
    super.key,
    required this.child,
    this.intensity = 0.2,
    this.backgroundColor,
    this.shadowColor,
    this.borderRadius = 24.0,
    this.borderWidth = 1.0,
  });

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);

    final baseColor = backgroundColor ?? theme.colorScheme.surface;
    final shadow = shadowColor ?? theme.colorScheme.shadow;

    return DecoratedBox(
      decoration: BoxDecoration(
        color: baseColor,
        borderRadius: BorderRadius.circular(borderRadius),
        border: Border.all(color: baseColor, width: borderWidth),
        boxShadow: [
          BoxShadow(
            color: shadow.withValues(alpha: 0.4 * intensity),
            blurRadius: borderWidth * 4,
            spreadRadius: borderWidth / 2,
          ),
          BoxShadow(
            color: Colors.white.withValues(alpha: 0.1 * intensity),
            blurRadius: borderWidth * 2,
          ),
        ],
      ),
      // Non espandere: resta grande quanto il child
      child: Align(
        alignment: Alignment.center,
        widthFactor: 1.0,
        heightFactor: 1.0,
        child: ClipRRect(
          borderRadius: BorderRadius.circular(borderRadius - borderWidth),
          child: child,
        ),
      ),
    );
  }
}
