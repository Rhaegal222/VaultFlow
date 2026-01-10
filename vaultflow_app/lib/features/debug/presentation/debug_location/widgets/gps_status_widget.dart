// lib/features/debug/presentation/debug_location/widgets/gps_status_widget.dart
import 'package:flutter/material.dart';
import 'package:vaultflow_app/core/location/domain/entities/user_position.dart';
import 'package:phosphor_flutter/phosphor_flutter.dart';
import 'package:intl/intl.dart';
import 'package:vaultflow_app/common/widgets/controls/controls.dart';
import 'package:vaultflow_app/features/debug/domain/entities/location_debug_info.dart';
import 'package:vaultflow_app/features/debug/presentation/debug_location/widgets/detail_item.dart';

class GpsStatusWidget extends StatefulWidget {
  final LocationDebugInfo info;

  const GpsStatusWidget({
    super.key,
    required this.info,
  });

  @override
  State<GpsStatusWidget> createState() => _GpsStatusWidgetState();
}

class _GpsStatusWidgetState extends State<GpsStatusWidget> {
  bool _expanded = false;

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final cs = theme.colorScheme;
    final tt = theme.textTheme;

    final hasError = widget.info.errorMessage != null;
    final p = widget.info.position;
    final isMocked = p?.isMocked ?? false;

    String getStatusSummary() {
      if (hasError) {
        return widget.info.errorMessage ?? 'Errore di localizzazione';
      }
      if (p == null) {
        return 'Acquisizione posizione...';
      }
      final accuracy = p.accuracy.toStringAsFixed(1);
      return 'Accuratezza: ${accuracy}m${isMocked ? ' (Simulata)' : ''}';
    }

    final color =
        hasError ? cs.error : (isMocked ? Colors.orange : Colors.green);
    final pillText = hasError ? 'ERRORE' : (isMocked ? 'SIMULATA' : 'OK');
    final pillColor =
        hasError ? cs.error : (isMocked ? Colors.orange : cs.primary);

    return CustomControl(
      icon: hasError
          ? PhosphorIcons.warningCircle(PhosphorIconsStyle.light)
          : PhosphorIcons.navigationArrow(PhosphorIconsStyle.light),
      label: 'Stato GPS',
      subtitle: getStatusSummary(),
      color: color,
      pillText: pillText,
      pillColor: pillColor,
      isExpanded: _expanded,
      onTap: () => setState(() => _expanded = !_expanded),
      child: Padding(
        padding: const EdgeInsets.only(top: 8.0),
        child: hasError
            ? Text(
                widget.info.errorMessage ?? 'Errore di localizzazione',
                style: tt.bodyMedium?.copyWith(
                  color: cs.error,
                  fontWeight: FontWeight.w600,
                ),
              )
            : _buildStatusDetails(p),
      ),
    );
  }

  Widget _buildStatusDetails(UserPosition? p) {
    if (p == null) return const SizedBox.shrink();
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        DetailItem(
          label: 'Coordinate',
          value:
              '${p.latitude.toStringAsFixed(6)}, ${p.longitude.toStringAsFixed(6)}',
          icon: PhosphorIcons.navigationArrow(PhosphorIconsStyle.light),
        ),
        if (widget.info.address != null) ...[
          const SizedBox(height: 8),
          DetailItem(
            label: 'Indirizzo',
            value: widget.info.address!,
            icon: PhosphorIcons.mapPin(PhosphorIconsStyle.light),
          ),
        ],
        const SizedBox(height: 8),
        DetailItem(
          label: 'Accuratezza',
          value: '${p.accuracy.toStringAsFixed(1)} metri',
          icon: PhosphorIcons.crosshair(PhosphorIconsStyle.light),
        ),
        const SizedBox(height: 8),
        DetailItem(
          label: 'Timestamp',
          value: DateFormat('dd/MM/yyyy HH:mm:ss').format(
            p.timestamp,
          ),
          icon: PhosphorIcons.clock(PhosphorIconsStyle.light),
        ),
      ],
    );
  }
}

