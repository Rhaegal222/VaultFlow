import 'package:flutter/material.dart';
import 'package:vaultflow_app/common/widgets/common_widgets.dart';
import 'package:phosphor_flutter/phosphor_flutter.dart';
import 'package:vaultflow_app/features/permissions/domain/enums/permission_status_enum.dart';
import 'package:vaultflow_app/features/permissions/domain/enums/permission_sort.dart';
import 'package:vaultflow_app/core/localization/l10n_extensions.dart';

/// Filter sheet for Employees Permissions page with employee search
class EmployeesPermissionsFilterSheet {
  const EmployeesPermissionsFilterSheet._();

  static Future<void> show({
    required BuildContext context,
    required bool hasActiveFilters,
    required PermissionStatus? selectedFilter,
    required String? search,
    required bool showPast,
    required DateTime? startDate,
    required DateTime? endDate,
    required PermissionSort sort,
    required bool directCollaboratorsOnly,
    required bool isPendingOnly,
    required bool isDailyView,
    required bool canHandleDirectCollaborators,
    required ValueChanged<bool> onShowPastChanged,
    required ValueChanged<bool> onOnlyDirectCollaboratorsChanged,
    required ValueChanged<PermissionStatus?> onFilterChanged,
    required ValueChanged<String> onSearchChanged,
    required ValueChanged<DateTime?> onStartDateChanged,
    required ValueChanged<DateTime?> onEndDateChanged,
    required ValueChanged<PermissionSort> onSortChanged,
    VoidCallback? onReset,
  }) async {
    // Store original context for reopening sheets
    final originalContext = context;

    await SheetScaffold.showSheet(
      context: context,
      builder: (sheetCtx) {
        return _FilterContent(
          originalContext: originalContext,
          sheetContext: sheetCtx,
          hasActiveFilters: hasActiveFilters,
          selectedFilter: selectedFilter,
          search: search ?? '',
          showPast: showPast,
          startDate: startDate,
          endDate: endDate,
          sort: sort,
          directCollaboratorsOnly: directCollaboratorsOnly,
          isPendingOnly: isPendingOnly,
          isDailyView: isDailyView,
          canHandleDirectCollaborators: canHandleDirectCollaborators,
          onShowPastChanged: onShowPastChanged,
          onOnlyDirectCollaboratorsChanged: onOnlyDirectCollaboratorsChanged,
          onFilterChanged: onFilterChanged,
          onSearchChanged: onSearchChanged,
          onStartDateChanged: onStartDateChanged,
          onEndDateChanged: onEndDateChanged,
          onSortChanged: onSortChanged,
          onReset: onReset,
        );
      },
    );
  }
}

class _FilterContent extends StatefulWidget {
  final BuildContext originalContext;
  final BuildContext sheetContext;
  final bool hasActiveFilters;
  final PermissionStatus? selectedFilter;
  final String search;
  final bool showPast;
  final DateTime? startDate;
  final DateTime? endDate;
  final PermissionSort sort;
  final bool directCollaboratorsOnly;
  final bool isPendingOnly;
  final bool isDailyView;
  final bool canHandleDirectCollaborators;
  final ValueChanged<bool> onShowPastChanged;
  final ValueChanged<bool> onOnlyDirectCollaboratorsChanged;
  final ValueChanged<PermissionStatus?> onFilterChanged;
  final ValueChanged<String> onSearchChanged;
  final ValueChanged<DateTime?> onStartDateChanged;
  final ValueChanged<DateTime?> onEndDateChanged;
  final ValueChanged<PermissionSort> onSortChanged;
  final VoidCallback? onReset;

  const _FilterContent({
    required this.originalContext,
    required this.sheetContext,
    required this.hasActiveFilters,
    required this.selectedFilter,
    required this.search,
    required this.showPast,
    required this.startDate,
    required this.endDate,
    required this.sort,
    required this.directCollaboratorsOnly,
    required this.isPendingOnly,
    required this.isDailyView,
    required this.canHandleDirectCollaborators,
    required this.onShowPastChanged,
    required this.onOnlyDirectCollaboratorsChanged,
    required this.onFilterChanged,
    required this.onSearchChanged,
    required this.onStartDateChanged,
    required this.onEndDateChanged,
    required this.onSortChanged,
    this.onReset,
  });

  @override
  State<_FilterContent> createState() => _FilterContentState();
}

