import 'dart:async';
import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:phosphor_flutter/phosphor_flutter.dart';
import 'package:vaultflow_app/app/presentation/pages/app_page.dart';
import 'package:vaultflow_app/common/widgets/app_bars/modern_app_bar.dart';
import 'package:vaultflow_app/common/widgets/containers/section.dart';
import 'package:vaultflow_app/features/debug/presentation/debug_worker/cubit/worker_debug_cubit.dart';
import 'package:vaultflow_app/features/debug/presentation/debug_worker/cubit/worker_debug_state.dart';
import 'package:vaultflow_app/features/debug/presentation/debug_worker/widgets/worker/worker_detail_card.dart';
import 'package:vaultflow_app/features/debug/presentation/debug_worker/widgets/worker/worker_menu_sheet.dart';
import 'package:get_it/get_it.dart';
import 'package:vaultflow_app/core/localization/l10n_extensions.dart';
import 'package:vaultflow_app/features/debug/presentation/debug_worker/pages/worker_logs_page.dart';
import 'package:vaultflow_app/features/debug/presentation/debug_worker/widgets/foreground/foreground_service_card.dart';
import 'package:vaultflow_app/common/widgets/controls/dialogs/control_dialog.dart';

/// Pagina di monitoraggio e gestione dei background worker
class DebugWorkerPage extends StatelessWidget {
  const DebugWorkerPage({super.key});

  Future<void> _refreshData(BuildContext context) async {
    await context.read<WorkerDebugCubit>().refresh();
  }

  void _showMenuSheet(BuildContext context) {
    final cubit = context.read<WorkerDebugCubit>();
    final state = cubit.state;

    // Get stats from current state
    final totalWorkers = state is WorkerDebugLoaded ? state.workers.length : 0;
    final scheduledWorkers =
        state is WorkerDebugLoaded ? state.scheduledWorkers.length : 0;
    final totalExecutions =
        state is WorkerDebugLoaded ? state.totalExecutions : 0;
    final lastExecution =
        state is WorkerDebugLoaded ? state.lastExecution : null;

    WorkerMenuSheet.show(
      context: context,
      onDeleteAll: () => cubit.cancelAllWorkers(),
      onSearchChanged: (searchTerm) {
        cubit.filterWorkers(searchTerm);
      },
      totalWorkers: totalWorkers,
      scheduledWorkers: scheduledWorkers,
      totalExecutions: totalExecutions,
      lastExecution: lastExecution,
    );
  }

  @override
  Widget build(BuildContext context) {
    return BlocProvider<WorkerDebugCubit>(
      create: (_) => GetIt.I<WorkerDebugCubit>()..loadWorkers(),
      child: Builder(
        builder: (context) {
          return TiledPageScaffold(
            title: context.l10n.debug_workerStatusTitle,
            showBackButton: true,
            collapseHeaderOnScroll: true,
            actions: [
              IconButtonSpec(
                icon: PhosphorIcons.arrowsClockwise(PhosphorIconsStyle.light),
                onPressed: () => _refreshData(context),
                tooltip: context.l10n.debug_refreshTooltip,
              ),
              IconButtonSpec(
                icon: PhosphorIcons.list(PhosphorIconsStyle.light),
                onPressed: () => _showMenuSheet(context),
                tooltip: context.l10n.debug_menuTooltip,
              ),
            ],
            onRefresh: () => _refreshData(context),
            groups: [
              [
                BlocBuilder<WorkerDebugCubit, WorkerDebugState>(
                  builder: (context, state) {
                    if (state is WorkerDebugLoading) {
                      return const Center(child: CircularProgressIndicator());
                    } else if (state is WorkerDebugError) {
                      return Center(
                          child: Text(
                              context.l10n.debug_errorPrefix(state.message)));
                    } else if (state is WorkerDebugLoaded) {
                      return _buildWorkersList(context, state);
                    }
                    return const SizedBox.shrink();
                  },
                ),
              ],
            ],
          );
        },
      ),
    );
  }

  Future<void> _confirmAction({
    required BuildContext context,
    required String title,
    required String action,
    required String workerName,
    required String confirmText,
    required Color confirmColor,
    required VoidCallback onConfirm,
  }) async {
    final theme = Theme.of(context);
    final cs = theme.colorScheme;
    final base = theme.textTheme.bodyMedium?.copyWith(
      color: cs.onSurfaceVariant,
      height: 1.4,
    );
    final strong = base?.copyWith(
      fontWeight: FontWeight.w600,
      color: cs.onSurface,
    );

    final result = await ControlDialog.show<bool>(
      context: context,
      title: title,
      child: RichText(
        text: TextSpan(
          children: [
            TextSpan(
                text: context.l10n.debug_confirmWorkerAction(action),
                style: base),
            TextSpan(text: context.l10n.debug_workerLabel, style: strong),
            TextSpan(text: '$workerName\n', style: base),
            TextSpan(
              text: context.l10n.debug_irreversibleAction,
              style: base?.copyWith(fontStyle: FontStyle.italic),
            ),
          ],
        ),
      ),
      actions: [
        DialogAction(
          label: context.l10n.debug_layout_buttonCancel,
          result: false,
        ),
        DialogAction(
          label: confirmText,
          isPrimary: true,
          isDestructive: confirmColor == Colors.red,
          result: true,
        ),
      ],
    );

    if (result == true) {
      onConfirm();
    }
  }

