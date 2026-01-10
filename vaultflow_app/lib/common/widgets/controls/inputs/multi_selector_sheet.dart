import 'package:flutter/material.dart';
import 'package:phosphor_flutter/phosphor_flutter.dart';
import 'package:vaultflow_app/common/widgets/controls/inputs/control_sheet.dart';
import 'package:vaultflow_app/common/widgets/controls/inputs/standard_selector.dart';
import 'package:vaultflow_app/common/widgets/controls/inputs/text_control.dart';

class MultiSelectorSheet<T> extends StatefulWidget {
  final String title;
  final List<T> items;
  final List<int> selectedIds;
  final String Function(T) labelBuilder;
  final int Function(T) idBuilder;
  final IconData Function(T)? itemIconBuilder;
  final Color Function(T)? itemColorBuilder;
  final IconData? itemIcon;
  final Color? itemColor;
  final ValueChanged<List<int>> onSelectionChanged;
  final VoidCallback? onBack;
  final String backLabel;
  final String applyLabel;
  final String searchLabel;
  final String searchPlaceholder;
  final int Function(T a, T b)? sortComparator;

  const MultiSelectorSheet({
    super.key,
    required this.title,
    required this.items,
    required this.selectedIds,
    required this.labelBuilder,
    required this.idBuilder,
    this.itemIconBuilder,
    this.itemColorBuilder,
    this.itemIcon,
    this.itemColor,
    required this.onSelectionChanged,
    this.onBack,
    required this.backLabel,
    required this.applyLabel,
    required this.searchLabel,
    required this.searchPlaceholder,
    this.sortComparator,
  }) : assert(
            (itemIcon != null && itemColor != null) ||
                (itemIconBuilder != null && itemColorBuilder != null),
            'Must provide either fixed icon/color or builders');

  @override
  State<MultiSelectorSheet<T>> createState() => _MultiSelectorSheetState<T>();
}

class _MultiSelectorSheetState<T> extends State<MultiSelectorSheet<T>> {
  late List<int> _selectedIds;
  late TextEditingController _searchController;
  String _searchQuery = '';

  @override
  void initState() {
    super.initState();
    _selectedIds = List.from(widget.selectedIds);
    _searchController = TextEditingController();
  }

  @override
  void dispose() {
    _searchController.dispose();
    super.dispose();
  }

  List<T> get _filteredItems {
    if (_searchQuery.isEmpty) {
      final items = List<T>.from(widget.items);
      if (widget.sortComparator != null) {
        items.sort(widget.sortComparator);
      }
      return items;
    }
    final filtered = widget.items.where((item) {
      final label = widget.labelBuilder(item).toLowerCase();
      return label.contains(_searchQuery.toLowerCase());
    }).toList();

    if (widget.sortComparator != null) {
      filtered.sort(widget.sortComparator);
    }
    return filtered;
  }

  String _toPascalCase(String text) {
    if (text.isEmpty) return text;
    return text.split(' ').map((word) {
      if (word.isEmpty) return word;
      return word[0].toUpperCase() + word.substring(1).toLowerCase();
    }).join(' ');
  }

  @override
  Widget build(BuildContext context) {
    return SheetScaffold(
      title: widget.title,
      actionLabel: _selectedIds.isEmpty ? widget.backLabel : widget.applyLabel,
      actionIcon: _selectedIds.isEmpty
          ? PhosphorIcons.arrowLeft(PhosphorIconsStyle.light)
          : PhosphorIcons.checkCircle(PhosphorIconsStyle.light),
      onAction: () {
        // Capture callback before popping (widget may be disposed after pop)
        final onBack = widget.onBack;

        if (_selectedIds.isNotEmpty) {
          widget.onSelectionChanged(_selectedIds);
        }
        Navigator.pop(context);
        // Call onBack after popping if provided
        if (onBack != null) {
          Future.delayed(const Duration(milliseconds: 50), () {
            onBack();
          });
        }
      },
      children: [
        TextControl(
          label: widget.searchLabel,
          prefixIcon:
              Icon(PhosphorIcons.magnifyingGlass(PhosphorIconsStyle.light)),
          controller: _searchController,
          placeholder: widget.searchPlaceholder,
          onChanged: (value) {
            setState(() => _searchQuery = value);
          },
        ),
        ListView.separated(
          shrinkWrap: true,
          physics: const NeverScrollableScrollPhysics(),
          itemCount: _filteredItems.length,
          separatorBuilder: (context, index) => const SizedBox(height: 8),
          itemBuilder: (context, index) {
            final item = _filteredItems[index];
            final id = widget.idBuilder(item);
            final isSelected = _selectedIds.contains(id);
            final label = _toPascalCase(widget.labelBuilder(item));

            final icon = widget.itemIconBuilder?.call(item) ?? widget.itemIcon!;
            final color =
                widget.itemColorBuilder?.call(item) ?? widget.itemColor!;

            return StandardSelector(
              label: label,
              icon: icon,
              color: color,
              isSelected: isSelected,
              onTap: () {
                setState(() {
                  if (isSelected) {
                    _selectedIds.remove(id);
                  } else {
                    _selectedIds.add(id);
                  }
                });
              },
            );
          },
        ),
      ],
    );
  }
}

