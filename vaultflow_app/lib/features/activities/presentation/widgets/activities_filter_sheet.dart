import 'package:flutter/material.dart';
import 'package:vaultflow_app/common/widgets/common_widgets.dart';
import 'package:phosphor_flutter/phosphor_flutter.dart';
import 'package:vaultflow_app/core/localization/l10n_extensions.dart';
import 'package:vaultflow_app/features/activities/domain/entities/activities_bootstrap_entity.dart';
import 'package:vaultflow_app/features/activities/domain/entities/activities_filter.dart';
import 'package:vaultflow_app/features/activities/domain/enums/activity_sort.dart';
import 'package:vaultflow_app/common/widgets/theme/colors/feature_colors.dart';

class ActivitiesFilterSheet {
  const ActivitiesFilterSheet._();

  static Future<void> show({
    required BuildContext context,
    required ActivitiesFilter filter,
    required ActivitiesBootstrapEntity bootstrap,
    required ValueChanged<ActivitiesFilter> onFilterChanged,
    ValueChanged<DateTime>? onDateSelected,
    VoidCallback? onReset,
    bool isDailyView = false,
  }) async {
    await SheetScaffold.showSheet(
      context: context,
      builder: (sheetCtx) {
        return _FilterContent(
          sheetContext: sheetCtx,
          parentContext: context,
          filter: filter,
          bootstrap: bootstrap,
          onFilterChanged: onFilterChanged,
          onDateSelected: onDateSelected,
          onReset: onReset,
          isDailyView: isDailyView,
        );
      },
    );
  }
}

class _FilterContent extends StatefulWidget {
  final BuildContext sheetContext;
  final BuildContext parentContext;
  final ActivitiesFilter filter;
  final ActivitiesBootstrapEntity bootstrap;
  final ValueChanged<ActivitiesFilter> onFilterChanged;
  final ValueChanged<DateTime>? onDateSelected;
  final VoidCallback? onReset;
  final bool isDailyView;

  const _FilterContent({
    required this.sheetContext,
    required this.parentContext,
    required this.filter,
    required this.bootstrap,
    required this.onFilterChanged,
    this.onDateSelected,
    this.onReset,
    required this.isDailyView,
  });

  @override
  State<_FilterContent> createState() => _FilterContentState();
}

class _FilterContentState extends State<_FilterContent> {
  late final TextEditingController _searchController;
  late ActivitiesFilter _localFilter;

  @override
  void initState() {
    super.initState();
    _searchController = TextEditingController(text: widget.filter.search);
    _localFilter = widget.filter;
  }

  @override
  void dispose() {
    _searchController.dispose();
    super.dispose();
  }

  void _updateFilter(ActivitiesFilter newFilter) {
    if (!mounted) return;
    setState(() => _localFilter = newFilter);
    widget.onFilterChanged(newFilter);
  }

  void _resetDate() {
    final newFilter = _localFilter.copyWith(
      clearFrom: true,
      clearTo: true,
    );
    _updateFilter(newFilter);
  }

  void _resetAllFilters() {
    if (!mounted) return;
    setState(() {
      _searchController.clear();
      _localFilter = const ActivitiesFilter();
    });
    widget.onReset?.call();
  }

