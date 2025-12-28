import 'package:flutter/material.dart';
import 'package:vaultflow/common/widgets/controls/cards/feature_widget.dart';
import 'package:vaultflow/core/localization/l10n_extensions.dart';
import 'package:phosphor_flutter/phosphor_flutter.dart';

/// Widget showing total net worth (patrimonio)
class NetWorthWidget extends StatelessWidget {
  final double totalAssets;
  final double totalFunds;

  const NetWorthWidget({
    super.key,
    required this.totalAssets,
    required this.totalFunds,
  });

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final colorScheme = theme.colorScheme;

    final double netWorth = totalAssets + totalFunds;

    return FeatureWidget(
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Icon(
                PhosphorIcons.wallet(PhosphorIconsStyle.fill),
                color: colorScheme.primary,
                size: 24,
              ),
              const SizedBox(width: 12),
              Text(
                context.l10n.dashboard_netWorth_title,
                style: theme.textTheme.titleMedium?.copyWith(
                  fontWeight: FontWeight.w600,
                ),
              ),
            ],
          ),
          const SizedBox(height: 16),
          Text(
            '€ ${netWorth.toStringAsFixed(2)}',
            style: theme.textTheme.headlineLarge?.copyWith(
              fontWeight: FontWeight.bold,
              color: colorScheme.primary,
            ),
          ),
          const SizedBox(height: 8),
          Row(
            children: [
              _StatChip(
                label: context.l10n.dashboard_netWorth_assets,
                value: '€ ${totalAssets.toStringAsFixed(0)}',
                color: colorScheme.tertiary,
              ),
              const SizedBox(width: 12),
              _StatChip(
                label: context.l10n.dashboard_netWorth_funds,
                value: '€ ${totalFunds.toStringAsFixed(0)}',
                color: colorScheme.primary,
              ),
            ],
          ),
        ],
      ),
    );
  }
}

class _StatChip extends StatelessWidget {
  final String label;
  final String value;
  final Color color;

  const _StatChip({
    required this.label,
    required this.value,
    required this.color,
  });

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 6),
      decoration: BoxDecoration(
        color: color.withOpacity(0.1),
        borderRadius: BorderRadius.circular(20),
      ),
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          Text(
            label,
            style: TextStyle(
              fontSize: 12,
              color: color,
              fontWeight: FontWeight.w500,
            ),
          ),
          const SizedBox(width: 6),
          Text(
            value,
            style: TextStyle(
              fontSize: 12,
              color: color,
              fontWeight: FontWeight.bold,
            ),
          ),
        ],
      ),
    );
  }
}
