import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:phosphor_flutter/phosphor_flutter.dart';
import 'package:vaultflow_app/common/widgets/common_widgets.dart';
import 'package:vaultflow_app/core/localization/l10n_extensions.dart';
import 'package:vaultflow_app/features/debug/domain/enums/log_filter.dart';
import 'package:vaultflow_app/features/debug/domain/enums/log_sort_order_enum.dart';
import 'package:vaultflow_app/features/debug/presentation/common/log_cubit_base.dart';

class LogFilterSheet {
  const LogFilterSheet._();

  static Future<void> show<S extends LogStateInterface>({
    required BuildContext context,
    required LogCubitInterface<S> cubit,
  }) async {
    await SheetScaffold.showSheet(
      context: context,
      builder: (sheetCtx) {
        return BlocProvider<LogCubitInterface<S>>.value(
          value: cubit,
          child: _FilterContent<S>(
            sheetContext: sheetCtx,
            cubit: cubit,
            parentContext: context,
          ),
        );
      },
    );
  }
}

class _FilterContent<S extends LogStateInterface> extends StatefulWidget {
  final BuildContext sheetContext;
  final LogCubitInterface<S> cubit;
  final BuildContext parentContext;

  const _FilterContent({
    required this.sheetContext,
    required this.cubit,
    required this.parentContext,
  });

  @override
  State<_FilterContent<S>> createState() => _FilterContentState<S>();
}

