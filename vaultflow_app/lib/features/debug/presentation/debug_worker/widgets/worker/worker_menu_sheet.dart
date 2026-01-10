import 'package:flutter/material.dart';
import 'package:vaultflow_app/common/widgets/common_widgets.dart';
import 'package:phosphor_flutter/phosphor_flutter.dart';
import 'package:vaultflow_app/core/localization/l10n_extensions.dart';
import 'package:vaultflow_app/features/debug/presentation/debug_worker/widgets/worker/worker_stats_overview.dart';

/// Menu sheet for worker debug actions
class WorkerMenuSheet {
  const WorkerMenuSheet._();

  static Future<void> show({
    required BuildContext context,
    required VoidCallback onDeleteAll,
    required ValueChanged<String> onSearchChanged,
    // Stats data for the overview
    required int totalWorkers,
    required int scheduledWorkers,
    required int totalExecutions,
    String? lastExecution,
  }) async {
    await SheetScaffold.showSheet(
      context: context,
      builder: (sheetCtx) {
        return _MenuContent(
          onDeleteAll: onDeleteAll,
          onSearchChanged: onSearchChanged,
          totalWorkers: totalWorkers,
          scheduledWorkers: scheduledWorkers,
          totalExecutions: totalExecutions,
          lastExecution: lastExecution,
        );
      },
    );
  }
}

class _MenuContent extends StatefulWidget {
  final VoidCallback onDeleteAll;
  final ValueChanged<String> onSearchChanged;
  final int totalWorkers;
  final int scheduledWorkers;
  final int totalExecutions;
  final String? lastExecution;

  const _MenuContent({
    required this.onDeleteAll,
    required this.onSearchChanged,
    required this.totalWorkers,
    required this.scheduledWorkers,
    required this.totalExecutions,
    this.lastExecution,
  });

  @override
  State<_MenuContent> createState() => _MenuContentState();
}

class _MenuContentState extends State<_MenuContent> {
  final TextEditingController _searchController = TextEditingController();

  @override
  void dispose() {
    _searchController.dispose();
    super.dispose();
  }

  void _onSearchChanged(String value) {
    widget.onSearchChanged(value);
  }

  @override
  Widget build(BuildContext context) {
    return SheetScaffold(
      title: context.l10n.debug_workerMenuTitle,
      actionLabel: context.l10n.common_cancel,
      actionIcon: PhosphorIcons.x(PhosphorIconsStyle.light),
      onAction: () => Navigator.pop(context),
      children: [
        // Worker stats overview at the top
        WorkerStatsOverview(
          totalWorkers: widget.totalWorkers,
          scheduledWorkers: widget.scheduledWorkers,
          totalExecutions: widget.totalExecutions,
          lastExecution: widget.lastExecution,
        ),
        // Search field
        TextControl(
          label: 'Cerca Worker',
          placeholder: 'Inserisci nome worker...',
          prefixIcon:
              Icon(PhosphorIcons.magnifyingGlass(PhosphorIconsStyle.light)),
          controller: _searchController,
          onChanged: _onSearchChanged,
        ),
        // Delete all workers action
        ControlButton(
          label: context.l10n.debug_deleteAllWorkers,
          icon: PhosphorIcons.trash(PhosphorIconsStyle.light),
          isDestructive: true,
          height: 48,
          onPressed: () {
            Navigator.pop(context);
            widget.onDeleteAll();
          },
        ),
      ],
    );
  }
}