class _FilterContentState extends State<_FilterContent> {
  late final TextEditingController _searchController;
  late PermissionStatus? _localSelectedFilter;
  late bool _localShowPast;
  late DateTime? _localStartDate;
  late DateTime? _localEndDate;
  late PermissionSort _localSort;
  late bool _localOnlyDirectCollaborators;

  bool get _hasActiveFilters {
    return _localSelectedFilter != null ||
        (!widget.isDailyView &&
            (_localStartDate != null || _localEndDate != null)) ||
        (!widget.isDailyView && _localShowPast) ||
        (!widget.isPendingOnly && _localOnlyDirectCollaborators) ||
        _searchController.text.isNotEmpty;
  }

  @override
  void initState() {
    super.initState();
    _searchController = TextEditingController(text: widget.search);
    _localSelectedFilter = widget.selectedFilter;
    _localShowPast = widget.showPast;
    _localStartDate = widget.startDate;
    _localEndDate = widget.endDate;
    _localSort = widget.sort;
    _localOnlyDirectCollaborators = widget.directCollaboratorsOnly;
  }

  @override
  void dispose() {
    _searchController.dispose();
    super.dispose();
  }

  void _resetAllFilters() {
    setState(() {
      _localSelectedFilter = null;
      _localShowPast = false;
      _localStartDate = null;
      _localEndDate = null;
      _searchController.clear();
      _localSort = PermissionSort.newest;
      _localOnlyDirectCollaborators = true;
    });
    widget.onReset?.call();
  }

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final cs = theme.colorScheme;