class _FilterContentState<S extends LogStateInterface>
    extends State<_FilterContent<S>> {
  late final TextEditingController _searchController;
  late Set<LogFilter> _localFilterLevels;
  late LogSortOrder _localSortOrder;
  late DateTime? _localFromDate;
  late DateTime? _localToDate;
  late int _localLogLimit;

  bool get _hasActiveFilters {
    return _localFilterLevels.isNotEmpty ||
        _searchController.text.isNotEmpty ||
        // _localFromDate != null ||
        // _localToDate != null ||
        _localLogLimit != 100;
  }

  @override
  void initState() {
    super.initState();
    final cubit = context.read<LogCubitInterface<S>>();
    final state = cubit.state;

    if (state.isSuccess) {
      _searchController = TextEditingController(text: state.searchQuery);
      _localFilterLevels = Set<LogFilter>.from(state.filterLevels);
      _localSortOrder = state.sortOrder;
      _localFromDate = state.fromDate;
      _localToDate = state.toDate;
      _localLogLimit = state.logsLimit;
    } else {
      _searchController = TextEditingController();
      _localFilterLevels = {};
      _localSortOrder = LogSortOrder.dateDesc;
      _localFromDate = null;
      _localToDate = null;
      _localLogLimit = 100;
    }
  }

  @override
  void dispose() {
    _searchController.dispose();
    super.dispose();
  }

  void _resetAllFilters() {
    if (!mounted) return;
    setState(() {
      _searchController.clear();
      _localFilterLevels = {};
      _localSortOrder = LogSortOrder.dateDesc;
      _localFromDate = null;
      _localToDate = null;
      _localLogLimit = 100;
    });
    final cubit = context.read<LogCubitInterface<S>>();
    cubit.clearFilters();
  }

  String _getLevelsLabel() {
    if (_localFilterLevels.isEmpty) return '';
    if (_localFilterLevels.length == 1) {
      return _localFilterLevels.first.label;
    }
    return context.l10n.debug_filter_selectedCount(_localFilterLevels.length);
  }

  void _showLogLevelSheet() {
    final rootContext = widget.sheetContext;
    final parentContext = widget.parentContext;
    final cubit = widget.cubit;

    // Pop the current filter sheet
    Navigator.of(rootContext).pop();

    // Show the log level selection sheet
    SheetScaffold.showSheet(
      context: parentContext,
      builder: (sheetContext) => MultiSelectorSheet<LogFilter>(
        title: 'Log Level',
        backLabel: context.l10n.common_back,
        applyLabel: context.l10n.common_confirm,
        searchLabel: context.l10n.debug_filter_searchLabel,
        searchPlaceholder: context.l10n.debug_filter_searchPlaceholder,
        items: LogFilter.values.where((l) => l != LogFilter.all).toList(),
        selectedIds: _localFilterLevels.map((l) => l.index).toList(),
        labelBuilder: (l) => l.label,
        idBuilder: (l) => l.index,
        itemIconBuilder: (l) => l.icon,
        itemColorBuilder: (l) => l.color,
        onSelectionChanged: (selectedIndices) {
          final newLevels =
              selectedIndices.map((i) => LogFilter.values[i]).toSet();
          cubit.setFilterLevels(newLevels);
        },
        onBack: () {
          // Re-show the filter sheet
          LogFilterSheet.show<S>(context: parentContext, cubit: cubit);
        },
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final cs = theme.colorScheme;

    return SheetScaffold(
      title: context.l10n.debug_logs_filter,
      actionLabel: context.l10n.debug_selection_sheetReset,
      actionIcon: PhosphorIcons.trash(PhosphorIconsStyle.light),
      onAction: _hasActiveFilters ? _resetAllFilters : null,
      children: [
        // Search
        TextControl(
          label: context.l10n.debug_filter_searchLabel,
          controller: _searchController,
          placeholder: context.l10n.debug_filter_searchPlaceholder,
          onChanged: (value) {
            context.read<LogCubitInterface<S>>().setSearchQuery(value);
            setState(() {});
          },
          prefixIcon:
              Icon(PhosphorIcons.magnifyingGlass(PhosphorIconsStyle.light)),
          suffixIcon: _searchController.text.isNotEmpty
              ? IconButton(
                  icon: Icon(PhosphorIcons.x(PhosphorIconsStyle.light)),
                  onPressed: () {
                    _searchController.clear();
                    context.read<LogCubitInterface<S>>().setSearchQuery('');
                    setState(() {});
                  },
                )
              : null,
        ),

        // Sort order
        ControlRow(
          children: [
            StandardSelector(
              label: context.l10n.debug_filter_sortNewest,
              icon: PhosphorIcons.arrowDown(PhosphorIconsStyle.light),
              color: cs.primary,
              isSelected: _localSortOrder == LogSortOrder.dateDesc,
              onTap: () {
                setState(() => _localSortOrder = LogSortOrder.dateDesc);
                context
                    .read<LogCubitInterface<S>>()
                    .setSortOrder(LogSortOrder.dateDesc);
              },
            ),
            StandardSelector(
              label: context.l10n.debug_filter_sortOldest,
              icon: PhosphorIcons.arrowUp(PhosphorIconsStyle.light),
              color: cs.primary,
              isSelected: _localSortOrder == LogSortOrder.dateAsc,
              onTap: () {
                setState(() => _localSortOrder = LogSortOrder.dateAsc);
                context
                    .read<LogCubitInterface<S>>()
                    .setSortOrder(LogSortOrder.dateAsc);
              },
            ),
          ],
        ),

        // Log level filter - shows selected levels, taps opens multi-select sheet
        StandardSelector(
          label: context.l10n.debug_filter_logLevelLabel,
          value: _getLevelsLabel().isNotEmpty ? _getLevelsLabel() : null,
          icon: _localFilterLevels.isNotEmpty
              ? _localFilterLevels.first.icon
              : PhosphorIcons.listBullets(PhosphorIconsStyle.light),
          color:
              _localFilterLevels.isNotEmpty ? cs.primary : cs.onSurfaceVariant,
          isSelected: _localFilterLevels.isNotEmpty,
          trailing: _localFilterLevels.isNotEmpty
              ? IconButton(
                  icon: Icon(PhosphorIcons.trash(PhosphorIconsStyle.light),
                      color: Colors.red),
                  onPressed: () {
                    setState(() => _localFilterLevels = {});
                    context.read<LogCubitInterface<S>>().setFilterLevels({});
                  },
                )
              : null,
          onTap: _showLogLevelSheet,
        ),

        // Date filter
        ControlRow(
          children: [
            StandardSelector(
              label: context.l10n.debug_filter_fromDateLabel,
              value: _localFromDate != null
                  ? '${_localFromDate!.day.toString().padLeft(2, '0')}/${_localFromDate!.month.toString().padLeft(2, '0')}/${_localFromDate!.year}'
                  : null,
              icon: PhosphorIcons.calendar(PhosphorIconsStyle.light),
              color: _localFromDate != null ? cs.primary : cs.onSurfaceVariant,
              isSelected: _localFromDate != null,
              trailing: _localFromDate != null
                  ? IconButton(
                      icon: Icon(PhosphorIcons.trash(PhosphorIconsStyle.light),
                          color: Colors.red),
                      onPressed: () {
                        setState(() => _localFromDate = null);
                        context.read<LogCubitInterface<S>>().setFromDate(null);
                      },
                    )
                  : Icon(PhosphorIcons.pencilSimple(PhosphorIconsStyle.light)),
              onTap: () async {
                final date = await const DefaultDatePickerAdapter().show(
                  context,
                  initialDate: _localFromDate ?? DateTime.now(),
                );
                if (date != null) {
                  setState(() => _localFromDate = date);
                  context.read<LogCubitInterface<S>>().setFromDate(date);
                }
              },
            ),
            StandardSelector(
              label: context.l10n.debug_filter_toDateLabel,
              value: _localToDate != null
                  ? '${_localToDate!.day.toString().padLeft(2, '0')}/${_localToDate!.month.toString().padLeft(2, '0')}/${_localToDate!.year}'
                  : null,
              icon: PhosphorIcons.calendar(PhosphorIconsStyle.light),
              color: _localToDate != null ? cs.primary : cs.onSurfaceVariant,
              isSelected: _localToDate != null,
              trailing: _localToDate != null
                  ? IconButton(
                      icon: Icon(PhosphorIcons.trash(PhosphorIconsStyle.light),
                          color: Colors.red),
                      onPressed: () {
                        setState(() => _localToDate = null);
                        context.read<LogCubitInterface<S>>().setToDate(null);
                      },
                    )
                  : Icon(PhosphorIcons.pencilSimple(PhosphorIconsStyle.light)),
              onTap: () async {
                final date = await const DefaultDatePickerAdapter().show(
                  context,
                  initialDate: _localToDate ?? DateTime.now(),
                );
                if (date != null) {
                  setState(() => _localToDate = date);
                  context.read<LogCubitInterface<S>>().setToDate(date);
                }
              },
            ),
          ],
        ),

        // Log limit slider
        Slider(
          value: _localLogLimit.toDouble(),
          min: 10,
          max: 1000,
          divisions: 99,
          label: context.l10n.debug_filter_limitLabel(_localLogLimit),
          onChanged: (value) {
            setState(() {
              _localLogLimit = value.toInt();
            });
            context.read<LogCubitInterface<S>>().setLogLimit(_localLogLimit);
          },
        ),

        // Actions
        ControlButton(
          label: context.l10n.debug_clearLogs,
          icon: PhosphorIcons.broom(PhosphorIconsStyle.light),
          onPressed: () => _confirmClearLogs(context),
          isDestructive: true,
          variant: ButtonVariant.filled,
          height: 56.0,
        ),
      ],
    );
  }

  Future<void> _confirmClearLogs(BuildContext context) async {
    final confirmed = await ControlDialog.showConfirmation(
      context,
      title: context.l10n.debug_clearLogs,
      message: context.l10n.debug_clearLogsConfirmation,
      confirmText: context.l10n.debug_clearLogs,
      isDestructive: true,
    );

    if (confirmed && context.mounted) {
      await context.read<LogCubitInterface<S>>().clearLogs();
    }
  }
}