  Future<void> _showMultiSelectSheet<T>({
    required String title,
    required List<T> items,
    required List<int> selectedIds,
    required String Function(T) labelBuilder,
    required int Function(T) idBuilder,
    required IconData itemIcon,
    Color? itemColor,
    required ActivitiesFilter Function(List<int> selectedIds) filterUpdater,
    int Function(T a, T b)? sortComparator,
  }) async {
    // Capture current filter state and all widget properties before popping
    var updatedFilter = _localFilter;
    final rootContext = widget.sheetContext;
    final parentContext = widget.parentContext;
    final bootstrap = widget.bootstrap;
    final onFilterChanged = widget.onFilterChanged;
    final onDateSelected = widget.onDateSelected;
    final onReset = widget.onReset;
    final isDailyView = widget.isDailyView;

    // Prepare sorted items if comparator is provided
    final sortedItems = List<T>.from(items);
    if (sortComparator != null) {
      sortedItems.sort(sortComparator);
    }

    SheetScaffold.replaceSheet(
      context: rootContext,
      showNext: (safeContext) {
        SheetScaffold.showSheet(
          context: safeContext,
          builder: (sheetContext) => MultiSelectorSheet<T>(
            title: title,
            items: sortedItems,
            selectedIds: List.from(selectedIds),
            labelBuilder: labelBuilder,
            idBuilder: idBuilder,
            itemIcon: itemIcon,
            itemColor:
                itemColor ?? Colors.grey, // Fallback if no color provided
            itemColorBuilder: (item) =>
                FeatureColors.colorByIndex(sortedItems.indexOf(item)),
            onSelectionChanged: (ids) {
              // Update the filter with new selection
              updatedFilter = filterUpdater(ids);
              // Notify parent of filter change using captured callback
              onFilterChanged(updatedFilter);
            },
            onBack: () {
              // Re-show the filter sheet with updated filter
              if (parentContext.mounted) {
                ActivitiesFilterSheet.show(
                  context: parentContext,
                  filter: updatedFilter,
                  bootstrap: bootstrap,
                  onFilterChanged: onFilterChanged,
                  onDateSelected: onDateSelected,
                  onReset: onReset,
                  isDailyView: isDailyView,
                );
              }
            },
            backLabel: sheetContext.l10n.activities_back,
            applyLabel: sheetContext.l10n.activities_apply,
            searchLabel: sheetContext.l10n.activities_searchLabel,
            searchPlaceholder: sheetContext.l10n.activities_searchPlaceholder,
            sortComparator: sortComparator,
          ),
        );
      },
    );
  }

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final cs = theme.colorScheme;
    final tt = theme.textTheme;

