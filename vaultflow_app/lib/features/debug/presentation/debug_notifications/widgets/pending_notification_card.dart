import 'package:flutter/material.dart';
import 'package:vaultflow_app/common/widgets/controls/custom_control.dart';
import 'package:vaultflow_app/common/widgets/controls/actions/swipe_control.dart';
import 'package:vaultflow_app/common/widgets/controls/actions/button_control.dart';
import 'package:phosphor_flutter/phosphor_flutter.dart';
import 'package:intl/intl.dart';

class PendingNotificationCard extends StatefulWidget {
  final int id;
  final String title;
  final String body;
  final Map<String, dynamic>? payload;
  final bool canForce;
  final ValueChanged<int>? onForce;
  final ValueChanged<int>? onCancel;

  const PendingNotificationCard({
    super.key,
    required this.id,
    required this.title,
    required this.body,
    this.payload,
    this.canForce = false,
    this.onForce,
    this.onCancel,
  });

  @override
  State<PendingNotificationCard> createState() =>
      _PendingNotificationCardState();
}

class _PendingNotificationCardState extends State<PendingNotificationCard> {
  bool _isExpanded = false;

  void _toggleExpansion() => setState(() => _isExpanded = !_isExpanded);

  String _formatDate(String? dateStr) {
    if (dateStr == null) return 'N/A';
    final date = DateTime.tryParse(dateStr);
    if (date == null) return 'N/A';
    return DateFormat('dd/MM HH:mm:ss').format(date);
  }

  String _formatDuration(int? seconds) {
    if (seconds == null) return '';
    return '${seconds}s';
  }

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final cs = theme.colorScheme;

    final payloadMap = widget.payload ?? {};
    final createdAt = payloadMap['createdAt'] as String?;
    final scheduledAt = payloadMap['scheduledAt'] as String?;
    final duration = payloadMap['duration'] as int?;
    final rawPayload = payloadMap['raw'] as String?;

    final expandedChild = Padding(
      padding: const EdgeInsets.only(top: 8.0),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          // Details section
          Column(
            children: [
              _InfoRow(
                icon: PhosphorIcons.hash(PhosphorIconsStyle.light),
                label: 'ID',
                value: widget.id.toString(),
                color: Colors.grey,
              ),
              const SizedBox(height: 8),
              if (createdAt != null) ...[
                _InfoRow(
                  icon: PhosphorIcons.clock(PhosphorIconsStyle.light),
                  label: 'Creato il',
                  value: _formatDate(createdAt),
                  color: Colors.blue,
                ),
                const SizedBox(height: 8),
              ],
              if (scheduledAt != null) ...[
                _InfoRow(
                  icon: PhosphorIcons.clockCountdown(PhosphorIconsStyle.light),
                  label: 'Programmato per',
                  value: _formatDate(scheduledAt),
                  subtitle: duration != null
                      ? '(Tra ${_formatDuration(duration)})'
                      : null,
                  color: Colors.orange,
                ),
                const SizedBox(height: 8),
              ],
              if (rawPayload != null) ...[
                _InfoRow(
                  icon: PhosphorIcons.code(PhosphorIconsStyle.light),
                  label: 'Payload Raw',
                  value: rawPayload,
                  color: Colors.purple,
                ),
                const SizedBox(height: 8),
              ],
            ],
          ),

          // Action buttons footer
          if (widget.canForce && widget.onForce != null ||
              widget.onCancel != null) ...[
            const SizedBox(height: 16),
            Divider(color: cs.outlineVariant.withValues(alpha: 0.3), height: 1),
            const SizedBox(height: 16),
            Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                if (widget.canForce && widget.onForce != null)
                  ControlButton(
                    label: 'Forza Avvio Ora',
                    icon: PhosphorIcons.lightning(PhosphorIconsStyle.light),
                    variant: ButtonVariant.filled,
                    onPressed: () => widget.onForce?.call(widget.id),
                  ),
                if (widget.canForce &&
                    widget.onForce != null &&
                    widget.onCancel != null)
                  const SizedBox(height: 8),
                if (widget.onCancel != null)
                  ControlButton(
                    label: 'Cancella Pianificazione',
                    icon: PhosphorIcons.trash(PhosphorIconsStyle.light),
                    variant: ButtonVariant.outlined,
                    onPressed: () => widget.onCancel?.call(widget.id),
                  ),
              ],
            ),
          ],
        ],
      ),
    );

    // Core content using CustomControl for consistent styling
    final core = CustomControl(
      label: widget.title,
      subtitle: widget.body.isNotEmpty ? widget.body : 'No body content',
      icon: PhosphorIcons.bellRinging(PhosphorIconsStyle.light),
      color: cs.primary,
      pillText: 'Pending',
      pillColor: Colors.orange,
      isEnabled: true,
      isExpanded: _isExpanded,
      onTap: _toggleExpansion,
      child: expandedChild,
    );

    // Wrapping core in SwipeControl for actions
    return SwipeControl(
      // Left swipe to Cancel (Red)
      onSwipeLeft: widget.onCancel != null
          ? SwipeAction(
              icon: PhosphorIcons.trash(PhosphorIconsStyle.light),
              label: 'Cancel',
              color: cs.error,
              onTriggered: () async => widget.onCancel!(widget.id),
            )
          : null,
      // Right swipe to Force (Blue) - only if canForce is true
      onSwipeRight: (widget.canForce && widget.onForce != null)
          ? SwipeAction(
              icon: PhosphorIcons.lightning(PhosphorIconsStyle.light),
              label: 'Force',
              color: Colors.blue,
              onTriggered: () async => widget.onForce!(widget.id),
            )
          : null,
      label: widget.title,
      icon: PhosphorIcons.bellRinging(PhosphorIconsStyle.light),
      color: cs.primary,
      child: core,
    );
  }
}

class _InfoRow extends StatelessWidget {
  final IconData icon;
  final String label;
  final String value;
  final String? subtitle;
  final Color color;

  const _InfoRow({
    required this.icon,
    required this.label,
    required this.value,
    this.subtitle,
    required this.color,
  });

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final cs = theme.colorScheme;
    final tt = theme.textTheme;

    return Row(
      children: [
        Icon(icon, size: 16, color: color),
        const SizedBox(width: 10),
        Expanded(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(
                label,
                style: tt.bodySmall?.copyWith(
                  color: cs.onSurfaceVariant,
                  fontSize: 11,
                ),
              ),
              if (subtitle != null && subtitle!.isNotEmpty) ...[
                const SizedBox(height: 2),
                Text(
                  subtitle!,
                  style: tt.bodySmall?.copyWith(
                    color: cs.onSurfaceVariant.withValues(alpha: 0.7),
                    fontSize: 10,
                  ),
                ),
              ],
            ],
          ),
        ),
        Text(
          value,
          style: tt.bodyMedium?.copyWith(
            fontWeight: FontWeight.w600,
            color: cs.onSurface,
          ),
        ),
      ],
    );
  }
}