    return SheetScaffold(
      title: context.l10n.permissions_filterSheetTitle,
      actionLabel: _hasActiveFilters
          ? context.l10n.permissions_filterReset
          : context.l10n.common_close,
      actionIcon: _hasActiveFilters
          ? PhosphorIcons.trash(PhosphorIconsStyle.light)
          : PhosphorIcons.x(PhosphorIconsStyle.light),
      onAction:
          _hasActiveFilters ? _resetAllFilters : Navigator.of(context).pop,
      children: [
        // Search
        TextControl(
          prefixIcon:
              Icon(PhosphorIcons.magnifyingGlass(PhosphorIconsStyle.light)),
          label: context.l10n.permissions_searchEmployee,
          controller: _searchController,
          placeholder: context.l10n.permissions_searchEmployeePlaceholder,
          onChanged: (value) {
            widget.onSearchChanged(value);
          },
        ),
        ControlRow(
          children: [
            StandardSelector(
              label: context.l10n.permissions_sortNewest,
              icon: PhosphorIcons.arrowDown(PhosphorIconsStyle.light),
              color: cs.primary,
              isSelected: _localSort == PermissionSort.newest,
              onTap: () {
                setState(() => _localSort = PermissionSort.newest);
                widget.onSortChanged(PermissionSort.newest);
              },
            ),
            StandardSelector(
              label: context.l10n.permissions_sortOldest,
              icon: PhosphorIcons.arrowUp(PhosphorIconsStyle.light),
              color: cs.primary,
              isSelected: _localSort == PermissionSort.oldest,
              onTap: () {
                setState(() => _localSort = PermissionSort.oldest);
                widget.onSortChanged(PermissionSort.oldest);
              },
            ),
          ],
        ),
        StandardSelector(
          label: context.l10n.permissions_filterByStatus,
          value: _localSelectedFilter != null
              ? _getStatusLabel(context, _localSelectedFilter)
              : null,
          icon: _getStatusIcon(_localSelectedFilter),
          color: _getStatusColor(_localSelectedFilter),
          isSelected: _localSelectedFilter != null,
          trailing: _localSelectedFilter != null
              ? IconButton(
                  icon: Icon(PhosphorIcons.trash(PhosphorIconsStyle.light),
                      color: Colors.red),
                  onPressed: () {
                    setState(() => _localSelectedFilter = null);
                    widget.onFilterChanged(null);
                  },
                )
              : null,
          onTap: _showStatusSheet,
        ),
        if (!widget.isDailyView)
          ControlRow(
            children: [
              StandardSelector(
                label: context.l10n.permissions_filterDateFrom,
                value: _localStartDate != null
                    ? '${_localStartDate!.day.toString().padLeft(2, '0')}/${_localStartDate!.month.toString().padLeft(2, '0')}/${_localStartDate!.year}'
                    : null,
                icon: PhosphorIcons.calendar(PhosphorIconsStyle.light),
                color:
                    _localStartDate != null ? cs.primary : cs.onSurfaceVariant,
                isSelected: _localStartDate != null,
                trailing: _localStartDate != null
                    ? IconButton(
                        icon: Icon(
                            PhosphorIcons.trash(PhosphorIconsStyle.light),
                            color: Colors.red),
                        onPressed: () {
                          setState(() => _localStartDate = null);
                          widget.onStartDateChanged(null);
                        },
                      )
                    : Icon(
                        PhosphorIcons.pencilSimple(PhosphorIconsStyle.light)),
                onTap: () async {
                  final date = await const DefaultDatePickerAdapter().show(
                    context,
                    initialDate: _localStartDate ?? DateTime.now(),
                  );
                  if (date != null) {
                    setState(() => _localStartDate = date);
                    widget.onStartDateChanged(date);
                  }
                },
              ),
              StandardSelector(
                label: context.l10n.permissions_filterDateTo,
                value: _localEndDate != null
                    ? '${_localEndDate!.day.toString().padLeft(2, '0')}/${_localEndDate!.month.toString().padLeft(2, '0')}/${_localEndDate!.year}'
                    : null,
                icon: PhosphorIcons.calendar(PhosphorIconsStyle.light),
                color: _localEndDate != null ? cs.primary : cs.onSurfaceVariant,
                isSelected: _localEndDate != null,
                trailing: _localEndDate != null
                    ? IconButton(
                        icon: Icon(
                            PhosphorIcons.trash(PhosphorIconsStyle.light),
                            color: Colors.red),
                        onPressed: () {
                          setState(() => _localEndDate = null);
                          widget.onEndDateChanged(null);
                        },
                      )
                    : Icon(
                        PhosphorIcons.pencilSimple(PhosphorIconsStyle.light)),
                onTap: () async {
                  final date = await const DefaultDatePickerAdapter().show(
                    context,
                    initialDate: _localEndDate ?? DateTime.now(),
                  );
                  if (date != null) {
                    setState(() => _localEndDate = date);
                    widget.onEndDateChanged(date);
                  }
                },
              ),
            ],
          ),
        if (widget.isPendingOnly && widget.canHandleDirectCollaborators)
          StandardSelector(
            label: context.l10n.permissions_directCollaboratorsOnly,
            icon: PhosphorIcons.users(PhosphorIconsStyle.light),
            color: cs.primary,
            isSelected: _localOnlyDirectCollaborators,
            trailing: Switch(
              value: _localOnlyDirectCollaborators,
              onChanged: (value) {
                setState(() => _localOnlyDirectCollaborators = value);
                widget.onOnlyDirectCollaboratorsChanged(value);
              },
            ),
            onTap: () {
              setState(() => _localOnlyDirectCollaborators =
                  !_localOnlyDirectCollaborators);
              widget.onOnlyDirectCollaboratorsChanged(
                  _localOnlyDirectCollaborators);
            },
          ),
        if (!widget.isPendingOnly && !widget.isDailyView)
          StandardSelector(
            label: context.l10n.permissions_filterPastRequests,
            icon: PhosphorIcons.clockCountdown(PhosphorIconsStyle.light),
            color: cs.primary,
            isSelected: _localShowPast,
            trailing: Switch(
              value: _localShowPast,
              onChanged: (value) {
                setState(() => _localShowPast = value);
                widget.onShowPastChanged(value);
              },
            ),
            onTap: () {
              setState(() => _localShowPast = !_localShowPast);
              widget.onShowPastChanged(_localShowPast);
            },
          ),
      ],
    );
  }

  String _getStatusLabel(BuildContext context, PermissionStatus? status) {
    switch (status) {
      case PermissionStatus.pending:
        return context.l10n.permissions_filterPending;
      case PermissionStatus.approved:
        return context.l10n.permissions_filterApproved;
      case PermissionStatus.rejected:
        return context.l10n.permissions_filterRejected;
      case null:
        return context.l10n.permissions_filterAll;
    }
  }

  IconData _getStatusIcon(PermissionStatus? status) {
    switch (status) {
      case PermissionStatus.pending:
        return PhosphorIcons.clock(PhosphorIconsStyle.light);
      case PermissionStatus.approved:
        return PhosphorIcons.checkCircle(PhosphorIconsStyle.light);
      case PermissionStatus.rejected:
        return PhosphorIcons.xCircle(PhosphorIconsStyle.light);
      case null:
        return PhosphorIcons.list(PhosphorIconsStyle.light);
    }
  }

  Color _getStatusColor(PermissionStatus? status) {
    switch (status) {
      case PermissionStatus.pending:
        return Colors.orange;
      case PermissionStatus.approved:
        return Colors.green;
      case PermissionStatus.rejected:
        return Colors.red;
      case null:
        return Colors.blue;
    }
  }

  Future<void> _showStatusSheet() async {
    // Capture all widget properties before popping
    // Use originalContext (page context) not sheetContext (gets unmounted after pop)
    final rootContext = widget.originalContext;
    final hasActiveFilters = widget.hasActiveFilters;
    final search = _searchController.text;
    final showPast = _localShowPast;
    final startDate = _localStartDate;
    final endDate = _localEndDate;
    final sort = _localSort;
    final directCollaboratorsOnly = _localOnlyDirectCollaborators;
    final onShowPastChanged = widget.onShowPastChanged;
    final onOnlyDirectCollaboratorsChanged =
        widget.onOnlyDirectCollaboratorsChanged;
    final onFilterChanged = widget.onFilterChanged;
    final onSearchChanged = widget.onSearchChanged;
    final onStartDateChanged = widget.onStartDateChanged;
    final onEndDateChanged = widget.onEndDateChanged;
    final onSortChanged = widget.onSortChanged;
    final onReset = widget.onReset;
    var selectedFilter = _localSelectedFilter;

    // Pop the current filter sheet
    Navigator.of(widget.sheetContext).pop();

    // Show the status selection sheet
    await SheetScaffold.showSheet(
      context: rootContext,
      builder: (sheetContext) => _StatusSelectionSheet(
        selectedStatus: selectedFilter,
        onStatusSelected: (status) {
          selectedFilter = status;
          onFilterChanged(status);
          Navigator.of(sheetContext).pop();
        },
      ),
    );

    // Re-show the filter sheet
    await Future.delayed(const Duration(milliseconds: 50));

    if (rootContext.mounted) {
      await EmployeesPermissionsFilterSheet.show(
        context: rootContext,
        hasActiveFilters: hasActiveFilters,
        selectedFilter: selectedFilter,
        search: search,
        showPast: showPast,
        startDate: startDate,
        endDate: endDate,
        sort: sort,
        directCollaboratorsOnly: directCollaboratorsOnly,
        isPendingOnly: widget.isPendingOnly,
        isDailyView: widget.isDailyView,
        canHandleDirectCollaborators: widget.canHandleDirectCollaborators,
        onShowPastChanged: onShowPastChanged,
        onOnlyDirectCollaboratorsChanged: onOnlyDirectCollaboratorsChanged,
        onFilterChanged: onFilterChanged,
        onSearchChanged: onSearchChanged,
        onStartDateChanged: onStartDateChanged,
        onEndDateChanged: onEndDateChanged,
        onSortChanged: onSortChanged,
        onReset: onReset,
      );
    }
  }
}

