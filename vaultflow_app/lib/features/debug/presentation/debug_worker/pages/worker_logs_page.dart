// lib/features/debug/presentation/debug_worker/pages/worker_logs_page.dart

import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:get_it/get_it.dart';
import 'package:vaultflow_app/app/presentation/pages/app_page.dart';
import 'package:vaultflow_app/common/widgets/app_bars/modern_app_bar.dart';

import 'package:vaultflow_app/common/widgets/controls/display/empty_state_control.dart';
import 'package:vaultflow_app/common/widgets/controls/display/filter_icon.dart';
import 'package:vaultflow_app/core/localization/l10n_extensions.dart';
import 'package:vaultflow_app/features/debug/presentation/debug_worker/cubit/worker_logs_cubit.dart';
import 'package:vaultflow_app/features/debug/presentation/debug_logs/widgets/log_filter_sheet.dart';
import 'package:vaultflow_app/features/debug/presentation/widgets/log_grouped_list.dart';

import 'package:vaultflow_app/features/debug/presentation/widgets/log_list_summary.dart';
import 'package:phosphor_flutter/phosphor_flutter.dart';

class WorkerLogsPage extends StatefulWidget {
  final String? workerKey;

  const WorkerLogsPage({super.key, this.workerKey});

  @override
  State<WorkerLogsPage> createState() => _WorkerLogsPageState();
}

class _WorkerLogsPageState extends State<WorkerLogsPage> {
  @override
  Widget build(BuildContext context) {
    final title = widget.workerKey != null
        ? context.l10n.debug_workerLogsTitleDynamic(widget.workerKey!)
        : context.l10n.debug_workerLogsTitle;

    return BlocProvider(
      create: (_) => WorkerLogsCubit(
        workerLogService: GetIt.I(),
        workerKey: widget.workerKey,
      )..loadLogs(),
      child: BlocConsumer<WorkerLogsCubit, WorkerLogsState>(
        listener: (context, state) {
          if (state.status == WorkerLogsStatus.failure &&
              state.errorMessage != null) {
            ScaffoldMessenger.of(context).showSnackBar(
              SnackBar(
                content: Text(state.errorMessage!),
                action: SnackBarAction(
                  label: context.l10n.retry,
                  onPressed: () => context.read<WorkerLogsCubit>().loadLogs(),
                ),
              ),
            );
          }
        },
        builder: (context, state) {
          if (state.status == WorkerLogsStatus.loading && state.logs.isEmpty) {
            return PageScaffold(
              title: title,
              body: const Center(child: CircularProgressIndicator()),
              showBackButton: true,
            );
          }

          final logs = state.logs;

          if (logs.isEmpty &&
              state.status != WorkerLogsStatus.loading &&
              !state.hasActiveFilters) {
            return PageScaffold(
              title: title,
              showBackButton: true,
              actions: [
                IconButtonSpec(
                  icon: PhosphorIcons.arrowsClockwise(),
                  onPressed: () => context.read<WorkerLogsCubit>().loadLogs(),
                ),
              ],
              body: EmptyStateControl(
                icon: PhosphorIcons.scroll(),
                title: context.l10n.debug_workerLogsEmptyTitle,
                message: context.l10n.debug_workerLogsEmptyMessage,
                actionLabel: context.l10n.debug_refreshTooltip,
                onAction: () => context.read<WorkerLogsCubit>().loadLogs(),
              ),
            );
          }

          final groups = LogGroupedList.buildTiledGroups(context, logs);
          final displayedCount = logs.length;

          return TiledPageScaffold(
            title: title,
            collapseHeaderOnScroll: true,
            showBackButton: true,
            actions: [
              IconButtonSpec(
                icon: FilterIcon.get(state.hasActiveFilters),
                onPressed: () {
                  LogFilterSheet.show(
                    context: context,
                    cubit: context.read<WorkerLogsCubit>(),
                  );
                },
              ),
              IconButtonSpec(
                icon: PhosphorIcons.arrowsClockwise(),
                onPressed: () => context.read<WorkerLogsCubit>().loadLogs(),
                tooltip: context.l10n.debug_refreshTooltip,
              ),
            ],
            header: [
              [
                LogListSummary(
                  displayedCount: displayedCount,
                  totalCount: state.logsCount,
                ),
              ]
            ],
            groups: groups,
          );
        },
      ),
    );
  }
}

