import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:vaultflow_app/core/localization/l10n_extensions.dart';
import 'package:phosphor_flutter/phosphor_flutter.dart';
import 'package:vaultflow_app/common/widgets/common_widgets.dart';
import 'package:vaultflow_app/common/widgets/theme/colors/feature_colors.dart';
import 'package:vaultflow_app/features/debug/presentation/debug_database/cubit/database_debug_cubit.dart';
import 'package:vaultflow_app/features/debug/presentation/debug_database/cubit/database_debug_state.dart';
import 'package:vaultflow_app/features/debug/presentation/debug_database/widgets/db/db_column_selector.dart';
import 'package:vaultflow_app/features/debug/presentation/debug_database/widgets/db/db_query_executor.dart';
import 'package:vaultflow_app/features/debug/presentation/debug_database/widgets/db/db_table_selector.dart';

class DbFilterSheet {
  const DbFilterSheet._();

  static Future<void> show({
    required BuildContext context,
    required DatabaseDebugCubit cubit,
  }) async {
    await SheetScaffold.showSheet(
      context: context,
      builder: (sheetContext) => BlocProvider<DatabaseDebugCubit>.value(
        value: cubit,
        child: _DbFilterContent(sheetContext: sheetContext, cubit: cubit),
      ),
    );
  }
}

class _DbFilterContent extends StatefulWidget {
  final BuildContext sheetContext;
  final DatabaseDebugCubit cubit;

  const _DbFilterContent({
    required this.sheetContext,
    required this.cubit,
  });

  @override
  State<_DbFilterContent> createState() => _DbFilterContentState();
}

class _DbFilterContentState extends State<_DbFilterContent> {
  late TextEditingController _searchController;

  @override
  void initState() {
    super.initState();
    _searchController = TextEditingController();
    // Initialize controller with current search query from cubit
    final cubit = context.read<DatabaseDebugCubit>();
    if (cubit.state is DatabaseDebugLoaded) {
      _searchController.text =
          (cubit.state as DatabaseDebugLoaded).info.searchQuery;
    }
  }

