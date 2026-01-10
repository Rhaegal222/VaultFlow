import 'package:flutter/material.dart';
import 'package:phosphor_flutter/phosphor_flutter.dart';
import 'package:vaultflow_app/common/widgets/theme/colors/feature_colors.dart';

class BentoCard extends StatelessWidget {
  final String title;
  final String subtitle;
  final IconData icon;
  final String colorGroup;
  final VoidCallback? onTap;
  final Widget? footer;

  const BentoCard({
    super.key,
    required this.title,
    required this.subtitle,
    required this.icon,
    required this.colorGroup,
    this.onTap,
    this.footer,
  });

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final tt = theme.textTheme;

    return InkWell(
      onTap: onTap,
      borderRadius: BorderRadius.circular(24),
      child: Container(
        height: 160,
        decoration: BoxDecoration(
          borderRadius: BorderRadius.circular(24),
          gradient: LinearGradient(
            begin: Alignment.topLeft,
            end: Alignment.bottomRight,
            colors: [
              FeatureColors.getColorFor(colorGroup, 1),
              FeatureColors.getColorFor(colorGroup, 3), // Darker shade
            ],
          ),
          boxShadow: [
            BoxShadow(
              color: FeatureColors.getColorFor(colorGroup, 2)
                  .withValues(alpha: 0.3),
              blurRadius: 12,
              offset: const Offset(0, 6),
            ),
          ],
        ),
        padding: const EdgeInsets.all(20),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          mainAxisAlignment: MainAxisAlignment.spaceBetween,
          children: [
            Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                Container(
                  padding: const EdgeInsets.all(10),
                  decoration: BoxDecoration(
                    color: Colors.white.withValues(alpha: 0.2),
                    borderRadius: BorderRadius.circular(12),
                  ),
                  child: Icon(
                    icon ==
                            PhosphorIcons.calendarBlank(
                                PhosphorIconsStyle.light)
                        ? PhosphorIcons.calendarBlank(PhosphorIconsStyle.fill)
                        : (icon ==
                                PhosphorIcons.clockCountdown(
                                    PhosphorIconsStyle.light)
                            ? PhosphorIcons.clockCountdown(
                                PhosphorIconsStyle.fill)
                            : icon), // Try to use fill style if possible, or just use provided icon
                    color: Colors.white,
                    size: 24,
                  ),
                ),
                if (onTap != null)
                  Icon(
                    PhosphorIcons.arrowUpRight(PhosphorIconsStyle.bold),
                    color: Colors.white.withValues(alpha: 0.6),
                    size: 20,
                  ),
              ],
            ),
            Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  title,
                  style: tt.bodyMedium?.copyWith(
                    color: Colors.white.withValues(alpha: 0.9),
                    fontWeight: FontWeight.w500,
                  ),
                ),
                const SizedBox(height: 4),
                Text(
                  subtitle,
                  style: tt.titleLarge?.copyWith(
                    color: Colors.white,
                    fontWeight: FontWeight.bold,
                    fontSize: 20, // Adjusted for better fit
                  ),
                  maxLines: footer != null
                      ? 1
                      : 2, // If footer exists (progress), max 1 line
                  overflow: TextOverflow.ellipsis,
                ),
                if (footer != null) ...[
                  const SizedBox(height: 8),
                  footer!,
                ],
              ],
            ),
          ],
        ),
      ),
    );
  }
}

