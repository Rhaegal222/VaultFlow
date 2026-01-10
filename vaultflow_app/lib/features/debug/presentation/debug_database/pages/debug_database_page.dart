// lib/features/debug/presentation/debug_database/pages/debug_database_page.dart

import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:phosphor_flutter/phosphor_flutter.dart';
import 'package:vaultflow_app/app/presentation/pages/app_page.dart';
import 'package:vaultflow_app/common/widgets/app_bars/modern_app_bar.dart';
import 'package:vaultflow_app/common/widgets/controls/controls.dart';
import 'package:vaultflow_app/features/debug/presentation/debug_database/cubit/database_debug_cubit.dart';
import 'package:vaultflow_app/features/debug/presentation/debug_database/cubit/database_debug_state.dart';
import 'package:vaultflow_app/features/debug/presentation/debug_database/widgets/db/db_filter_sheet.dart';
import 'package:vaultflow_app/features/debug/presentation/debug_database/widgets/db/db_record.dart';
import 'package:vaultflow_app/features/debug/domain/entities/database_debug_info.dart';
import 'package:get_it/get_it.dart';
import 'package:vaultflow_app/core/localization/l10n_extensions.dart';

/// Pagina di ispezione del database locale.
class DebugDatabasePage extends StatelessWidget {
  const DebugDatabasePage({super.key});

  @override
  Widget build(BuildContext context) {
    return BlocProvider<DatabaseDebugCubit>(
      create: (_) => GetIt.I<DatabaseDebugCubit>()..initialize(),
      child: const DebugDatabaseView(),
    );
  }
}

class DebugDatabaseView extends StatelessWidget {
  const DebugDatabaseView({super.key});

  @override
  Widget build(BuildContext context) {
    final state = context.watch<DatabaseDebugCubit>().state;
    final cs = Theme.of(context).colorScheme;

    final hasActiveFilters = state is DatabaseDebugLoaded &&
        (state.info.selectedTable != null ||
            state.info.statusFilter != null ||
            state.info.visibleColumns.isNotEmpty);

    return TiledPageScaffold(
      title: context.l10n.debug_database_title,
      showBackButton: true,
      collapseHeaderOnScroll: true,
      onLoadNextPage: () {
        context.read<DatabaseDebugCubit>().nextPage();
      },
      actions: [
        IconButtonSpec(
          icon: PhosphorIcons.list(PhosphorIconsStyle.light),
          onPressed: () => _showFiltersSheet(context),
          tooltip: 'Filtri e Opzioni', // Consider localizing this if key exists
          color: hasActiveFilters ? cs.primary : null,
        ),
      ],
      groups: [
        [
          BlocBuilder<DatabaseDebugCubit, DatabaseDebugState>(
            builder: (context, state) {
              if (state is DatabaseDebugLoading) {
                return const Center(child: CircularProgressIndicator());
              }

              if (state is DatabaseDebugError) {
                return Center(
                  child: EmptyStateControl(
                    icon: PhosphorIcons.warningCircle(PhosphorIconsStyle.light),
                    title: context.l10n.common_error,
                    message: state.message,
                    actionLabel: context.l10n.retry,
                    onAction: () =>
                        context.read<DatabaseDebugCubit>().loadTables(),
                  ),
                );
              }

              if (state is DatabaseDebugLoaded) {
                return _buildContent(context, state.info, state.isLoadingMore);
              }

              return const SizedBox.shrink();
            },
          ),
        ],
      ],
    );
  }

  Future<void> _showFiltersSheet(BuildContext context) async {
    await DbFilterSheet.show(
      context: context,
      cubit: context.read<DatabaseDebugCubit>(),
    );
  }

  Widget _buildContent(
      BuildContext context, DatabaseDebugInfo info, bool isLoadingMore) {
    // Empty state quando nessuna tabella selezionata
    if (info.selectedTable == null) {
      return Center(
        child: EmptyStateControl(
          icon: PhosphorIcons.database(PhosphorIconsStyle.light),
          title: context.l10n.debug_database_selectTable,
          message: context.l10n.debug_database_selectTableMessage,
          actionLabel: context.l10n.debug_database_openFilters,
          onAction: () => _showFiltersSheet(context),
        ),
      );
    }

    // Empty state quando tabella vuota
    if (info.rows.isEmpty) {
      return Center(
        child: EmptyStateControl(
          icon: PhosphorIcons.tray(PhosphorIconsStyle.light),
          title: context.l10n.debug_database_noData,
          message:
              context.l10n.debug_database_noDataMessage(info.selectedTable!),
        ),
      );
    }

    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        ControlSection.builder(
          title: context.l10n.debug_database_records,
          trailing: Text(
            context.l10n.debug_database_recordsCount(info.rows.length),
            style: Theme.of(context).textTheme.bodySmall?.copyWith(
                  color: Theme.of(context).colorScheme.onSurfaceVariant,
                ),
          ),
          itemCount: info.rows.length,
          itemBuilder: (context, index) {
            return _buildRecordCard(context, info, index);
          },
        ),
        if (isLoadingMore) ...[
          const SizedBox(height: 16),
          const Center(child: CircularProgressIndicator()),
        ],
        const SizedBox(height: 32), // Bottom padding
      ],
    );
  }

  Widget _buildRecordCard(
      BuildContext context, DatabaseDebugInfo info, int index) {
    final row = info.rows[index];
    final theme = Theme.of(context);
    final cs = theme.colorScheme;

    // Crea fields dalle colonne visibili
    final fields = info.visibleColumns
        .where((key) => row.containsKey(key))
        .map((key) => DbField(key: key, value: row[key]))
        .toList();

    // Crea DbRecordData
    final data = DbRecordData(
      label: 'Record ${index + 1}',
      subtitle: '${fields.length} campi',
      color: index.isEven ? cs.primary : cs.tertiary,
      icon: Icons.table_rows,
      fields: fields,
    );

    return DbRecord(
      data: data,
      onCopyRow: () => _copyRow(row),
      onCopyValue: (key, value) => _copyValue(key, value),
    );
  }

  void _copyRow(Map<String, dynamic> row) {
    final text = row.entries.map((e) => '${e.key}: ${e.value}').join('\n');
    Clipboard.setData(ClipboardData(text: text));
  }

  void _copyValue(String key, dynamic value) {
    Clipboard.setData(ClipboardData(text: value.toString()));
  }
}

