// lib/features/debug/presentation/debug_database/widgets/db/db_record.dart

import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:phosphor_flutter/phosphor_flutter.dart';
import 'package:vaultflow_app/common/widgets/containers/expandable_card.dart';
import 'dart:convert';

/// Model per rappresentare un singolo field
class DbField {
  final String key;
  final dynamic value;

  DbField({
    required this.key,
    required this.value,
  });
}

/// Model per il record completo
class DbRecordData {
  final String label;
  final String subtitle;
  final Color color;
  final IconData icon;
  final List<DbField> fields;

  const DbRecordData({
    required this.label,
    required this.subtitle,
    required this.color,
    required this.icon,
    required this.fields,
  });

  /// Serializza il record a JSON per la copia
  String toJson() {
    final map = <String, dynamic>{};
    for (final field in fields) {
      map[field.key] = field.value;
    }
    return jsonEncode(map);
  }
}

/// Card compatta per un singolo record
class DbRecord extends ControlExpandableCard {
  final DbRecordData data;
  final VoidCallback? onCopyRow;
  final void Function(String key, dynamic value)? onCopyValue;

  const DbRecord({
    super.key,
    required this.data,
    this.onCopyRow,
    this.onCopyValue,
    super.initiallyExpanded,
  }) : super(
          scrollable: false,
          contentPadding: EdgeInsets.zero,
        );

  @override
  State<DbRecord> createState() => _DbRecordState();
}

class _DbRecordState extends ControlExpandableCardState<DbRecord> {
  @override
  IconData get cardIcon => widget.data.icon;

  @override
  String get cardLabel => widget.data.label;

  @override
  String get cardSubtitle => widget.data.subtitle;

  @override
  Color get cardColor => widget.data.color;

  @override
  bool get isExpandable => widget.data.fields.isNotEmpty;

  @override
  Widget buildExpandedContent(BuildContext context) {
    final theme = Theme.of(context);
    final cs = theme.colorScheme;
    final tt = theme.textTheme;

    if (widget.data.fields.isEmpty) {
      return Padding(
        padding: const EdgeInsets.symmetric(vertical: 12),
        child: Center(
          child: Text(
            'Nessun campo',
            style: tt.bodySmall?.copyWith(
              color: cs.onSurfaceVariant,
              fontStyle: FontStyle.italic,
            ),
          ),
        ),
      );
    }

    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        // Header con pulsante copia riga
        if (widget.onCopyRow != null)
          Container(
            padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 8),
            decoration: BoxDecoration(
              color: widget.data.color.withValues(alpha: 0.08),
              border: Border(
                bottom: BorderSide(
                  color: widget.data.color.withValues(alpha: 0.2),
                  width: 1,
                ),
              ),
            ),
            child: Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                Text(
                  'Dettagli Record',
                  style: tt.labelSmall?.copyWith(
                    color: widget.data.color,
                    fontWeight: FontWeight.w700,
                    letterSpacing: 0.5,
                  ),
                ),
                InkWell(
                  onTap: () {
                    Clipboard.setData(
                      ClipboardData(text: widget.data.toJson()),
                    );
                    widget.onCopyRow?.call();
                  },
                  borderRadius: BorderRadius.circular(4),
                  child: Padding(
                    padding:
                        const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
                    child: Row(
                      mainAxisSize: MainAxisSize.min,
                      children: [
                        Icon(
                          PhosphorIcons.copy(PhosphorIconsStyle.light),
                          size: 14,
                          color: widget.data.color,
                        ),
                        const SizedBox(width: 4),
                        Text(
                          'JSON',
                          style: tt.labelSmall?.copyWith(
                            color: widget.data.color,
                            fontWeight: FontWeight.w600,
                          ),
                        ),
                      ],
                    ),
                  ),
                ),
              ],
            ),
          ),
        // Lista campi compatta
        Padding(
          padding: const EdgeInsets.all(12),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: List.generate(
              widget.data.fields.length,
              (i) {
                final field = widget.data.fields[i];
                final isLast = i == widget.data.fields.length - 1;
                final isEven = i % 2 == 0;
                return _DbFieldRow(
                  field: field,
                  color: widget.data.color,
                  onCopy: widget.onCopyValue,
                  isLast: isLast,
                  isEven: isEven,
                );
              },
            ),
          ),
        ),
      ],
    );
  }
}

/// Riga compatta per un singolo field con layout orizzontale full-width
class _DbFieldRow extends StatelessWidget {
  final DbField field;
  final Color color;
  final void Function(String key, dynamic value)? onCopy;
  final bool isLast;
  final bool isEven;

  const _DbFieldRow({
    required this.field,
    required this.color,
    this.onCopy,
    required this.isLast,
    required this.isEven,
  });

  static String _getValueType(dynamic v) {
    if (v == null) return 'NULL';
    if (v is String) return 'TXT';
    if (v is int) return 'INT';
    if (v is double) return 'DBL';
    if (v is bool) return 'BOOL';
    if (v is DateTime) return 'DATE';
    if (v is List) return 'LIST';
    if (v is Map) return 'MAP';
    return 'OBJ';
  }

  static String _formatValue(dynamic v) {
    if (v == null) return 'null';
    if (v is String) return v.isEmpty ? '(empty)' : v;
    if (v is DateTime) return v.toString();
    if (v is bool) return v ? 'true' : 'false';
    if (v is num) return v.toString();
    return v.toString();
  }

  void _copyValue() {
    if (onCopy != null) {
      Clipboard.setData(ClipboardData(text: _formatValue(field.value)));
      onCopy!(field.key, field.value);
    }
  }

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final cs = theme.colorScheme;
    final tt = theme.textTheme;

    final valueType = _getValueType(field.value);
    final valueText = _formatValue(field.value);
    final isLongValue = valueText.length > 80;

    // Colore di sfondo alternato
    final backgroundColor = isEven
        ? cs.surfaceContainer.withValues(alpha: 0.5)
        : cs.surface.withValues(alpha: 0);

    return Padding(
      padding: EdgeInsets.only(bottom: isLast ? 0 : 4),
      child: InkWell(
        onTap: _copyValue,
        borderRadius: BorderRadius.circular(6),
        child: Container(
          padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 8),
          decoration: BoxDecoration(
            color: backgroundColor,
            borderRadius: BorderRadius.circular(6),
          ),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              // Header: key + type badge
              Row(
                children: [
                  Expanded(
                    child: Text(
                      field.key,
                      style: tt.labelMedium?.copyWith(
                        color: cs.onSurfaceVariant,
                        fontWeight: FontWeight.w600,
                        fontSize: 12,
                      ),
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                    ),
                  ),
                  const SizedBox(width: 8),
                  Container(
                    padding: const EdgeInsets.symmetric(
                      horizontal: 4,
                      vertical: 2,
                    ),
                    decoration: BoxDecoration(
                      color: cs.surfaceContainerHigh,
                      borderRadius: BorderRadius.circular(4),
                    ),
                    child: Text(
                      valueType,
                      style: tt.labelSmall?.copyWith(
                        color: cs.onSurfaceVariant,
                        fontSize: 9,
                        fontWeight: FontWeight.w700,
                        letterSpacing: 0.5,
                      ),
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 4),
              // Valore
              SelectableText(
                valueText,
                style: tt.bodyMedium?.copyWith(
                  color: cs.onSurface,
                  height: 1.3,
                  fontFamily: isLongValue ? 'monospace' : null,
                  fontSize: isLongValue ? 12 : 13,
                  fontWeight: FontWeight.w400,
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

