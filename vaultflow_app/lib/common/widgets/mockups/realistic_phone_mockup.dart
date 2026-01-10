import 'package:flutter/material.dart';
import 'package:vaultflow_app/common/widgets/theme/colors/colors.dart';

class RealisticPhoneMockup extends StatelessWidget {
  final ThemeMode mode;
  final IconData iconData;
  final double width, height;

  const RealisticPhoneMockup({
    super.key,
    required this.mode,
    required this.iconData,
    this.width = 56,
    this.height = 96,
  });

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final isDark = theme.brightness == Brightness.dark;
    final palette = mode == ThemeMode.dark ? darkPalette : lightPalette;
    final bgColor = palette.scaffoldBg;
    final surface = palette.surfaceContainerHighest;
    final onSurface = palette.onSurface;
    final primary = palette.primary;

    return Container(
      width: width,
      height: height,
      decoration: BoxDecoration(
        color: bgColor,
        borderRadius: BorderRadius.circular(12),
        border: Border.all(
          color: onSurface.withValues(alpha: 0.5),
          width: 1,
        ),
        boxShadow: [
          BoxShadow(
            color: isDark ? Colors.white24 : Colors.black26,
            blurRadius: 2,
            offset: const Offset(1.2, 1.2),
          ),
        ],
      ),
      child: Column(
        children: [
          // Status bar
          Container(
            height: 12,
            decoration: BoxDecoration(
              color: surface,
              borderRadius: const BorderRadius.only(
                topLeft: Radius.circular(12),
                topRight: Radius.circular(12),
              ),
            ),
            padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 3),
            child: Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                Container(
                  width: 8,
                  height: 6,
                  decoration: BoxDecoration(
                    color: onSurface.withValues(alpha: 0.8),
                    borderRadius: BorderRadius.circular(1),
                  ),
                ),
                Container(
                  width: 12,
                  height: 6,
                  decoration: BoxDecoration(
                    color: onSurface.withValues(alpha: 0.8),
                    borderRadius: BorderRadius.circular(2),
                  ),
                ),
              ],
            ),
          ),

          // Content area with icon
          Expanded(
            child: Padding(
              padding: const EdgeInsets.all(8),
              child: Column(
                mainAxisAlignment: MainAxisAlignment.center,
                children: [
                  Icon(iconData, size: 24, color: primary),
                  const SizedBox(height: 8),
                  Container(
                    width: 32,
                    height: 3,
                    decoration: BoxDecoration(
                      color: onSurface.withValues(alpha: 0.7),
                      borderRadius: BorderRadius.circular(2),
                    ),
                  ),
                  const SizedBox(height: 4),
                  Container(
                    width: 24,
                    height: 3,
                    decoration: BoxDecoration(
                      color: onSurface.withValues(alpha: 0.5),
                      borderRadius: BorderRadius.circular(2),
                    ),
                  ),
                ],
              ),
            ),
          ),

          // Bottom navigation mockup
          Container(
            height: 20,
            decoration: BoxDecoration(
              color: surface,
              borderRadius: const BorderRadius.only(
                bottomLeft: Radius.circular(12),
                bottomRight: Radius.circular(12),
              ),
            ),
            child: Row(
              mainAxisAlignment: MainAxisAlignment.spaceEvenly,
              children: List.generate(
                4,
                (i) => Container(
                  width: 6,
                  height: 6,
                  decoration: BoxDecoration(
                    color: onSurface.withValues(alpha: i == 0 ? 0.9 : 0.4),
                    shape: BoxShape.circle,
                  ),
                ),
              ),
            ),
          ),
        ],
      ),
    );
  }
}

