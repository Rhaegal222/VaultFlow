// lib/features/debug/presentation/debug_logs/pages/debug_logs_page.dart

import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:get_it/get_it.dart';
import 'package:vaultflow_app/app/presentation/pages/app_page.dart';
import 'package:vaultflow_app/common/widgets/app_bars/modern_app_bar.dart';
import 'package:vaultflow_app/common/widgets/controls/display/empty_state_control.dart';
import 'package:vaultflow_app/core/localization/l10n_extensions.dart';
import 'package:vaultflow_app/features/debug/presentation/debug_logs/cubit/log_debug_cubit.dart';
import 'package:vaultflow_app/features/debug/presentation/debug_logs/cubit/log_debug_state.dart';
import 'package:vaultflow_app/features/debug/presentation/debug_logs/widgets/log_filter_sheet.dart';
import 'package:vaultflow_app/common/widgets/controls/display/filter_icon.dart';
import 'package:vaultflow_app/features/debug/presentation/widgets/log_grouped_list.dart';

import 'package:vaultflow_app/features/debug/presentation/widgets/log_list_summary.dart';
import 'package:phosphor_flutter/phosphor_flutter.dart';

class DebugLogsPage extends StatefulWidget {
  const DebugLogsPage({super.key});

  @override
  State<DebugLogsPage> createState() => _DebugLogsPageState();
}

class _DebugLogsPageState extends State<DebugLogsPage> {
  @override
  Widget build(BuildContext context) {
    return BlocProvider(
      create: (context) => GetIt.I<LogDebugCubit>()..loadLogs(),
      child: BlocConsumer<LogDebugCubit, LogDebugState>(
        listener: (context, state) {
          if (state.status == LogDebugStatus.failure) {
            ScaffoldMessenger.of(context).showSnackBar(
              SnackBar(
                content: Text(state.errorMessage ?? context.l10n.common_error),
                action: SnackBarAction(
                  label: context.l10n.retry,
                  onPressed: () => context.read<LogDebugCubit>().loadLogs(),
                ),
              ),
            );
          }
        },
        builder: (context, state) {
          final isLoading =
              state.status == LogDebugStatus.loading && state.logs.isEmpty;

          if (isLoading) {
            return PageScaffold(
              title: context.l10n.debug_logs_title,
              body: const Center(child: CircularProgressIndicator()),
              showBackButton: true,
            );
          }

          // If empty and no filters, or just empty results
          if (state.logs.isEmpty && state.status == LogDebugStatus.success) {
            return PageScaffold(
              title: context.l10n.debug_logs_title,
              showBackButton: true,
              actions: [
                IconButtonSpec(
                  icon: FilterIcon.get(state.hasActiveFilters),
                  onPressed: () => LogFilterSheet.show(
                    context: context,
                    cubit: context.read<LogDebugCubit>(),
                  ),
                ),
                IconButtonSpec(
                  icon: PhosphorIcons.arrowsClockwise(),
                  onPressed: () => context.read<LogDebugCubit>().loadLogs(),
                ),
              ],
              body: EmptyStateControl(
                title: context.l10n.debug_workerLogsEmptyTitle,
                message: context.l10n.debug_workerLogsEmptyMessage,
                icon: PhosphorIcons.scroll(),
                actionLabel: context.l10n.debug_refreshTooltip,
                onAction: () => context.read<LogDebugCubit>().loadLogs(),
              ),
            );
          }

          final groups = LogGroupedList.buildTiledGroups(context, state.logs);

          return TiledPageScaffold(
            title: context.l10n.debug_logs_title,
            collapseHeaderOnScroll: true,
            showBackButton: true,
            actions: [
              IconButtonSpec(
                icon: FilterIcon.get(state.hasActiveFilters),
                onPressed: () => LogFilterSheet.show(
                  context: context,
                  cubit: context.read<LogDebugCubit>(),
                ),
              ),
              IconButtonSpec(
                icon: PhosphorIcons.arrowsClockwise(),
                onPressed: () => context.read<LogDebugCubit>().loadLogs(),
              ),
            ],
            header: [
              [
                LogListSummary(
                  displayedCount: state.logs.length,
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