/// Widget for selecting permission status in a separate sheet
class _StatusSelectionSheet extends StatelessWidget {
  final PermissionStatus? selectedStatus;
  final ValueChanged<PermissionStatus?> onStatusSelected;

  const _StatusSelectionSheet({
    required this.selectedStatus,
    required this.onStatusSelected,
  });

  @override
  Widget build(BuildContext context) {
    return SheetScaffold(
      title: context.l10n.permissions_filterByStatus,
      actionLabel: context.l10n.common_close,
      actionIcon: PhosphorIcons.x(PhosphorIconsStyle.light),
      onAction: () => Navigator.of(context).pop(),
      children: [
        // Pending
        StandardSelector(
          label: context.l10n.permissions_filterPending,
          icon: PhosphorIcons.clock(PhosphorIconsStyle.light),
          color: Colors.orange,
          isSelected: selectedStatus == PermissionStatus.pending,
          onTap: () => onStatusSelected(PermissionStatus.pending),
        ),
        // Approved
        StandardSelector(
          label: context.l10n.permissions_filterApproved,
          icon: PhosphorIcons.checkCircle(PhosphorIconsStyle.light),
          color: Colors.green,
          isSelected: selectedStatus == PermissionStatus.approved,
          onTap: () => onStatusSelected(PermissionStatus.approved),
        ),
        // Rejected
        StandardSelector(
          label: context.l10n.permissions_filterRejected,
          icon: PhosphorIcons.xCircle(PhosphorIconsStyle.light),
          color: Colors.red,
          isSelected: selectedStatus == PermissionStatus.rejected,
          onTap: () => onStatusSelected(PermissionStatus.rejected),
        ),
      ],
    );
  }
}