    return SheetScaffold(
      title: context.l10n.activities_filterTitle,
      actionLabel: _localFilter.hasActiveFilters
          ? context.l10n.activities_resetFilters
          : null,
      actionIcon: _localFilter.hasActiveFilters
          ? PhosphorIcons.trash(PhosphorIconsStyle.light)
          : null,
      onAction: _localFilter.hasActiveFilters ? _resetAllFilters : null,
      children: [
        // Search
        TextControl(
          prefixIcon:
              Icon(PhosphorIcons.magnifyingGlass(PhosphorIconsStyle.light)),
          label: context.l10n.activities_searchLabel,
          controller: _searchController,
          placeholder: context.l10n.activities_searchPlaceholder,
          onChanged: (value) {
            _updateFilter(_localFilter.copyWith(search: value));
          },
        ),
        if (!widget.isDailyView)
          ControlRow(
            children: [
              StandardSelector(
                label: context.l10n.activities_sortNewest,
                icon: PhosphorIcons.arrowDown(PhosphorIconsStyle.light),
                color: Colors.green,
                isSelected: _localFilter.sort == ActivitySort.newest,
                onTap: () => _updateFilter(
                  _localFilter.copyWith(sort: ActivitySort.newest),
                ),
              ),
              StandardSelector(
                label: context.l10n.activities_sortOldest,
                icon: PhosphorIcons.arrowUp(PhosphorIconsStyle.light),
                color: cs.primary,
                isSelected: _localFilter.sort == ActivitySort.oldest,
                onTap: () => _updateFilter(
                  _localFilter.copyWith(sort: ActivitySort.oldest),
                ),
              ),
            ],
          ),

        // Go to Date (only for Daily View)
        // Shows pencil if date is today, trash + value if date is different
        if (widget.onDateSelected != null && widget.isDailyView) ...[
          Builder(builder: (context) {
            final selectedDate = _localFilter.from;
            final today = DateTime.now();
            final isToday = selectedDate == null ||
                (selectedDate.year == today.year &&
                    selectedDate.month == today.month &&
                    selectedDate.day == today.day);

            return StandardSelector(
              label: context.l10n.activities_goToDate,
              value: isToday
                  ? null
                  : '${selectedDate.day.toString().padLeft(2, '0')}/${selectedDate.month.toString().padLeft(2, '0')}/${selectedDate.year}',
              icon: PhosphorIcons.calendarBlank(PhosphorIconsStyle.light),
              color: isToday ? cs.onSurfaceVariant : cs.primary,
              isSelected: !isToday,
              trailing: isToday
                  ? Icon(PhosphorIcons.pencilSimple(PhosphorIconsStyle.light))
                  : IconButton(
                      icon: Icon(PhosphorIcons.trash(PhosphorIconsStyle.light),
                          color: Colors.red),
                      onPressed: () {
                        // Reset to today
                        final now = DateTime.now();
                        final todayDate =
                            DateTime(now.year, now.month, now.day);
                        widget.onDateSelected?.call(todayDate);
                        _updateFilter(_localFilter.copyWith(
                          from: todayDate,
                          to: todayDate,
                        ));
                      },
                    ),
              onTap: () async {
                final date = await const DefaultDatePickerAdapter().show(
                  context,
                  initialDate: selectedDate ?? DateTime.now(),
                );
                if (date != null) {
                  widget.onDateSelected?.call(date);
                  _updateFilter(_localFilter.copyWith(from: date, to: date));
                  if (mounted) Navigator.of(context).pop();
                }
              },
            );
          }),
        ],

        // Date Range
        if (!widget.isDailyView) ...[
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Text(
                context.l10n.activities_dateRangeLabel,
                style: tt.titleSmall?.copyWith(
                  fontWeight: FontWeight.w600,
                  color: cs.onSurface,
                ),
              ),
              if (_localFilter.from != null || _localFilter.to != null)
                TextButton.icon(
                  onPressed: _resetDate,
                  icon: Icon(PhosphorIcons.trash(PhosphorIconsStyle.light)),
                  label: Text(context.l10n.permissions_filterDateReset),
                ),
            ],
          ),
          ControlRow(
            children: [
              StandardSelector(
                label: context.l10n.activities_startDateLabel,
                value: _localFilter.from != null
                    ? '${_localFilter.from!.day.toString().padLeft(2, '0')}/${_localFilter.from!.month.toString().padLeft(2, '0')}/${_localFilter.from!.year}'
                    : null,
                icon: PhosphorIcons.calendarBlank(PhosphorIconsStyle.light),
                color: _localFilter.from != null
                    ? cs.primary
                    : cs.onSurfaceVariant,
                isSelected: _localFilter.from != null,
                trailing: _localFilter.from != null
                    ? IconButton(
                        icon: Icon(
                            PhosphorIcons.trash(PhosphorIconsStyle.light),
                            color: Colors.red),
                        onPressed: () {
                          _updateFilter(_localFilter.copyWith(from: null));
                        },
                      )
                    : Icon(
                        PhosphorIcons.pencilSimple(PhosphorIconsStyle.light)),
                onTap: () async {
                  final date = await const DefaultDatePickerAdapter().show(
                    context,
                    initialDate: _localFilter.from ?? DateTime.now(),
                  );
                  if (date != null) {
                    _updateFilter(_localFilter.copyWith(from: date));
                  }
                },
              ),
              StandardSelector(
                label: context.l10n.activities_endDateLabel,
                value: _localFilter.to != null
                    ? '${_localFilter.to!.day.toString().padLeft(2, '0')}/${_localFilter.to!.month.toString().padLeft(2, '0')}/${_localFilter.to!.year}'
                    : null,
                icon: PhosphorIcons.calendarBlank(PhosphorIconsStyle.light),
                color:
                    _localFilter.to != null ? cs.primary : cs.onSurfaceVariant,
                isSelected: _localFilter.to != null,
                trailing: _localFilter.to != null
                    ? IconButton(
                        icon: Icon(
                            PhosphorIcons.trash(PhosphorIconsStyle.light),
                            color: Colors.red),
                        onPressed: () {
                          _updateFilter(_localFilter.copyWith(to: null));
                        },
                      )
                    : Icon(
                        PhosphorIcons.pencilSimple(PhosphorIconsStyle.light)),
                onTap: () async {
                  final date = await const DefaultDatePickerAdapter().show(
                    context,
                    initialDate: _localFilter.to ?? DateTime.now(),
                  );
                  if (date != null) {
                    _updateFilter(_localFilter.copyWith(to: date));
                  }
                },
              ),
            ],
          ),
        ],

