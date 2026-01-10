import 'dart:convert';
import 'dart:io';
import 'package:flutter/foundation.dart';
import 'package:flutter/material.dart';
import 'package:vaultflow_app/common/widgets/layouts/constants.dart';
import 'package:vaultflow_app/common/widgets/controls/base/ui_control.dart';
import 'package:vaultflow_app/core/infrastructure/domain/entities/picked_file.dart';
import 'package:vaultflow_app/core/infrastructure/domain/services/file_picker_service.dart';
import 'package:get_it/get_it.dart';

@immutable
class FileAttachment {
  final String name;
  final int size;
  final String? path;
  final Uint8List? bytes;
  final String? mimeType;
  final String? base64;

  const FileAttachment({
    required this.name,
    required this.size,
    this.path,
    this.bytes,
    this.mimeType,
    this.base64,
  });

  String get prettySize {
    const kb = 1024, mb = 1024 * 1024;
    if (size >= mb) return '${(size / mb).toStringAsFixed(2)} MB';
    if (size >= kb) return '${(size / kb).toStringAsFixed(1)} KB';
    return '$size B';
  }

  String? get base64OrCompute =>
      base64 ?? (bytes != null ? base64Encode(bytes!) : null);
}

class FileControl extends UiControl {
  /// Lista di file selezionati (gestita dal parent).
  final List<FileAttachment> files;

  /// Callback quando cambia l’elenco.
  final ValueChanged<List<FileAttachment>>? onChanged;

  /// Compatibilità: se vuoi mantenerlo, ma viene ignorato se [singleSelection] è true.
  final bool allowMultiple;

  /// Filtri.
  final List<String>? allowedExtensions;
  final double? maxFileSizeMB;

  /// Converte i file selezionati in Base64.
  final bool encodeToBase64;

  /// Icona/colore in testata.
  final IconData icon;
  final Color color;

  const FileControl({
    super.key,
    required super.label,
    required this.files,
    this.onChanged,
    this.allowMultiple = false,
    this.allowedExtensions,
    this.maxFileSizeMB,
    this.encodeToBase64 = false,
    required this.icon,
    required this.color,
    super.isEnabled,
    super.isDestructive,
    super.pillText,
    super.pillColor,
    super.size,
  }) : super(wrapWithDecorator: false);

  @override
  Widget buildCore(BuildContext context) {
    final theme = Theme.of(context);
    final cs = theme.colorScheme;
    final effectiveColor = isDestructive
        ? cs.error
        : (isEnabled ? color : cs.onSurface.withValues(alpha: 0.4));

    return Container(
      decoration: BoxDecoration(
        color: cs.surface, // interno più chiaro
        borderRadius: BorderRadius.circular(LayoutConstants.radius16),
        border: Border.all(
          color: cs.outlineVariant.withValues(alpha: 0.5),
          width: LayoutConstants.borderWidth,
        ),
      ),
      child: Material(
        color: Colors.transparent,
        shape: RoundedRectangleBorder(
          borderRadius: BorderRadius.circular(LayoutConstants.radius16),
        ),
        clipBehavior: Clip.antiAlias, // ripple clip
        child: InkWell(
          onTap: isEnabled ? () => _pickFiles(context) : null,
          borderRadius: BorderRadius.circular(LayoutConstants.radius16),
          child: Padding(
            padding: const EdgeInsets.all(LayoutConstants.spacing16),
            child: Row(
              children: [
                _buildIconContainer(effectiveColor),
                const SizedBox(width: LayoutConstants.spacing12),
                Expanded(
                  child: _Header(
                    label: label!,
                    files: files,
                    enabled: isEnabled,
                    singleSelection:
                        !allowMultiple, // se vuoi basarti su allowMultiple
                  ),
                ),
                // niente icona a destra
              ],
            ),
          ),
        ),
      ),
    );
  }

  Widget _buildIconContainer(Color effectiveColor) {
    return Container(
      width: 48,
      height: 48,
      decoration: BoxDecoration(
        color: color.withValues(alpha: isEnabled ? 0.1 : 0.05),
        borderRadius: BorderRadius.circular(LayoutConstants.radius12),
      ),
      child: Icon(icon, color: effectiveColor, size: 24),
    );
  }

