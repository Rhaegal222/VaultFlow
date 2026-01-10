// lib/features/debug/presentation/debug_database/widgets/db/db_table_viewer_section.dart

import 'package:flutter/material.dart';
import 'package:phosphor_flutter/phosphor_flutter.dart';
import 'package:vaultflow_app/common/widgets/containers/section.dart';
import 'package:vaultflow_app/features/debug/presentation/debug_database/widgets/db/db_record.dart';

class DbTableViewerSection extends StatelessWidget {
  final String? tableName;
  final List<Map<String, dynamic>> rows;
  final List<String> visibleKeys;
  final void Function(Map<String, dynamic> row) onCopyRow;
  final void Function(String key, dynamic value) onCopyValue;

  const DbTableViewerSection({
    super.key,
    this.tableName,
    required this.rows,
    required this.visibleKeys,
    required this.onCopyRow,
    required this.onCopyValue,
  });

  /// Raggruppa i record per colonna
  Map<String, List<MapEntry<int, Map<String, dynamic>>>> _groupRecords() {
    final grouped = <String, List<MapEntry<int, Map<String, dynamic>>>>{};

    for (int i = 0; i < rows.length; i++) {
      final row = rows[i];
      final groupKey = _getGroupKey(row);

      if (!grouped.containsKey(groupKey)) {
        grouped[groupKey] = [];
      }
      grouped[groupKey]!.add(MapEntry(i, row));
    }

    return grouped;
  }

  /// Estrae la chiave di raggruppamento dal record
  String _getGroupKey(Map<String, dynamic> row) {
    if (visibleKeys.isNotEmpty) {
      for (final key in visibleKeys) {
        final value = row[key];
        if (value is String && value.isNotEmpty) {
          return value.length > 30 ? value.substring(0, 30) : value;
        }
      }
    }
    return 'Record ${row['id'] ?? '?'}';
  }

  /// Converte un singolo row in DbRecordData
  DbRecordData _buildRecordData(Map<String, dynamic> row, int index) {
    final id = row['id'] ?? index;
    final color = _getColorForRecord(index);
    final label = 'ID: $id';
    final subtitle =
        '${visibleKeys.length} ${visibleKeys.length == 1 ? 'colonna' : 'colonne'}';
    final icon = PhosphorIcons.database(PhosphorIconsStyle.light);

    final fields = visibleKeys
        .map((key) => DbField(
              key: key,
              value: row[key],
            ))
        .toList();

    return DbRecordData(
      label: label,
      subtitle: subtitle,
      color: color,
      icon: icon,
      fields: fields,
    );
  }

  /// Determina il colore della card in base all'indice
  Color _getColorForRecord(int index) {
    const colors = [
      Color(0xFF6366F1), // Indigo
      Color(0xFF8B5CF6), // Violet
      Color(0xFFEC4899), // Pink
      Color(0xFFF43F5E), // Rose
      Color(0xFFF59E0B), // Amber
      Color(0xFF10B981), // Emerald
      Color(0xFF14B8A6), // Teal
      Color(0xFF06B6D4), // Cyan
    ];
    return colors[index % colors.length];
  }

  @override
  Widget build(BuildContext context) {
    if (rows.isEmpty) {
      return const _EmptyState();
    }

    final grouped = _groupRecords();

    // Crea le sezioni raggruppate
    final sections = grouped.entries.map((entry) {
      final groupKey = entry.key;
      final recordsInGroup = entry.value;

      return ControlSection.children(
        title: groupKey,
        trailing: Text(
            '${recordsInGroup.length} ${recordsInGroup.length == 1 ? 'record' : 'record'}'),
        itemSpacing: 8,
        titleItemsSpacing: 12,
        children: [
          for (final entry in recordsInGroup)
            DbRecord(
              data: _buildRecordData(entry.value, entry.key),
              onCopyRow: () => onCopyRow(entry.value),
              onCopyValue: onCopyValue,
              initiallyExpanded: recordsInGroup.length == 1,
            ),
        ],
      );
    }).toList();

    // Wrapper generale
    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        ...sections,
      ],
    );
  }
}

/// Empty state quando non ci sono record
class _EmptyState extends StatelessWidget {
  const _EmptyState();

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final cs = theme.colorScheme;
    final tt = theme.textTheme;

    return Container(
      width: double.infinity,
      padding: const EdgeInsets.all(48),
      decoration: BoxDecoration(
        color: cs.surfaceContainerLow,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(
          color: cs.outlineVariant.withValues(alpha: 0.5),
        ),
      ),
      child: Column(
        mainAxisSize: MainAxisSize.min,
        children: [
          Container(
            padding: const EdgeInsets.all(16),
            decoration: BoxDecoration(
              color: cs.primaryContainer.withValues(alpha: 0.3),
              shape: BoxShape.circle,
            ),
            child: Icon(
              PhosphorIcons.database(PhosphorIconsStyle.light),
              size: 40,
              color: cs.primary,
            ),
          ),
          const SizedBox(height: 16),
          Text(
            'Nessun record',
            style: tt.titleMedium?.copyWith(
              fontWeight: FontWeight.w600,
            ),
          ),
          const SizedBox(height: 8),
          Text(
            'Seleziona una tabella o esegui una query',
            style: tt.bodySmall?.copyWith(
              color: cs.onSurfaceVariant,
            ),
            textAlign: TextAlign.center,
          ),
        ],
      ),
    );
  }
}