  Widget _buildWorkersList(BuildContext context, WorkerDebugLoaded state) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        // Foreground Service Section
        if (state.foregroundServiceInfo != null)
          _buildForegroundServiceSection(context, state),
        if (state.foregroundServiceInfo != null &&
            (state.scheduledWorkers.isNotEmpty ||
                state.unscheduledWorkers.isNotEmpty))
          const SizedBox(height: 24),

        // Scheduled Workers Section
        if (state.scheduledWorkers.isNotEmpty)
          ControlSection.builder(
            title: context.l10n.debug_activeWorkers,
            trailing: Text(
              '${state.scheduledWorkers.length}',
              style: Theme.of(context).textTheme.bodySmall?.copyWith(
                    color: Theme.of(context).colorScheme.onSurfaceVariant,
                  ),
            ),
            itemCount: state.scheduledWorkers.length,
            itemBuilder: (context, index) {
              final workerInfo = state.scheduledWorkers[index];
              return WorkerDetailCard(
                name: workerInfo.name,
                workerKey: workerInfo.workerKey,
                description: workerInfo.description,
                interval: _formatInterval(context, workerInfo.interval),
                isScheduled: true,
                statusText: workerInfo.statusText,
                executionCount: workerInfo.executionCount,
                lastExecution: workerInfo.lastExecution,
                nextExecution: workerInfo.nextExecution?.toIso8601String(),
                lastStatus: workerInfo.lastStatus,
                onTap: () =>
                    _navigateToWorkerLogs(context, workerInfo.workerKey),
                onForceRun: () => _confirmAction(
                  context: context,
                  title: context.l10n.debug_forceRunTitle,
                  action: context.l10n.debug_forceRunAction,
                  workerName: workerInfo.name,
                  confirmText: context.l10n.debug_runAction,
                  confirmColor: Colors.blue,
                  onConfirm: () => context
                      .read<WorkerDebugCubit>()
                      .forceRun(workerInfo.workerKey),
                ),
                onCancel: () => _confirmAction(
                  context: context,
                  title: context.l10n.debug_cancelWorkerTitle,
                  action: context.l10n.debug_cancelWorkerAction,
                  workerName: workerInfo.name,
                  confirmText: context.l10n.debug_cancelAction,
                  confirmColor: Colors.red,
                  onConfirm: () => context
                      .read<WorkerDebugCubit>()
                      .cancelWorker(workerInfo.workerKey),
                ),
                isExecuting: state.isWorkerExecuting(workerInfo.workerKey),
              );
            },
          ),
        if (state.scheduledWorkers.isNotEmpty &&
            state.unscheduledWorkers.isNotEmpty)
          const SizedBox(height: 24),

        // Unscheduled Workers Section
        if (state.unscheduledWorkers.isNotEmpty)
          ControlSection.builder(
            title: context.l10n.debug_inactiveWorkers,
            trailing: Text(
              '${state.unscheduledWorkers.length}',
              style: Theme.of(context).textTheme.bodySmall?.copyWith(
                    color: Theme.of(context).colorScheme.onSurfaceVariant,
                  ),
            ),
            itemCount: state.unscheduledWorkers.length,
            itemBuilder: (context, index) {
              final workerInfo = state.unscheduledWorkers[index];
              return WorkerDetailCard(
                name: workerInfo.name,
                workerKey: workerInfo.workerKey,
                description: workerInfo.description,
                interval: _formatInterval(context, workerInfo.interval),
                isScheduled: false,
                statusText: workerInfo.statusText,
                executionCount: workerInfo.executionCount,
                lastExecution: workerInfo.lastExecution,
                lastStatus: workerInfo.lastStatus,
                onTap: () =>
                    _navigateToWorkerLogs(context, workerInfo.workerKey),
                onForceRun: null,
                onCancel: () => _confirmAction(
                  context: context,
                  title: context.l10n.debug_cancelWorkerTitle,
                  action: context.l10n.debug_cancelWorkerAction,
                  workerName: workerInfo.name,
                  confirmText: context.l10n.debug_cancelAction,
                  confirmColor: Colors.red,
                  onConfirm: () => context
                      .read<WorkerDebugCubit>()
                      .cancelWorker(workerInfo.workerKey),
                ),
                isExecuting: false,
              );
            },
          ),
      ],
    );
  }

  void _navigateToWorkerLogs(BuildContext context, String workerKey) {
    Navigator.of(context).push(
      MaterialPageRoute(
        builder: (context) => WorkerLogsPage(workerKey: workerKey),
      ),
    );
  }

  /// Formatta intervallo worker in stringa leggibile
  String _formatInterval(BuildContext context, Duration interval) {
    if (interval.inMinutes < 60) {
      return context.l10n.debug_everyMinutes(interval.inMinutes);
    } else {
      final hours = interval.inHours;
      return context.l10n.debug_everyHours(hours);
    }
  }

  Widget _buildForegroundServiceSection(
      BuildContext context, WorkerDebugLoaded state) {
    final info = state.foregroundServiceInfo!;
    final isExecutingGps = state.isWorkerExecuting('location_tracking');

    return ForegroundServiceCard(
      info: info,
      onStart: () => context.read<WorkerDebugCubit>().startForegroundService(),
      onStop: () => context.read<WorkerDebugCubit>().stopForegroundService(),
      onForceGps: () => context.read<WorkerDebugCubit>().forceGpsTracking(),
      isExecutingGps: isExecutingGps,
    );
  }
}