  /// Metodo aggiornato per la selezione file
  Future<void> _pickFiles(BuildContext context) async {
    debugPrint('🔍 FileControl._pickFiles: onChanged=${onChanged != null}');

    if (onChanged == null) {
      debugPrint('⚠️ onChanged callback è null, ignorando');
      return;
    }

    try {
      debugPrint('📁 Invocazione file picker: multiple=$allowMultiple');

      final result = await GetIt.I<FilePickerService>().pickFiles(
        allowMultiple: allowMultiple,
        allowedExtensions: allowedExtensions ?? const [],
        withData: kIsWeb || encodeToBase64,
      );

      final files = result.fold(
        (failure) {
          debugPrint('❌ Errore file picker: $failure');
          return <PickedFile>[];
        },
        (files) => files,
      );

      debugPrint('✅ File picker completato: ${files.length} file selezionati');

      if (files.isEmpty) {
        debugPrint('ℹ️ Nessun file selezionato o cancellato');
        return;
      }

      final int? maxBytes =
          maxFileSizeMB != null ? (maxFileSizeMB! * 1024 * 1024).round() : null;

      final List<FileAttachment> picked = [];

      for (final PickedFile f in files) {
        // Leggi i bytes se presenti
        Uint8List? data = f.bytes;

        // Se serve Base64 ma non abbiamo bytes, prova da path (mobile)
        if (encodeToBase64 && data == null && f.path != null && !kIsWeb) {
          try {
            data = await File(f.path!).readAsBytes();
            debugPrint(
                '📦 Bytes letti da path: ${f.name} (${data.length} bytes)');
          } catch (e) {
            debugPrint('⚠️ Errore lettura bytes da path ${f.path}: $e');
          }
        }

        // Verifica dimensione massima
        if (maxBytes != null && f.size > maxBytes) {
          debugPrint('⚠️ File ${f.name} scartato (${f.size} > $maxBytes)');
          continue;
        }

        // Crea attachment
        final attachment = FileAttachment(
          name: f.name,
          size: f.size,
          path: f.path,
          bytes: data,
          mimeType: f.mimeType,
          base64: encodeToBase64 && data != null ? base64Encode(data) : null,
        );

        picked.add(attachment);
        debugPrint('✅ File aggiunto: ${f.name} (${attachment.prettySize})');
      }

      if (picked.isEmpty) {
        debugPrint('ℹ️ Nessun file valido dopo i filtri');
        return;
      }

      // Aggiorna lista: sostituisci se single, aggiungi se multiple
      final List<FileAttachment> updated = !allowMultiple
          ? picked
          : (List<FileAttachment>.from(files)..addAll(picked)); // Aggiungi

      debugPrint('✅ Callback onChanged con ${updated.length} file totali');
      onChanged!(updated);
    } catch (e, st) {
      debugPrint('❌ Errore _pickFiles: $e\n$st');
    }
  }
}

class _Header extends StatelessWidget {
  final String label;
  final List<FileAttachment> files;
  final bool enabled;
  final bool singleSelection;

  const _Header({
    required this.label,
    required this.files,
    required this.enabled,
    required this.singleSelection,
  });

  String _truncate(String s, {int max = 22}) =>
      s.length <= max ? s : '${s.substring(0, max - 1)}…';

  /// Costruisce "nome1, nome2 … e altri N"
  String _buildNames() {
    if (files.isEmpty) {
      return singleSelection ? 'Aggiungi allegato' : 'Aggiungi allegati';
    }
    if (files.length == 1) {
      return _truncate(files.first.name);
    }
    if (files.length == 2) {
      return '${_truncate(files[0].name)}, ${_truncate(files[1].name)}';
    }
    // >= 3
    final first = _truncate(files[0].name);
    final second = _truncate(files[1].name);
    final remaining = files.length - 2;
    return '$first, $second … e altri $remaining';
  }

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final cs = theme.colorScheme;
    final tt = theme.textTheme;

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        // Titolo in grassetto
        Text(
          label,
          style: tt.titleMedium?.copyWith(
            fontWeight: FontWeight.w700,
            color: cs.onSurface,
          ),
        ),
        const SizedBox(height: 2),
        Text(
          _buildNames(),
          maxLines: 1,
          overflow: TextOverflow.ellipsis,
          style: tt.bodySmall?.copyWith(
            fontWeight: FontWeight.normal,
            fontSize: 13,
            color: enabled
                ? (files.isNotEmpty ? cs.primary : cs.onSurfaceVariant)
                : cs.onSurface.withValues(alpha: 0.5),
          ),
        ),
      ],
    );
  }
}

