// effects/neumorphic_effect.dart
import 'package:flutter/material.dart';
import '../utilities/decorator_utils.dart';

class NeumorphicEffect extends StatelessWidget {
  final Widget child;
  final double intensity;
  final Color? backgroundColor;
  final double borderRadius;
  final bool isPressed;
  final bool isInverted;

  const NeumorphicEffect({
    super.key,
    required this.child,
    this.intensity = 0.7,
    this.backgroundColor,
    this.borderRadius = 16.0,
    this.isPressed = false,
    this.isInverted = false,
  });

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);

    final baseColor = backgroundColor ?? theme.scaffoldBackgroundColor;
    final isDark = theme.brightness == Brightness.dark;

    final distance = 6.0 * intensity;
    final blur = 12.0 * intensity;

    Color lightShadow = isDark
        ? DecoratorUtils.adjustBrightness(baseColor, 1.2)
        : DecoratorUtils.adjustBrightness(baseColor, 1.1);

    Color darkShadow = isDark
        ? DecoratorUtils.adjustBrightness(baseColor, 0.7)
        : DecoratorUtils.adjustBrightness(baseColor, 0.9);

    if (isInverted) {
      final temp = lightShadow;
      lightShadow = darkShadow;
      darkShadow = temp;
    }

    return AnimatedContainer(
      duration: const Duration(milliseconds: 150),
      decoration: BoxDecoration(
        color: baseColor,
        borderRadius: BorderRadius.circular(borderRadius),
        boxShadow: isPressed
            ? [
                BoxShadow(
                  color: darkShadow,
                  offset: Offset(-distance / 2, -distance / 2),
                  blurRadius: blur / 2,
                ),
                BoxShadow(
                  color: lightShadow,
                  offset: Offset(distance / 2, distance / 2),
                  blurRadius: blur / 2,
                ),
              ]
            : [
                BoxShadow(
                  color: lightShadow,
                  offset: Offset(-distance, -distance),
                  blurRadius: blur,
                ),
                BoxShadow(
                  color: darkShadow,
                  offset: Offset(distance, distance),
                  blurRadius: blur,
                ),
              ],
      ),
      child: child,
    );
  }
}