  @override
  void dispose() {
    _searchController.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return BlocBuilder<DatabaseDebugCubit, DatabaseDebugState>(
      builder: (context, state) {
        if (state is! DatabaseDebugLoaded) {
          return const SizedBox.shrink();
        }

        final info = state.info;
        final theme = Theme.of(context);
        final cs = theme.colorScheme;

        final isTableSelected = info.selectedTable != null;
        final isColumnSelected = info.visibleColumns.isNotEmpty;

        return SheetScaffold(
          title: info.selectedTable ?? 'Database Debug',
          actionLabel: context.l10n.common_close,
          actionIcon: PhosphorIcons.x(PhosphorIconsStyle.light),
          onAction: () => Navigator.pop(context),
          children: [
            // Ricerca
            TextControl(
              prefixIcon:
                  Icon(PhosphorIcons.magnifyingGlass(PhosphorIconsStyle.light)),
              label: 'Cerca',
              controller: _searchController,
              placeholder: 'Cerca nei dati...',
              onChanged: (value) =>
                  context.read<DatabaseDebugCubit>().setSearchQuery(value),
            ),
            // Table selector
            StandardSelector(
              label: info.selectedTable ?? 'Seleziona tabella',
              icon: PhosphorIcons.database(PhosphorIconsStyle.light),
              color: isTableSelected
                  ? FeatureColors.getColorFor('blue', 2)
                  : cs.onSurfaceVariant,
              isSelected: isTableSelected,
              trailing: isTableSelected
                  ? IconButton(
                      icon: Icon(PhosphorIcons.trash(PhosphorIconsStyle.light),
                          color: Colors.red),
                      onPressed: () {
                        context.read<DatabaseDebugCubit>().selectTable(null);
                      },
                    )
                  : null,
              onTap: () => _showTableSelector(context, info),
            ),

            if (isTableSelected) ...[
              // Column selector
              StandardSelector(
                label: isColumnSelected
                    ? '${info.visibleColumns.length} colonne visibili'
                    : 'Seleziona colonne',
                icon: PhosphorIcons.table(PhosphorIconsStyle.light),
                color: isColumnSelected
                    ? FeatureColors.getColorFor('green', 2)
                    : cs.onSurfaceVariant,
                isSelected: isColumnSelected,
                onTap: () => _showColumnSelector(context, info),
              ),

              // Status filter (if available)
              if (info.availableStatuses.isNotEmpty)
                StandardSelector(
                  label: 'Filtra per stato',
                  value: info.statusFilter?.replaceAll('_', ' ').toUpperCase(),
                  icon: PhosphorIcons.funnel(PhosphorIconsStyle.light),
                  color: info.statusFilter != null
                      ? _getColorForStatus(info.statusFilter!)
                      : cs.onSurfaceVariant,
                  isSelected: info.statusFilter != null,
                  trailing: info.statusFilter != null
                      ? IconButton(
                          icon: Icon(
                              PhosphorIcons.trash(PhosphorIconsStyle.light),
                              color: Colors.red),
                          onPressed: () {
                            context
                                .read<DatabaseDebugCubit>()
                                .setStatusFilter(null);
                          },
                        )
                      : null,
                  onTap: () => _showStatusSheet(context, info),
                ),

              // Actions
              ControlRow(
                children: [
                  StandardSelector(
                    label: 'Query SQL',
                    icon: PhosphorIcons.code(PhosphorIconsStyle.light),
                    color: FeatureColors.getColorFor('purple', 2),
                    isSelected: false,
                    onTap: () => _showQueryExecutor(context),
                  ),
                  if (isColumnSelected)
                    StandardSelector(
                      label: 'CSV',
                      icon: PhosphorIcons.export(PhosphorIconsStyle.light),
                      color: FeatureColors.getColorFor('orange', 2),
                      isSelected: false,
                      onTap: () async {
                        final result = await context
                            .read<DatabaseDebugCubit>()
                            .exportData();
                        if (context.mounted) {
                          if (result == null) {
                            ScaffoldMessenger.of(context).showSnackBar(
                              const SnackBar(
                                  content: Text('CSV copiato negli appunti')),
                            );
                            Navigator.pop(context);
                          } else {
                            ScaffoldMessenger.of(context).showSnackBar(
                              SnackBar(
                                content: Text(result),
                                backgroundColor:
                                    Theme.of(context).colorScheme.error,
                              ),
                            );
                          }
                        }
                      },
                    ),
                ],
              ),

              // Reset database
              StandardSelector(
                label: 'Reset Database',
                icon: PhosphorIcons.trash(PhosphorIconsStyle.light),
                color: cs.error,
                isSelected: false,
                onTap: () => _confirmReset(context),
              ),
            ],
          ],
        );
      },
    );
  }

  void _showStatusSheet(BuildContext context, info) {
    final rootContext = widget.sheetContext;
    final cubit = widget.cubit;

    Navigator.of(rootContext).pop();

    SheetScaffold.showSheet(
      context: rootContext,
      builder: (sheetContext) => _StatusSelectionSheet(
        statuses: info.availableStatuses,
        selectedStatus: info.statusFilter,
        onStatusSelected: (status) {
          cubit.setStatusFilter(status);
        },
        onBack: () {
          Navigator.of(sheetContext).pop();
          Future.delayed(const Duration(milliseconds: 50), () {
            if (rootContext.mounted) {
              DbFilterSheet.show(context: rootContext, cubit: cubit);
            }
          });
        },
      ),
    );
  }

  Color _getColorForStatus(String status) {
    switch (status) {
      case 'pending_start':
      case 'pending_stop':
        return FeatureColors.getColorFor('orange', 2);
      case 'synced':
        return FeatureColors.getColorFor('green', 2);
      case 'failed':
        return FeatureColors.getColorFor('red', 2);
      case 'synced_reference':
        return FeatureColors.getColorFor('blue', 2);
      default:
        return Colors.grey;
    }
  }

