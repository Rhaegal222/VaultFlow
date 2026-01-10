// lib/features/debug/presentation/debug_database/widgets/db/db_column_selector.dart

import 'package:flutter/material.dart';
import 'package:phosphor_flutter/phosphor_flutter.dart';
import 'package:vaultflow_app/common/widgets/controls/controls.dart';
import 'package:vaultflow_app/common/widgets/theme/colors/feature_colors.dart';

/// Widget per la selezione delle colonne visibili in una tabella del database.
/// Presenta una lista di checkbox per attivare/disattivare la visibilità delle colonne.
class DbColumnSelector extends StatefulWidget {
  /// Tutte le colonne disponibili nella tabella
  final List<String> availableColumns;

  /// Colonne attualmente visibili
  final List<String> visibleColumns;

  /// Callback invocato ogni volta che la selezione cambia
  final ValueChanged<List<String>>? onSelectionChanged;

  const DbColumnSelector({
    super.key,
    required this.availableColumns,
    required this.visibleColumns,
    this.onSelectionChanged,
  });

  /// Mostra il selettore in un modale
  static Future<List<String>?> show({
    required BuildContext context,
    required List<String> availableColumns,
    required List<String> visibleColumns,
  }) async {
    // Variabile per tracciare le colonne selezionate
    List<String>? selectedColumns;

    final confirmed = await ControlDialog.show<bool>(
      context: context,
      title: 'Seleziona Colonne',
      titleIcon: PhosphorIcons.columns(PhosphorIconsStyle.light),
      maxWidth: 600,
      barrierDismissible: true,
      child: DbColumnSelector(
        availableColumns: availableColumns,
        visibleColumns: visibleColumns,
        onSelectionChanged: (selected) {
          selectedColumns = selected;
        },
      ),
      actions: [
        const DialogAction<bool>(
          label: 'Annulla',
          result: false,
        ),
        const DialogAction<bool>(
          label: 'Applica',
          result: true,
          isPrimary: true,
        ),
      ],
    );

    // Restituisci le colonne selezionate solo se confermato
    return confirmed == true ? selectedColumns : null;
  }

  @override
  State<DbColumnSelector> createState() => _DbColumnSelectorState();
}

class _DbColumnSelectorState extends State<DbColumnSelector> {
  late List<String> _selectedColumns;
  late TextEditingController _searchController;
  String _searchQuery = '';

  @override
  void initState() {
    super.initState();
    _selectedColumns = List.from(widget.visibleColumns);
    _searchController = TextEditingController();
    // Notifica la selezione iniziale
    WidgetsBinding.instance.addPostFrameCallback((_) {
      _notifySelection();
    });
  }

  @override
  void dispose() {
    _searchController.dispose();
    super.dispose();
  }

  void _notifySelection() {
    widget.onSelectionChanged?.call(_selectedColumns);
  }

  List<String> get _filteredColumns {
    if (_searchQuery.isEmpty) return widget.availableColumns;
    final query = _searchQuery.toLowerCase();
    return widget.availableColumns
        .where((col) => col.toLowerCase().contains(query))
        .toList();
  }

  bool get _allSelected {
    final filtered = _filteredColumns;
    return filtered.isNotEmpty &&
        filtered.every((col) => _selectedColumns.contains(col));
  }

  void _toggleAll() {
    setState(() {
      final filtered = _filteredColumns;
      if (_allSelected) {
        // Deseleziona tutti i filtrati
        _selectedColumns.removeWhere((col) => filtered.contains(col));
      } else {
        // Seleziona tutti i filtrati
        for (final col in filtered) {
          if (!_selectedColumns.contains(col)) {
            _selectedColumns.add(col);
          }
        }
      }
      _notifySelection();
    });
  }

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final cs = theme.colorScheme;
    final tt = theme.textTheme;
    final filtered = _filteredColumns;

    return Column(
      mainAxisSize: MainAxisSize.min,
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        // Barra di ricerca
        TextControl(
          controller: _searchController,
          onChanged: (value) {
            setState(() => _searchQuery = value);
          },
          label: 'Cerca colonne',
          placeholder: 'Filtra per nome...',
          prefixIcon:
              Icon(PhosphorIcons.magnifyingGlass(PhosphorIconsStyle.light)),
          color: cs.primary,
          suffixIcon: _searchQuery.isNotEmpty
              ? IconButton(
                  icon: Icon(PhosphorIcons.x(PhosphorIconsStyle.light)),
                  onPressed: () {
                    setState(() {
                      _searchQuery = '';
                      _searchController.clear();
                    });
                  },
                )
              : null,
        ),

        const SizedBox(height: 16),

        // Statistiche e azioni
        Row(
          mainAxisAlignment: MainAxisAlignment.spaceBetween,
          children: [
            Text(
              '${_selectedColumns.length} di ${widget.availableColumns.length} selezionate',
              style: tt.bodyMedium?.copyWith(
                color: cs.onSurfaceVariant,
                fontWeight: FontWeight.w500,
              ),
            ),
            TextButton.icon(
              onPressed: filtered.isEmpty ? null : _toggleAll,
              icon: Icon(
                _allSelected
                    ? PhosphorIcons.checkSquare(PhosphorIconsStyle.light)
                    : PhosphorIcons.square(PhosphorIconsStyle.light),
                size: 18,
              ),
              label: Text(_allSelected ? 'Deseleziona' : 'Seleziona tutto'),
            ),
          ],
        ),

        const SizedBox(height: 8),
        const Divider(height: 1),
        const SizedBox(height: 8),

        // Lista colonne - SENZA scroll interno
        if (filtered.isEmpty)
          _buildEmptyState(context)
        else
          ...filtered.map((column) => _buildColumnTile(context, column)),
      ],
    );
  }

  Widget _buildColumnTile(BuildContext context, String column) {
    final isSelected = _selectedColumns.contains(column);
    final color = FeatureColors.colorForKey(
      column,
      excludedTones: {0, 1, 2},
      excludedGroups: {'yellow', 'lightGreen', 'red'},
      minLuminance: 0.1,
      maxLuminance: 0.5,
    );

    return Padding(
      padding: const EdgeInsets.only(bottom: 8),
      child: StandardSelector(
        label: column,
        icon: PhosphorIcons.columns(PhosphorIconsStyle.light),
        color: color,
        isSelected: isSelected,
        onTap: () {
          setState(() {
            if (isSelected) {
              _selectedColumns.remove(column);
            } else {
              _selectedColumns.add(column);
            }
            _notifySelection();
          });
        },
      ),
    );
  }

  Widget _buildEmptyState(BuildContext context) {
    final theme = Theme.of(context);
    final cs = theme.colorScheme;
    final tt = theme.textTheme;

    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 32),
      child: Column(
        mainAxisSize: MainAxisSize.min,
        children: [
          Icon(
            PhosphorIcons.magnifyingGlass(PhosphorIconsStyle.light),
            size: 48,
            color: cs.onSurfaceVariant.withValues(alpha: 0.5),
          ),
          const SizedBox(height: 16),
          Text(
            'Nessuna colonna trovata',
            style: tt.titleMedium?.copyWith(
              color: cs.onSurfaceVariant,
            ),
          ),
          const SizedBox(height: 8),
          Text(
            'Prova con un altro termine di ricerca',
            style: tt.bodyMedium?.copyWith(
              color: cs.onSurfaceVariant.withValues(alpha: 0.7),
            ),
            textAlign: TextAlign.center,
          ),
        ],
      ),
    );
  }
}

