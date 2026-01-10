// lib/features/debug/presentation/debug_location/widgets/actions_widget.dart
import 'package:flutter/material.dart';
import 'package:phosphor_flutter/phosphor_flutter.dart';
import 'package:vaultflow_app/common/widgets/controls/controls.dart';
import 'package:vaultflow_app/features/debug/domain/entities/location_debug_info.dart';

class ActionsWidget extends StatefulWidget {
  final LocationDebugInfo info;
  final bool isLoading;
  final VoidCallback onRefresh;
  final VoidCallback onSend;

  const ActionsWidget({
    super.key,
    required this.info,
    required this.isLoading,
    required this.onRefresh,
    required this.onSend,
  });

  @override
  State<ActionsWidget> createState() => _ActionsWidgetState();
}

class _ActionsWidgetState extends State<ActionsWidget> {
  bool _expanded = false;

  @override
  Widget build(BuildContext context) {
    final isRefreshing = widget.isLoading;
    final canSend =
        widget.info.position != null && !widget.info.isSending && !isRefreshing;

    return CustomControl(
      icon: PhosphorIcons.gearSix(PhosphorIconsStyle.light),
      label: 'Azioni Debug',
      subtitle: 'Strumenti di test e verifica',
      color: Colors.teal,
      isExpanded: _expanded,
      onTap: () => setState(() => _expanded = !_expanded),
      child: Padding(
        padding: const EdgeInsets.only(top: 8.0),
        child: Column(
          children: [
            ControlButton(
              label: isRefreshing ? 'Aggiornando...' : 'Aggiorna Posizione',
              icon: PhosphorIcons.arrowsClockwise(PhosphorIconsStyle.light),
              variant: ButtonVariant.filled,
              isLoading: isRefreshing,
              onPressed: isRefreshing ? null : widget.onRefresh,
            ),
            const SizedBox(height: 12),
            ControlButton(
              label: widget.info.isSending ? 'Inviando...' : 'Invia al Server',
              icon: PhosphorIcons.uploadSimple(PhosphorIconsStyle.light),
              variant: ButtonVariant.outlined,
              isLoading: widget.info.isSending,
              isEnabled: canSend,
              onPressed: canSend ? widget.onSend : null,
            ),
          ],
        ),
      ),
    );
  }
}

