import 'package:flutter/material.dart';
import 'package:vaultflow/common/widgets/controls/cards/feature_widget.dart';
import 'package:vaultflow/core/localization/l10n_extensions.dart';
import 'package:phosphor_flutter/phosphor_flutter.dart';

/// Widget showing quick financial stats
class QuickStatsWidget extends StatelessWidget {
  const QuickStatsWidget({super.key});

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final colorScheme = theme.colorScheme;
    final l10n = context.l10n;

    return FeatureWidget(
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            l10n.dashboard_quickStats_title,
            style: theme.textTheme.titleMedium?.copyWith(
              fontWeight: FontWeight.w600,
            ),
          ),
          const SizedBox(height: 16),
          Row(
            children: [
              Expanded(
                child: _QuickStatCard(
                  icon: PhosphorIcons.car(PhosphorIconsStyle.fill),
                  label: l10n.dashboard_quickStats_garage,
                  value: '€ 1,200',
                  subtitle: 'Fondo emergenza',
                  color: Colors.orange,
                ),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: _QuickStatCard(
                  icon: PhosphorIcons.target(PhosphorIconsStyle.fill),
                  label: l10n.dashboard_quickStats_goals,
                  value: '3/5',
                  subtitle: 'In corso',
                  color: colorScheme.primary,
                ),
              ),
            ],
          ),
          const SizedBox(height: 12),
          Row(
            children: [
              Expanded(
                child: _QuickStatCard(
                  icon: PhosphorIcons.arrowUp(PhosphorIconsStyle.fill),
                  label: l10n.dashboard_quickStats_income,
                  value: '€ 2,800',
                  subtitle: l10n.dashboard_quickStats_thisMonth,
                  color: Colors.green,
                ),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: _QuickStatCard(
                  icon: PhosphorIcons.arrowDown(PhosphorIconsStyle.fill),
                  label: l10n.dashboard_quickStats_expenses,
                  value: '€ 1,450',
                  subtitle: l10n.dashboard_quickStats_thisMonth,
                  color: Colors.red,
                ),
              ),
            ],
          ),
        ],
      ),
    );
  }
}

class _QuickStatCard extends StatelessWidget {
  final IconData icon;
  final String label;
  final String value;
  final String subtitle;
  final Color color;

  const _QuickStatCard({
    required this.icon,
    required this.label,
    required this.value,
    required this.subtitle,
    required this.color,
  });

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);

    return Container(
      padding: const EdgeInsets.all(12),
      decoration: BoxDecoration(
        color: color.withOpacity(0.1),
        borderRadius: BorderRadius.circular(12),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Icon(icon, size: 18, color: color),
              const SizedBox(width: 6),
              Text(
                label,
                style: TextStyle(
                  fontSize: 12,
                  color: color,
                  fontWeight: FontWeight.w500,
                ),
              ),
            ],
          ),
          const SizedBox(height: 8),
          Text(
            value,
            style: theme.textTheme.titleLarge?.copyWith(
              fontWeight: FontWeight.bold,
              color: theme.colorScheme.onSurface,
            ),
          ),
          Text(
            subtitle,
            style: theme.textTheme.bodySmall?.copyWith(
              color: theme.colorScheme.onSurface.withOpacity(0.6),
            ),
          ),
        ],
      ),
    );
  }
}
