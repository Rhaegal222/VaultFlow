// effects/acrylic_effect.dart
import 'dart:ui';
import 'dart:math' as math;
import 'package:flutter/material.dart';

class AcrylicEffect extends StatelessWidget {
  final Widget child;
  final double intensity;
  final Color? tintColor;
  final double borderRadius;
  final double noiseOpacity;
  final double blurStrength;
  final double transparency;

  const AcrylicEffect({
    super.key,
    required this.child,
    this.intensity = 0.7,
    this.tintColor,
    this.borderRadius = 8.0,
    this.noiseOpacity = 0.02,
    this.blurStrength = 1.0,
    this.transparency = 0.8,
  });

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);

    final isDark = theme.brightness == Brightness.dark;

    // Better base color calculation based on theme
    final defaultTint =
        isDark ? const Color(0xFF1E1E1E) : const Color(0xFFF5F5F5);

    final baseColor = tintColor ?? defaultTint;

    // Dynamic blur calculation
    final blurAmount = math.max(5.0, 20.0 * intensity * blurStrength);

    return ClipRRect(
      borderRadius: BorderRadius.circular(borderRadius),
      child: BackdropFilter(
        filter: ImageFilter.blur(
          sigmaX: blurAmount,
          sigmaY: blurAmount,
          tileMode: TileMode.mirror,
        ),
        child: Container(
          decoration: BoxDecoration(
            borderRadius: BorderRadius.circular(borderRadius),
            border: Border.all(
              // Dynamic border based on theme and intensity
              color: isDark
                  ? Colors.white.withValues(alpha: 0.12 * intensity)
                  : Colors.white.withValues(alpha: 0.6 * intensity),
              width: 0.5,
            ),
          ),
          child: Stack(
            children: [
              // Primary background with gradient
              Positioned.fill(
                child: Container(
                  decoration: BoxDecoration(
                    borderRadius: BorderRadius.circular(borderRadius),
                    gradient: LinearGradient(
                      begin: Alignment.topLeft,
                      end: Alignment.bottomRight,
                      colors: [
                        baseColor.withValues(
                          alpha: (transparency * 0.9 * intensity),
                        ),
                        baseColor.withValues(
                          alpha: (transparency * 0.7 * intensity),
                        ),
                        baseColor.withValues(
                          alpha: (transparency * 0.85 * intensity),
                        ),
                      ],
                      stops: const [0.0, 0.5, 1.0],
                    ),
                  ),
                ),
              ),

              //  multi-layer noise texture
              if (noiseOpacity > 0) ...[
                // Primary noise layer - radial gradient
                Positioned.fill(
                  child: Container(
                    decoration: BoxDecoration(
                      borderRadius: BorderRadius.circular(borderRadius),
                      gradient: RadialGradient(
                        center: Alignment.topLeft,
                        radius: 1.2,
                        colors: [
                          Colors.white.withValues(
                            alpha: (noiseOpacity * 0.6),
                          ),
                          Colors.transparent,
                          Colors.black.withValues(
                            alpha: (noiseOpacity * 0.2),
                          ),
                        ],
                        stops: const [0.0, 0.7, 1.0],
                      ),
                    ),
                  ),
                ),

                // Secondary noise layer - linear gradient
                Positioned.fill(
                  child: Container(
                    decoration: BoxDecoration(
                      borderRadius: BorderRadius.circular(borderRadius),
                      gradient: LinearGradient(
                        begin: Alignment.topRight,
                        end: Alignment.bottomLeft,
                        colors: [
                          Colors.white.withValues(
                            alpha: (noiseOpacity * 0.3),
                          ),
                          Colors.transparent,
                          Colors.transparent,
                          Colors.black.withValues(
                            alpha: (noiseOpacity * 0.15),
                          ),
                        ],
                        stops: const [0.0, 0.3, 0.7, 1.0],
                      ),
                    ),
                  ),
                ),

                // Tertiary subtle texture layer
                Positioned.fill(
                  child: Container(
                    decoration: BoxDecoration(
                      borderRadius: BorderRadius.circular(borderRadius),
                      gradient: SweepGradient(
                        center: Alignment.center,
                        colors: [
                          Colors.transparent,
                          Colors.white.withValues(
                            alpha: (noiseOpacity * 0.1),
                          ),
                          Colors.transparent,
                          Colors.black.withValues(
                            alpha: (noiseOpacity * 0.05),
                          ),
                          Colors.transparent,
                        ],
                        stops: const [0.0, 0.25, 0.5, 0.75, 1.0],
                      ),
                    ),
                  ),
                ),
              ],

              // Glass-like highlight (stronger at the top)
              Positioned.fill(
                child: Container(
                  decoration: BoxDecoration(
                    borderRadius: BorderRadius.circular(borderRadius),
                    gradient: LinearGradient(
                      begin: Alignment.topCenter,
                      end: Alignment.center,
                      colors: [
                        Colors.white.withValues(alpha: 0.4 * intensity),
                        Colors.white.withValues(alpha: 0.1 * intensity),
                        Colors.transparent,
                      ],
                      stops: const [0.0, 0.3, 1.0],
                    ),
                  ),
                ),
              ),

              // Subtle inner glow/depth
              Positioned.fill(
                child: Container(
                  decoration: BoxDecoration(
                    borderRadius: BorderRadius.circular(borderRadius),
                    gradient: RadialGradient(
                      center: Alignment.center,
                      radius: 0.9,
                      colors: [
                        baseColor.withValues(alpha: 0.15 * intensity),
                        Colors.transparent,
                      ],
                    ),
                  ),
                ),
              ),

              // Bottom subtle shadow for depth
              Positioned(
                bottom: 0,
                left: 0,
                right: 0,
                height: borderRadius * 2,
                child: Container(
                  decoration: BoxDecoration(
                    borderRadius: BorderRadius.only(
                      bottomLeft: Radius.circular(borderRadius),
                      bottomRight: Radius.circular(borderRadius),
                    ),
                    gradient: LinearGradient(
                      begin: Alignment.topCenter,
                      end: Alignment.bottomCenter,
                      colors: [
                        Colors.transparent,
                        (isDark ? Colors.black : Colors.grey.shade600)
                            .withValues(alpha: 0.08 * intensity),
                      ],
                    ),
                  ),
                ),
              ),

              // Content wrapper
              Container(
                decoration: BoxDecoration(
                  borderRadius: BorderRadius.circular(borderRadius),
                ),
                child: child,
              ),
            ],
          ),
        ),
      ),
    );
  }
}
