import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:get_it/get_it.dart';
import 'package:go_router/go_router.dart';
import 'package:phosphor_flutter/phosphor_flutter.dart';
import 'package:vaultflow_app/app/presentation/pages/app_page.dart';
import 'package:vaultflow_app/common/widgets/app_bars/modern_app_bar.dart';
import 'package:vaultflow_app/features/debug/presentation/debug_worker/cubit/worker_detail_cubit.dart';
import 'package:vaultflow_app/features/debug/presentation/debug_worker/cubit/worker_detail_state.dart';
import 'package:vaultflow_app/features/debug/presentation/debug_worker/widgets/log_entry_card.dart';

class WorkerDetailPage extends StatelessWidget {
  const WorkerDetailPage({super.key});

  @override
  Widget build(BuildContext context) {
    // Extract workerKey from route parameters
    final workerKey =
        GoRouterState.of(context).pathParameters['workerKey'] ?? '';

    return BlocProvider(
      create: (_) => GetIt.I<WorkerDetailCubit>()..loadWorkerDetail(workerKey),
      child: _WorkerDetailPageView(workerKey: workerKey),
    );
  }
}

class _WorkerDetailPageView extends StatelessWidget {
  final String workerKey;

  const _WorkerDetailPageView({required this.workerKey});

  Future<void> _refresh(BuildContext context) async {
    context.read<WorkerDetailCubit>().refresh();
  }

  @override
  Widget build(BuildContext context) {
    return BlocBuilder<WorkerDetailCubit, WorkerDetailState>(
      builder: (context, state) {
        if (state is WorkerDetailLoading) {
          return const PageScaffold(
            title: 'Worker Detail',
            showBackButton: true,
            body: Center(child: CircularProgressIndicator()),
          );
        }

        if (state is WorkerDetailError) {
          return PageScaffold(
            title: 'Worker Detail',
            showBackButton: true,
            body: Center(child: Text('Error: ${state.message}')),
          );
        }

        if (state is WorkerDetailLoaded) {
          return PageScaffold(
            title: state.worker.name,
            showBackButton: true,
            actions: [
              IconButtonSpec(
                icon: PhosphorIcons.arrowsClockwise(PhosphorIconsStyle.light),
                onPressed: () => _refresh(context),
                tooltip: 'Refresh',
              ),
            ],
            onRefresh: () => _refresh(context),
            body: _buildBody(context, state),
          );
        }

        return const SizedBox.shrink();
      },
    );
  }

  Widget _buildBody(BuildContext context, WorkerDetailLoaded state) {
    return ListView(
      padding: const EdgeInsets.all(16),
      children: [
        // Metrics Card
        _buildMetricsCard(context, state),
        const SizedBox(height: 16),

        // Logs Section
        _buildLogsSection(context, state),
      ],
    );
  }

  Widget _buildMetricsCard(BuildContext context, WorkerDetailLoaded state) {
    final theme = Theme.of(context);
    final cs = theme.colorScheme;
    final worker = state.worker;

    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: cs.surfaceContainerHigh,
        borderRadius: BorderRadius.circular(12),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            'Metrics',
            style: theme.textTheme.titleMedium?.copyWith(
              fontWeight: FontWeight.bold,
            ),
          ),
          const SizedBox(height: 12),
          _buildMetricRow(
            context,
            icon: PhosphorIcons.repeat(PhosphorIconsStyle.light),
            label: 'Execution Count',
            value: '${worker.executionCount}',
          ),
          const SizedBox(height: 8),
          _buildMetricRow(
            context,
            icon: PhosphorIcons.timer(PhosphorIconsStyle.light),
            label: 'Interval',
            value: _formatInterval(worker.interval),
          ),
          const SizedBox(height: 8),
          _buildMetricRow(
            context,
            icon: PhosphorIcons.clock(PhosphorIconsStyle.light),
            label: 'Last Execution',
            value: worker.lastExecution != null
                ? _formatDate(worker.lastExecution!)
                : 'Never',
          ),
          if (worker.nextExecution != null) ...[
            const SizedBox(height: 8),
            _buildMetricRow(
              context,
              icon: PhosphorIcons.clockCountdown(PhosphorIconsStyle.light),
              label: 'Next Execution',
              value: _formatDate(worker.nextExecution!.toIso8601String()),
            ),
          ],
        ],
      ),
    );
  }

  Widget _buildMetricRow(
    BuildContext context, {
    required IconData icon,
    required String label,
    required String value,
  }) {
    final theme = Theme.of(context);
    final cs = theme.colorScheme;

    return Row(
      children: [
        Icon(icon, size: 16, color: cs.primary),
        const SizedBox(width: 8),
        Expanded(
          child: Text(
            label,
            style: theme.textTheme.bodyMedium?.copyWith(
              color: cs.onSurfaceVariant,
            ),
          ),
        ),
        Text(
          value,
          style: theme.textTheme.bodyMedium?.copyWith(
            fontWeight: FontWeight.w600,
          ),
        ),
      ],
    );
  }

  Widget _buildLogsSection(BuildContext context, WorkerDetailLoaded state) {
    final theme = Theme.of(context);

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          'Logs (${state.logs.length})',
          style: theme.textTheme.titleMedium?.copyWith(
            fontWeight: FontWeight.bold,
          ),
        ),
        const SizedBox(height: 12),
        if (state.logs.isEmpty)
          Center(
            child: Padding(
              padding: const EdgeInsets.all(32.0),
              child: Text(
                'No logs available',
                style: theme.textTheme.bodyLarge?.copyWith(
                  color: theme.colorScheme.onSurfaceVariant,
                ),
              ),
            ),
          )
        else
          ...state.logs.map((log) => Padding(
                padding: const EdgeInsets.only(bottom: 8),
                child: LogEntryCard(entry: log),
              )),
      ],
    );
  }

  String _formatInterval(Duration interval) {
    if (interval.inSeconds < 60) {
      return '${interval.inSeconds} seconds';
    } else if (interval.inMinutes < 60) {
      return '${interval.inMinutes} minutes';
    } else {
      return '${interval.inHours} hours';
    }
  }

  String _formatDate(String dateStr) {
    try {
      final date = DateTime.parse(dateStr);
      return '${date.day}/${date.month} ${date.hour}:${date.minute.toString().padLeft(2, '0')}';
    } catch (e) {
      return dateStr;
    }
  }
}

