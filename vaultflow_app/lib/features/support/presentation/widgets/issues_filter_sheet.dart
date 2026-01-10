import 'package:flutter/material.dart';
import 'package:vaultflow_app/common/widgets/common_widgets.dart';
import 'package:phosphor_flutter/phosphor_flutter.dart';
import 'package:vaultflow_app/common/widgets/theme/colors/feature_colors.dart';
import 'package:vaultflow_app/core/localization/l10n_extensions.dart';
import 'package:vaultflow_app/features/support/domain/entities/issue.dart';

/// Filter sheet for Issues list page
class IssuesFilterSheet {
  const IssuesFilterSheet._();

  static Future<void> show({
    required BuildContext context,
    required bool hasActiveFilters,
    required IssueStatus? selectedStatus,
    required IssueCategory? selectedCategory,
    required String? searchQuery,
    required String? sort,
    required ValueChanged<IssueStatus?> onStatusChanged,
    required ValueChanged<IssueCategory?> onCategoryChanged,
    required ValueChanged<String?> onSearchChanged,
    required ValueChanged<String?> onSortChanged,
    VoidCallback? onReset,
  }) async {
    final originalContext = context;

    await SheetScaffold.showSheet(
      context: context,
      builder: (sheetCtx) {
        return _FilterContent(
          originalContext: originalContext,
          sheetContext: sheetCtx,
          hasActiveFilters: hasActiveFilters,
          selectedStatus: selectedStatus,
          selectedCategory: selectedCategory,
          searchQuery: searchQuery ?? '',
          sort: sort ?? 'newest',
          onStatusChanged: onStatusChanged,
          onCategoryChanged: onCategoryChanged,
          onSearchChanged: onSearchChanged,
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
  final IssueStatus? selectedStatus;
  final IssueCategory? selectedCategory;
  final String searchQuery;
  final String sort;
  final ValueChanged<IssueStatus?> onStatusChanged;
  final ValueChanged<IssueCategory?> onCategoryChanged;
  final ValueChanged<String?> onSearchChanged;
  final ValueChanged<String?> onSortChanged;
  final VoidCallback? onReset;

  const _FilterContent({
    required this.originalContext,
    required this.sheetContext,
    required this.hasActiveFilters,
    required this.selectedStatus,
    required this.selectedCategory,
    required this.searchQuery,
    required this.sort,
    required this.onStatusChanged,
    required this.onCategoryChanged,
    required this.onSearchChanged,
    required this.onSortChanged,
    this.onReset,
  });

  @override
  State<_FilterContent> createState() => _FilterContentState();
}

class _FilterContentState extends State<_FilterContent> {
  late final TextEditingController _searchController;
  late IssueStatus? _localStatus;
  late IssueCategory? _localCategory;
  late String _localSort;

  bool get _hasActiveFilters {
    return _localStatus != null ||
        _localCategory != null ||
        _searchController.text.isNotEmpty;
  }

  @override
  void initState() {
    super.initState();
    _searchController = TextEditingController(text: widget.searchQuery);
    _localStatus = widget.selectedStatus;
    _localCategory = widget.selectedCategory;
    _localSort = widget.sort;
  }

  @override
  void dispose() {
    _searchController.dispose();
    super.dispose();
  }

  void _resetAllFilters() {
    setState(() {
      _localStatus = null;
      _localCategory = null;
      _searchController.clear();
      _localSort = 'newest';
    });
    widget.onReset?.call();
  }

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final cs = theme.colorScheme;

    return SheetScaffold(
      title: 'Filtra',
      actionLabel: _hasActiveFilters ? 'Reset' : null,
      actionIcon: _hasActiveFilters
          ? PhosphorIcons.trash(PhosphorIconsStyle.light)
          : null,
      onAction: _hasActiveFilters ? _resetAllFilters : null,
      children: [
        // Search
        TextControl(
          prefixIcon:
              Icon(PhosphorIcons.magnifyingGlass(PhosphorIconsStyle.light)),
          label: 'Cerca',
          controller: _searchController,
          placeholder: context.l10n.support_searchPlaceholder,
          onChanged: (value) {
            widget.onSearchChanged(value);
          },
        ),
        // Sort
        ControlRow(
          children: [
            StandardSelector(
              label: context.l10n.support_sortNewest,
              icon: PhosphorIcons.arrowDown(PhosphorIconsStyle.light),
              color: cs.primary,
              isSelected: _localSort == 'newest',
              onTap: () {
                setState(() => _localSort = 'newest');
                widget.onSortChanged('newest');
              },
            ),
            StandardSelector(
              label: context.l10n.support_sortOldest,
              icon: PhosphorIcons.arrowUp(PhosphorIconsStyle.light),
              color: cs.primary,
              isSelected: _localSort == 'oldest',
              onTap: () {
                setState(() => _localSort = 'oldest');
                widget.onSortChanged('oldest');
              },
            ),
          ],
        ),
        // Status filter
        StandardSelector(
          label: context.l10n.support_filterByStatus,
          value: _localStatus != null
              ? _getStatusLabel(context, _localStatus)
              : null,
          icon: _getStatusIcon(_localStatus),
          color: _getStatusColor(_localStatus),
          isSelected: _localStatus != null,
          trailing: _localStatus != null
              ? IconButton(
                  icon: Icon(PhosphorIcons.trash(PhosphorIconsStyle.light),
                      color: cs.error),
                  onPressed: () {
                    setState(() => _localStatus = null);
                    widget.onStatusChanged(null);
                  },
                )
              : null,
          onTap: _showStatusSheet,
        ),
        // Category filter
        StandardSelector(
          label: context.l10n.support_filterByCategory,
          value: _localCategory != null
              ? _getCategoryLabel(context, _localCategory)
              : null,
          icon: _getCategoryIcon(_localCategory),
          color: _getCategoryColor(_localCategory),
          isSelected: _localCategory != null,
          trailing: _localCategory != null
              ? IconButton(
                  icon: Icon(PhosphorIcons.trash(PhosphorIconsStyle.light),
                      color: cs.error),
                  onPressed: () {
                    setState(() => _localCategory = null);
                    widget.onCategoryChanged(null);
                  },
                )
              : null,
          onTap: _showCategorySheet,
        ),
      ],
    );
  }

  String _getStatusLabel(BuildContext context, IssueStatus? status) {
    switch (status) {
      case IssueStatus.open:
        return context.l10n.support_statusOpen;
      case IssueStatus.inProgress:
        return context.l10n.support_statusInProgress;
      case IssueStatus.resolved:
        return context.l10n.support_statusResolved;
      case IssueStatus.closed:
        return context.l10n.support_statusClosed;
      case null:
        return 'Tutti';
    }
  }

  IconData _getStatusIcon(IssueStatus? status) {
    switch (status) {
      case IssueStatus.open:
        return PhosphorIcons.circleNotch(PhosphorIconsStyle.light);
      case IssueStatus.inProgress:
        return PhosphorIcons.arrowsClockwise(PhosphorIconsStyle.light);
      case IssueStatus.resolved:
        return PhosphorIcons.checkCircle(PhosphorIconsStyle.light);
      case IssueStatus.closed:
        return PhosphorIcons.xCircle(PhosphorIconsStyle.light);
      case null:
        return PhosphorIcons.list(PhosphorIconsStyle.light);
    }
  }

  Color _getStatusColor(IssueStatus? status) {
    switch (status) {
      case IssueStatus.open:
        return FeatureColors.getColorFor('blue', 1);
      case IssueStatus.inProgress:
        return FeatureColors.getColorFor('orange', 1);
      case IssueStatus.resolved:
        return FeatureColors.getColorFor('green', 1);
      case IssueStatus.closed:
        return FeatureColors.getColorFor('gray', 1);
      case null:
        return FeatureColors.getColorFor('teal', 1);
    }
  }

  String _getCategoryLabel(BuildContext context, IssueCategory? category) {
    switch (category) {
      case IssueCategory.timestampProblem:
        return context.l10n.support_categoryTimestamp;
      case IssueCategory.bug:
        return context.l10n.support_categoryBug;
      case IssueCategory.suggestion:
        return context.l10n.support_categorySuggestion;
      case IssueCategory.other:
        return context.l10n.support_categoryOther;
      case null:
        return 'Tutte';
    }
  }

  IconData _getCategoryIcon(IssueCategory? category) {
    switch (category) {
      case IssueCategory.timestampProblem:
        return PhosphorIcons.clock(PhosphorIconsStyle.light);
      case IssueCategory.bug:
        return PhosphorIcons.bug(PhosphorIconsStyle.light);
      case IssueCategory.suggestion:
        return PhosphorIcons.lightbulb(PhosphorIconsStyle.light);
      case IssueCategory.other:
        return PhosphorIcons.dotsThree(PhosphorIconsStyle.light);
      case null:
        return PhosphorIcons.tag(PhosphorIconsStyle.light);
    }
  }

  Color _getCategoryColor(IssueCategory? category) {
    switch (category) {
      case IssueCategory.timestampProblem:
        return FeatureColors.getColorFor('orange', 1);
      case IssueCategory.bug:
        return FeatureColors.getColorFor('red', 1);
      case IssueCategory.suggestion:
        return FeatureColors.getColorFor('blue', 1);
      case IssueCategory.other:
        return FeatureColors.getColorFor('gray', 1);
      case null:
        return FeatureColors.getColorFor('teal', 1);
    }
  }

  void _showStatusSheet() {
    final rootContext = widget.originalContext;

    SheetScaffold.replaceSheet(
      context: widget.sheetContext,
      showNext: (safeContext) {
        SheetScaffold.showSheet(
          context: safeContext,
          builder: (sheetContext) => SheetScaffold(
            title: context.l10n.support_filterByStatus,
            onBack: () {
              if (rootContext.mounted) {
                _reopenFilterSheet(rootContext, _localStatus, _localCategory);
              }
            },
            children: IssueStatus.values.map((status) {
              return StandardSelector(
                label: _getStatusLabel(context, status),
                icon: _getStatusIcon(status),
                color: _getStatusColor(status),
                isSelected: _localStatus == status,
                onTap: () {
                  widget.onStatusChanged(status);
                  SheetScaffold.replaceSheet(
                    context: sheetContext,
                    showNext: (_) {
                      if (rootContext.mounted) {
                        _reopenFilterSheet(rootContext, status, _localCategory);
                      }
                    },
                  );
                },
              );
            }).toList(),
          ),
        );
      },
    );
  }

  void _showCategorySheet() {
    final rootContext = widget.originalContext;

    SheetScaffold.replaceSheet(
      context: widget.sheetContext,
      showNext: (safeContext) {
        SheetScaffold.showSheet(
          context: safeContext,
          builder: (sheetContext) => SheetScaffold(
            title: context.l10n.support_filterByCategory,
            onBack: () {
              if (rootContext.mounted) {
                _reopenFilterSheet(rootContext, _localStatus, _localCategory);
              }
            },
            children: IssueCategory.values.map((category) {
              return StandardSelector(
                label: _getCategoryLabel(context, category),
                icon: _getCategoryIcon(category),
                color: _getCategoryColor(category),
                isSelected: _localCategory == category,
                onTap: () {
                  widget.onCategoryChanged(category);
                  SheetScaffold.replaceSheet(
                    context: sheetContext,
                    showNext: (_) {
                      if (rootContext.mounted) {
                        _reopenFilterSheet(rootContext, _localStatus, category);
                      }
                    },
                  );
                },
              );
            }).toList(),
          ),
        );
      },
    );
  }

  Future<void> _reopenFilterSheet(
    BuildContext rootContext,
    IssueStatus? status,
    IssueCategory? category,
  ) async {
    await IssuesFilterSheet.show(
      context: rootContext,
      hasActiveFilters: widget.hasActiveFilters,
      selectedStatus: status,
      selectedCategory: category,
      searchQuery: _searchController.text,
      sort: _localSort,
      onStatusChanged: widget.onStatusChanged,
      onCategoryChanged: widget.onCategoryChanged,
      onSearchChanged: widget.onSearchChanged,
      onSortChanged: widget.onSortChanged,
      onReset: widget.onReset,
    );
  }
}

