import 'package:flutter/material.dart';
import 'package:vaultflow/common/widgets/controls/cards/feature_widget.dart';
import 'package:vaultflow/core/localization/l10n_extensions.dart';
import 'package:phosphor_flutter/phosphor_flutter.dart';

/// Data model for recent transaction item (View Model)
class TransactionItem {
  final String title;
  final String category;
  final double amount;
  final bool isIncome;
  final DateTime date;

  const TransactionItem({
    required this.title,
    required this.category,
    required this.amount,
    required this.isIncome,
    required this.date,
  });
}

class RecentTransactionsWidget extends StatelessWidget {
  final List<TransactionItem> transactions;
  final VoidCallback? onViewAll;

  const RecentTransactionsWidget({
    super.key,
    required this.transactions,
    this.onViewAll,
  });

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final colorScheme = theme.colorScheme;
    final l10n = context.l10n;

    return FeatureWidget(
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Text(
                l10n.dashboard_recentTransactions_title,
                style: theme.textTheme.titleMedium?.copyWith(
                  fontWeight: FontWeight.w600,
                ),
              ),
              TextButton(
                onPressed: onViewAll,
                child: Text(
                  l10n.dashboard_recentTransactions_viewAll,
                  style: TextStyle(
                    color: colorScheme.primary,
                    fontWeight: FontWeight.w500,
                  ),
                ),
              ),
            ],
          ),
          const SizedBox(height: 8),
          ...transactions.map((tx) => _TransactionTile(transaction: tx)),
        ],
      ),
    );
  }
}

class _TransactionTile extends StatelessWidget {
  final TransactionItem transaction;

  const _TransactionTile({required this.transaction});

  @override
  Widget build(BuildContext context) {
    // ... implementation ...
    return ListTile(
      contentPadding: EdgeInsets.zero,
      leading: CircleAvatar(
        backgroundColor: transaction.isIncome
            ? Colors.green.withValues(alpha: 0.1)
            : Colors.red.withValues(alpha: 0.1),
        child: Icon(
          transaction.isIncome
              ? PhosphorIcons.arrowDown(PhosphorIconsStyle.bold)
              : PhosphorIcons.arrowUp(PhosphorIconsStyle.bold),
          color: transaction.isIncome ? Colors.green : Colors.red,
          size: 20,
        ),
      ),
      title: Text(transaction.title),
      subtitle: Text(transaction.category),
      trailing: Text(
        '${transaction.isIncome ? '+' : ''}€ ${transaction.amount.abs().toStringAsFixed(2)}',
        style: TextStyle(
          color: transaction.isIncome ? Colors.green : Colors.red,
          fontWeight: FontWeight.bold,
        ),
      ),
    );
  }
}
