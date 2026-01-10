import 'package:flutter/material.dart';
import 'package:phosphor_flutter/phosphor_flutter.dart';
import 'package:vaultflow_app/common/widgets/controls/inputs/control_sheet.dart';
import 'package:vaultflow_app/common/widgets/controls/inputs/standard_selector.dart';
import 'package:vaultflow_app/common/widgets/controls/inputs/text_control.dart';
import 'package:vaultflow_app/common/widgets/theme/colors/feature_colors.dart';

class DbTableSelector {
  const DbTableSelector._();

  static Future<String?> showSheet({
    required BuildContext context,
    required List<String> tableNames,
    required String? currentValue,
    String title = 'Seleziona Tabella',
    String sectionHeader = 'Tabelle Database',
  }) async {
    return showModalBottomSheet<String>(
      context: context,
      isScrollControlled: true,
      backgroundColor: Theme.of(context).colorScheme.surface,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(20)),
      ),
      builder: (ctx) => _TableSelectorContent(
        tableNames: tableNames,
        currentValue: currentValue,
        title: title,
      ),
    );
  }
}

class _TableSelectorContent extends StatefulWidget {
  final List<String> tableNames;
  final String? currentValue;
  final String title;

  const _TableSelectorContent({
    required this.tableNames,
    required this.currentValue,
    required this.title,
  });

  @override
  State<_TableSelectorContent> createState() => _TableSelectorContentState();
}

class _TableSelectorContentState extends State<_TableSelectorContent> {
  late TextEditingController _searchController;
  String _searchQuery = '';

  @override
  void initState() {
    super.initState();
    _searchController = TextEditingController();
  }

  @override
  void dispose() {
    _searchController.dispose();
    super.dispose();
  }

  List<String> get _filteredTables {
    if (_searchQuery.isEmpty) return widget.tableNames;
    return widget.tableNames
        .where((t) => t.toLowerCase().contains(_searchQuery.toLowerCase()))
        .toList();
  }

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final cs = theme.colorScheme;

    return SheetScaffold(
      title: widget.title,
      actionLabel: 'Indietro',
      actionIcon: PhosphorIcons.arrowLeft(PhosphorIconsStyle.light),
      onAction: () => Navigator.pop(context),
      children: [
        TextControl(
          prefixIcon:
              Icon(PhosphorIcons.magnifyingGlass(PhosphorIconsStyle.light)),
          label: 'Cerca tabella',
          controller: _searchController,
          placeholder: 'Nome tabella...',
          onChanged: (value) => setState(() => _searchQuery = value),
        ),
        if (widget.currentValue != null && _searchQuery.isEmpty)
          StandardSelector(
            label: 'Nessuna selezione',
            icon: PhosphorIcons.x(PhosphorIconsStyle.light),
            color: cs.onSurfaceVariant,
            isSelected: false,
            onTap: () => Navigator.pop(context, null),
          ),
        ..._filteredTables.map((tableName) {
          final isSelected = tableName == widget.currentValue;
          return StandardSelector(
            label: tableName,
            icon: PhosphorIcons.table(PhosphorIconsStyle.light),
            color: FeatureColors.colorForKey(
              tableName,
              excludedTones: {0, 1, 2},
              excludedGroups: {'yellow', 'lightGreen', 'red'},
              minLuminance: 0.1,
              maxLuminance: 0.5,
            ),
            isSelected: isSelected,
            onTap: () => Navigator.pop(context, tableName),
          );
        }),
      ],
    );
  }
}

