import 'package:flutter/material.dart';
import 'package:phosphor_flutter/phosphor_flutter.dart';
import 'package:vaultflow_app/common/widgets/theme/colors/feature_colors.dart';
import 'package:vaultflow_app/core/localization/l10n_extensions.dart';

class ActivityStatsWidget extends StatelessWidget {
  final int totalCount;
  final int todayCount;
  final int weekCount;
  final int completedCount;

  const ActivityStatsWidget({
    super.key,
    required this.totalCount,
    this.todayCount = 0,
    this.weekCount = 0,
    this.completedCount = 0,
  });

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final cs = theme.colorScheme;

    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: cs.surfaceContainerHighest,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(
          color: cs.outlineVariant.withValues(alpha: 0.5),
        ),
      ),
      child: Column(
        children: [
          Row(
            children: [
              _buildStatItem(
                context,
                icon: PhosphorIcons.listChecks(PhosphorIconsStyle.light),
                label: context.l10n.activities_statsTotal,
                value: totalCount.toString(),
                color: FeatureColors.getColorFor('blue', 2),
              ),
              const SizedBox(width: 12),
              _buildStatItem(
                context,
                icon: PhosphorIcons.calendarBlank(PhosphorIconsStyle.light),
                label: context.l10n.activities_today,
                value: todayCount.toString(),
                color: FeatureColors.getColorFor('green', 2),
              ),
            ],
          ),
          if (weekCount > 0 || completedCount > 0) ...[
            const SizedBox(height: 12),
            Row(
              children: [
                if (weekCount > 0)
                  _buildStatItem(
                    context,
                    icon: PhosphorIcons.calendarCheck(PhosphorIconsStyle.light),
                    label: 'Settimana',
                    value: weekCount.toString(),
                    color: FeatureColors.getColorFor('purple', 2),
                  ),
                if (weekCount > 0 && completedCount > 0)
                  const SizedBox(width: 12),
                if (completedCount > 0)
                  _buildStatItem(
                    context,
                    icon: PhosphorIcons.checkCircle(PhosphorIconsStyle.light),
                    label: context.l10n.activities_statsCompleted,
                    value: completedCount.toString(),
                    color: FeatureColors.getColorFor('green', 3),
                  ),
              ],
            ),
          ],
        ],
      ),
    );
  }

  Widget _buildStatItem(
    BuildContext context, {
    required IconData icon,
    required String label,
    required String value,
    required Color color,
  }) {
    final theme = Theme.of(context);
    final cs = theme.colorScheme;

    return Expanded(
      child: Container(
        padding: const EdgeInsets.all(12),
        decoration: BoxDecoration(
          color: cs.surface,
          borderRadius: BorderRadius.circular(12),
          border: Border.all(
            color: color.withValues(alpha: 0.3),
            width: 1.5,
          ),
        ),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                Icon(icon, size: 18, color: color),
                const Spacer(),
                Text(
                  value,
                  style: theme.textTheme.titleLarge?.copyWith(
                    fontWeight: FontWeight.bold,
                    color: color,
                  ),
                ),
              ],
            ),
            const SizedBox(height: 4),
            Text(
              label,
              style: theme.textTheme.labelSmall?.copyWith(
                color: cs.onSurfaceVariant,
                fontWeight: FontWeight.w500,
              ),
            ),
          ],
        ),
      ),
    );
  }
}

