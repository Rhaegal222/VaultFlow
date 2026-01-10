// lib/features/debug/presentation/debug_location/widgets/technical_details_widget.dart
import 'package:flutter/material.dart';
import 'package:phosphor_flutter/phosphor_flutter.dart';
import 'package:vaultflow_app/common/widgets/controls/controls.dart';
import 'package:vaultflow_app/core/location/domain/entities/user_position.dart';
import 'package:vaultflow_app/features/debug/presentation/debug_location/widgets/detail_item.dart';

class TechnicalDetailsWidget extends StatefulWidget {
  final UserPosition? position;

  const TechnicalDetailsWidget({
    super.key,
    required this.position,
  });

  @override
  State<TechnicalDetailsWidget> createState() => _TechnicalDetailsWidgetState();
}

class _TechnicalDetailsWidgetState extends State<TechnicalDetailsWidget> {
  bool _expanded = false;

  @override
  Widget build(BuildContext context) {
    final p = widget.position;
    return CustomControl(
      icon: PhosphorIcons.info(PhosphorIconsStyle.light),
      label: 'Dettagli Tecnici',
      subtitle: p != null
          ? '${p.latitude.toStringAsFixed(4)}, ${p.longitude.toStringAsFixed(4)} • ${p.speed.toStringAsFixed(1)} m/s'
          : 'Nessun dato',
      color: Colors.purple,
      isExpanded: _expanded,
      onTap: () => setState(() => _expanded = !_expanded),
      child: Padding(
        padding: const EdgeInsets.only(top: 8.0),
        child: p != null
            ? Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  DetailItem(
                    label: 'Orario Rilevamento',
                    value: p.timestamp.toLocal().toString().split('.')[0],
                    icon: PhosphorIcons.clock(PhosphorIconsStyle.light),
                  ),
                  const SizedBox(height: 8),
                  DetailItem(
                    label: 'Altitudine',
                    value: '${p.altitude.toStringAsFixed(1)} m',
                    icon: PhosphorIcons.mountains(PhosphorIconsStyle.light),
                  ),
                  const SizedBox(height: 8),
                  DetailItem(
                    label: 'Velocità',
                    value: '${(p.speed * 3.6).toStringAsFixed(1)} km/h',
                    icon: PhosphorIcons.speedometer(PhosphorIconsStyle.light),
                  ),
                  const SizedBox(height: 8),
                  DetailItem(
                    label: 'Direzione',
                    value: '${p.heading.toStringAsFixed(0)}°',
                    icon: PhosphorIcons.compass(PhosphorIconsStyle.light),
                  ),
                  if (p.isMocked) ...[
                    const SizedBox(height: 8),
                    DetailItem(
                      label: 'Tipo Posizione',
                      value: 'Simulata (Mock)',
                      icon:
                          PhosphorIcons.warningCircle(PhosphorIconsStyle.light),
                      isWarning: true,
                    ),
                  ],
                ],
              )
            : const Center(
                child: Padding(
                  padding: EdgeInsets.all(8.0),
                  child: Text('Dati non disponibili'),
                ),
              ),
      ),
    );
  }
}