        // Responsabili
        StandardSelector(
          label: context.l10n.activities_responsible,
          value: _localFilter.responsabiliIds.isNotEmpty
              ? '${_localFilter.responsabiliIds.length} ${context.l10n.activities_selected}'
              : null,
          icon: PhosphorIcons.user(PhosphorIconsStyle.light),
          color: FeatureColors.getColorFor('blue', 2),
          isSelected: _localFilter.responsabiliIds.isNotEmpty,
          trailing: _localFilter.responsabiliIds.isNotEmpty
              ? IconButton(
                  icon: Icon(PhosphorIcons.trash(PhosphorIconsStyle.light),
                      color: Colors.red),
                  onPressed: () =>
                      _updateFilter(_localFilter.copyWith(responsabiliIds: [])),
                )
              : null,
          onTap: () => _showMultiSelectSheet(
            title: context.l10n.activities_responsible,
            items: widget.bootstrap.managers,
            selectedIds: _localFilter.responsabiliIds,
            labelBuilder: (item) => '${item.lastName} ${item.firstName}',
            idBuilder: (item) => item.id,
            itemIcon: PhosphorIcons.user(PhosphorIconsStyle.light),
            filterUpdater: (ids) => _localFilter.copyWith(responsabiliIds: ids),
            sortComparator: (a, b) {
              final surnameComparison = a.lastName.compareTo(b.lastName);
              if (surnameComparison != 0) {
                return surnameComparison;
              }
              return a.firstName.compareTo(b.firstName);
            },
          ),
        ),
        StandardSelector(
          label: context.l10n.activities_statusLabel,
          value: _localFilter.statiIds.isNotEmpty
              ? '${_localFilter.statiIds.length} ${context.l10n.activities_selected}'
              : null,
          icon: PhosphorIcons.listChecks(PhosphorIconsStyle.light),
          color: FeatureColors.getColorFor('orange', 2),
          isSelected: _localFilter.statiIds.isNotEmpty,
          trailing: _localFilter.statiIds.isNotEmpty
              ? IconButton(
                  icon: Icon(PhosphorIcons.trash(PhosphorIconsStyle.light),
                      color: Colors.red),
                  onPressed: () =>
                      _updateFilter(_localFilter.copyWith(statiIds: [])),
                )
              : null,
          onTap: () => _showMultiSelectSheet(
            title: context.l10n.activities_statusLabel,
            items: widget.bootstrap.planningStatuses,
            selectedIds: _localFilter.statiIds,
            labelBuilder: (item) => item.description,
            idBuilder: (item) => item.id,
            itemIcon: PhosphorIcons.listChecks(PhosphorIconsStyle.light),
            filterUpdater: (ids) => _localFilter.copyWith(statiIds: ids),
          ),
        ),
        StandardSelector(
          label: context.l10n.activities_planningTypeLabel,
          value: _localFilter.tipologiaIds.isNotEmpty
              ? '${_localFilter.tipologiaIds.length} ${context.l10n.activities_selected}'
              : null,
          icon: PhosphorIcons.calendarCheck(PhosphorIconsStyle.light),
          color: FeatureColors.getColorFor('purple', 2),
          isSelected: _localFilter.tipologiaIds.isNotEmpty,
          trailing: _localFilter.tipologiaIds.isNotEmpty
              ? IconButton(
                  icon: Icon(PhosphorIcons.trash(PhosphorIconsStyle.light),
                      color: Colors.red),
                  onPressed: () =>
                      _updateFilter(_localFilter.copyWith(tipologiaIds: [])),
                )
              : null,
          onTap: () => _showMultiSelectSheet(
            title: context.l10n.activities_planningTypeLabel,
            items: widget.bootstrap.planningTypes,
            selectedIds: _localFilter.tipologiaIds,
            labelBuilder: (item) => item.description,
            idBuilder: (item) => item.id,
            itemIcon: PhosphorIcons.calendarCheck(PhosphorIconsStyle.light),
            filterUpdater: (ids) => _localFilter.copyWith(
              tipologiaIds: ids,
            ),
          ),
        ),
        StandardSelector(
          label: context.l10n.activities_typeLabel,
          value: _localFilter.tipoIds.isNotEmpty
              ? '${_localFilter.tipoIds.length} ${context.l10n.activities_selected}'
              : null,
          icon: PhosphorIcons.clipboardText(PhosphorIconsStyle.light),
          color: FeatureColors.getColorFor('teal', 2),
          isSelected: _localFilter.tipoIds.isNotEmpty,
          trailing: _localFilter.tipoIds.isNotEmpty
              ? IconButton(
                  icon: Icon(PhosphorIcons.trash(PhosphorIconsStyle.light),
                      color: Colors.red),
                  onPressed: () =>
                      _updateFilter(_localFilter.copyWith(tipoIds: [])),
                )
              : null,
          onTap: () => _showMultiSelectSheet(
            title: context.l10n.activities_typeLabel,
            items: widget.bootstrap.activityTypes,
            selectedIds: _localFilter.tipoIds,
            labelBuilder: (item) => item.description,
            idBuilder: (item) => item.id,
            itemIcon: PhosphorIcons.clipboardText(PhosphorIconsStyle.light),
            filterUpdater: (ids) => _localFilter.copyWith(
              tipoIds: ids,
            ),
          ),
        ),
        StandardSelector(
          label: context.l10n.activities_internalCompanies,
          value: _localFilter.aziendeIds.isNotEmpty
              ? '${_localFilter.aziendeIds.length} ${context.l10n.activities_selected}'
              : null,
          icon: PhosphorIcons.buildings(PhosphorIconsStyle.light),
          color: FeatureColors.getColorFor('indigo', 2),
          isSelected: _localFilter.aziendeIds.isNotEmpty,
          trailing: _localFilter.aziendeIds.isNotEmpty
              ? IconButton(
                  icon: Icon(PhosphorIcons.trash(PhosphorIconsStyle.light),
                      color: Colors.red),
                  onPressed: () =>
                      _updateFilter(_localFilter.copyWith(aziendeIds: [])),
                )
              : null,
          onTap: () => _showMultiSelectSheet(
            title: context.l10n.activities_internalCompanies,
            items: widget.bootstrap.internalCompanies,
            selectedIds: _localFilter.aziendeIds,
            labelBuilder: (item) => item.description,
            idBuilder: (item) => item.id,
            itemIcon: PhosphorIcons.buildings(PhosphorIconsStyle.light),
            filterUpdater: (ids) => _localFilter.copyWith(aziendeIds: ids),
            sortComparator: (a, b) => a.description.compareTo(b.description),
          ),
        ),
        StandardSelector(
          label: context.l10n.activities_externalCompanies,
          value: _localFilter.aziendeEsterneIds.isNotEmpty
              ? '${_localFilter.aziendeEsterneIds.length} ${context.l10n.activities_selected}'
              : null,
          icon: PhosphorIcons.buildingOffice(PhosphorIconsStyle.light),
          color: FeatureColors.getColorFor('pink', 2),
          isSelected: _localFilter.aziendeEsterneIds.isNotEmpty,
          trailing: _localFilter.aziendeEsterneIds.isNotEmpty
              ? IconButton(
                  icon: Icon(PhosphorIcons.trash(PhosphorIconsStyle.light),
                      color: Colors.red),
                  onPressed: () => _updateFilter(
                      _localFilter.copyWith(aziendeEsterneIds: [])),
                )
              : null,
          onTap: () => _showMultiSelectSheet(
            title: context.l10n.activities_externalCompanies,
            items: widget.bootstrap.externalCompanies,
            selectedIds: _localFilter.aziendeEsterneIds,
            labelBuilder: (item) => item.description,
            idBuilder: (item) => item.id,
            itemIcon: PhosphorIcons.buildingOffice(PhosphorIconsStyle.light),
            filterUpdater: (ids) =>
                _localFilter.copyWith(aziendeEsterneIds: ids),
            sortComparator: (a, b) => a.description.compareTo(b.description),
          ),
        ),
      ],
    );
  }
}