  Future<void> _showTableSelector(BuildContext context, info) async {
    final rootContext = widget.sheetContext;
    final cubit = widget.cubit;

    Navigator.of(rootContext).pop();

    final selectedTable = await DbTableSelector.showSheet(
      context: rootContext,
      tableNames:
          info.tables.map<String>((dynamic t) => t.name as String).toList(),
      currentValue: info.selectedTable,
      title: 'Seleziona Tabella',
      sectionHeader: 'Tabelle Database',
    );

    if (selectedTable != null || info.selectedTable != null) {
      cubit.selectTable(selectedTable);
    }

    // Re-show filter sheet
    await Future.delayed(const Duration(milliseconds: 50));
    if (rootContext.mounted) {
      await DbFilterSheet.show(context: rootContext, cubit: cubit);
    }
  }

  Future<void> _showColumnSelector(BuildContext context, info) async {
    final rootContext = widget.sheetContext;
    final cubit = widget.cubit;

    Navigator.of(rootContext).pop();

    final selected = await DbColumnSelector.show(
      context: rootContext,
      availableColumns: info.allColumns,
      visibleColumns: info.visibleColumns,
    );

    if (selected != null) {
      cubit.updateVisibleColumns(selected);
    }

    // Re-show filter sheet
    await Future.delayed(const Duration(milliseconds: 50));
    if (rootContext.mounted) {
      await DbFilterSheet.show(context: rootContext, cubit: cubit);
    }
  }

  Future<void> _showQueryExecutor(BuildContext context) async {
    final rootContext = widget.sheetContext;
    final cubit = widget.cubit;

    Navigator.of(rootContext).pop();

    await DbQueryExecutor.show(rootContext);

    // Re-show filter sheet
    await Future.delayed(const Duration(milliseconds: 50));
    if (rootContext.mounted) {
      await DbFilterSheet.show(context: rootContext, cubit: cubit);
    }
  }

  Future<void> _confirmReset(BuildContext context) async {
    final cubit = context.read<DatabaseDebugCubit>();
    Navigator.pop(context); // Chiude il sheet

    final confirmed = await ControlDialog.showConfirmation(
      context,
      title: 'Reset Database',
      message: 'Vuoi cancellare tutti i dati sincronizzati?',
      confirmText: 'Reset',
      isDestructive: true,
    );

    if (confirmed) {
      cubit.resetDatabase();
    }
  }
}

/// Status selection sheet
class _StatusSelectionSheet extends StatelessWidget {
  final List<String> statuses;
  final String? selectedStatus;
  final ValueChanged<String?> onStatusSelected;
  final VoidCallback onBack;

  const _StatusSelectionSheet({
    required this.statuses,
    required this.selectedStatus,
    required this.onStatusSelected,
    required this.onBack,
  });

  @override
  Widget build(BuildContext context) {
    return SheetScaffold(
      title: 'Filtra per stato',
      actionLabel: 'Indietro',
      actionIcon: PhosphorIcons.arrowLeft(PhosphorIconsStyle.light),
      onAction: onBack,
      children: [
        ...statuses.map((status) {
          final isSelected = selectedStatus == status;
          return StandardSelector(
            label: status.replaceAll('_', ' ').toUpperCase(),
            icon: _getIconForStatus(status),
            color: _getColorForStatus(status),
            isSelected: isSelected,
            onTap: () {
              onStatusSelected(isSelected ? null : status);
              onBack();
            },
          );
        }),
      ],
    );
  }

  IconData _getIconForStatus(String status) {
    switch (status) {
      case 'pending_start':
        return PhosphorIcons.clock(PhosphorIconsStyle.light);
      case 'pending_stop':
        return PhosphorIcons.hourglass(PhosphorIconsStyle.light);
      case 'synced':
        return PhosphorIcons.checkCircle(PhosphorIconsStyle.light);
      case 'failed':
        return PhosphorIcons.xCircle(PhosphorIconsStyle.light);
      case 'synced_reference':
        return PhosphorIcons.link(PhosphorIconsStyle.light);
      default:
        return PhosphorIcons.funnel(PhosphorIconsStyle.light);
    }
  }

  Color _getColorForStatus(String status) {
    switch (status) {
      case 'pending_start':
      case 'pending_stop':
        return FeatureColors.getColorFor('orange', 2);
      case 'synced':
        return FeatureColors.getColorFor('green', 2);
      case 'failed':
        return FeatureColors.getColorFor('red', 2);
      case 'synced_reference':
        return FeatureColors.getColorFor('blue', 2);
      default:
        return Colors.grey;
    }
  }
}

