import 'package:flutter/material.dart';
import 'package:vaultflow/app/pages/app_page.dart';
import 'package:vaultflow/common/widgets/app_bars/modern_app_bar.dart';
import 'package:vaultflow/features/dashboard/presentation/widgets/dashboard_menu.dart';
import 'package:vaultflow/features/dashboard/presentation/widgets/net_worth_widget.dart';
import 'package:vaultflow/features/dashboard/presentation/widgets/quick_stats_widget.dart';
import 'package:vaultflow/features/dashboard/presentation/widgets/recent_transactions_widget.dart';
import 'package:phosphor_flutter/phosphor_flutter.dart';

/// VaultFlow Dashboard Page
/// Shows net worth, quick stats, and recent transactions
class DashboardPage extends StatelessWidget {
  const DashboardPage({super.key});

  @override
  Widget build(BuildContext context) {
    return const DashboardView();
  }
}

class DashboardView extends StatefulWidget {
  const DashboardView({super.key});

  @override
  State<DashboardView> createState() => _DashboardViewState();
}

class _DashboardViewState extends State<DashboardView> {
  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) {
      _loadData();
    });
  }

  Future<void> _loadData() async {
    // TODO: Load vault data from local storage or sync
  }

  Future<void> _onRefresh() async {
    await _loadData();
  }

  @override
  Widget build(BuildContext context) {
    return TiledPageScaffold(
      loading: false,
      onRefresh: _onRefresh,
      showBackButton: false,
      collapseHeaderOnScroll: true,
      titleWidget: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          Image.asset(
            Theme.of(context).brightness == Brightness.dark
                ? 'assets/logo/logo.png'
                : 'assets/logo/logo-light.png',
            width: 80,
            height: 80,
          ),
        ],
      ),
      actions: [
        IconButtonSpec(
          icon: PhosphorIcons.list(PhosphorIconsStyle.light),
          onPressed: () => showDashboardMenu(context),
        ),
      ],
      groups: [
        // Net Worth Section
        [
          const NetWorthWidget(
            totalAssets: 45230.50,
            totalFunds: 12500.00,
          ),
        ],
        // Quick Stats
        [
          const QuickStatsWidget(),
        ],
        // Recent Transactions
        [
          RecentTransactionsWidget(
            transactions: [
              TransactionItem(
                title: 'Stipendio',
                category: 'Entrate',
                amount: 2800.00,
                isIncome: true,
                date: DateTime.now().subtract(const Duration(days: 2)),
              ),
              TransactionItem(
                title: 'Affitto',
                category: 'Casa',
                amount: -800.00,
                isIncome: false,
                date: DateTime.now().subtract(const Duration(days: 3)),
              ),
            ],
            onViewAll: () {
              // Navigate to transactions
            },
          ),
        ],
      ],
    );
  }
}
