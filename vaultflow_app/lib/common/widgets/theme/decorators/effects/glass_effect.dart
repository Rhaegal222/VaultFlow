// effects/glass_effect.dart
import 'dart:ui';
import 'package:flutter/material.dart';

class GlassEffect extends StatelessWidget {
  final Widget child;
  final double intensity; // 0..1
  final Color? tintColor;
  final double borderRadius;
  final double borderWidth;
  final bool hasBorder;

  const GlassEffect({
    super.key,
    required this.child,
    this.intensity = 0.2,
    this.tintColor,
    this.borderRadius = 16.0,
    this.borderWidth = 1.0,
    this.hasBorder = true,
  });

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final isDark = theme.brightness == Brightness.dark;

    // Normalize intensity
    final t = intensity.clamp(0.0, 1.0);

    // Blur: 10-20 range usually works well.
    final blurAmount = 10.0 + (10.0 * t);

    // Colors & Gradients
    // Use white for both modes but with different opacities to avoid "muddy" look.
    // In dark mode, very low opacity white creates the "frosted" look without being too grey.
    final startOpacity = isDark ? 0.15 : 0.45;
    final endOpacity = isDark ? 0.05 : 0.15;

    final baseColor = tintColor ?? Colors.white;

    return ClipRRect(
      borderRadius: BorderRadius.circular(borderRadius),
      child: BackdropFilter(
        filter: ImageFilter.blur(sigmaX: blurAmount, sigmaY: blurAmount),
        child: Container(
          decoration: BoxDecoration(
            borderRadius: BorderRadius.circular(borderRadius),
            border: hasBorder
                ? Border.all(
                    color: Colors.white.withValues(alpha: isDark ? 0.1 : 0.2),
                    width: borderWidth,
                  )
                : null,
            gradient: LinearGradient(
              begin: Alignment.topLeft,
              end: Alignment.bottomRight,
              colors: [
                baseColor.withValues(alpha: startOpacity),
                baseColor.withValues(alpha: endOpacity),
              ],
            ),
            boxShadow: [
              BoxShadow(
                color: Colors.black.withValues(alpha: 0.1),
                blurRadius: 16,
                spreadRadius: 0,
                offset: const Offset(0, 4),
              ),
            ],
          ),
          child: child,
        ),
      ),
    );
  }
}
