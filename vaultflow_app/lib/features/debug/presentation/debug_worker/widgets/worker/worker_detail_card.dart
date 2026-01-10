import 'package:flutter/material.dart';
import 'package:phosphor_flutter/phosphor_flutter.dart';
import 'package:vaultflow_app/common/widgets/controls/custom_control.dart';
import 'package:vaultflow_app/common/widgets/controls/actions/button_control.dart';
import 'package:vaultflow_app/common/widgets/controls/actions/swipe_control.dart';
import 'package:intl/intl.dart';

class WorkerDetailCard extends StatefulWidget {
  final String name;
  final String workerKey;
  final String description;
  final String interval;
  final bool isScheduled;
  final String statusText;
  final int executionCount;
  final String? lastExecution;
  final String? nextExecution;
  final String? lastStatus;
  final VoidCallback? onForceRun;
  final VoidCallback? onCancel;
  final VoidCallback? onTap;
  final bool isExecuting;

  const WorkerDetailCard({
    super.key,
    required this.name,
    required this.workerKey,
    required this.description,
    required this.interval,
    required this.isScheduled,
    required this.statusText,
    required this.executionCount,
    this.lastExecution,
    this.nextExecution,
    this.lastStatus,
    this.onForceRun,
    this.onCancel,
    this.onTap,
    this.isExecuting = false,
  });

  @override
  State<WorkerDetailCard> createState() => _WorkerDetailCardState();
}

class _WorkerDetailCardState extends State<WorkerDetailCard> {
  bool _isExpanded = false;

  void _toggleExpansion() => setState(() => _isExpanded = !_isExpanded);

  String _formatDate(String? dateStr) {
    if (dateStr == null) return 'Mai';
    final date = DateTime.tryParse(dateStr);
    if (date == null) return 'Mai';
    return DateFormat('dd/MM HH:mm:ss').format(date);
  }

  String _formatDuration(String? dateStr) {
    if (dateStr == null) return '';
    final date = DateTime.tryParse(dateStr);
    if (date == null) return '';

    final duration = DateTime.now().difference(date);
    if (duration.inSeconds < 60) return '${duration.inSeconds}s fa';
    if (duration.inMinutes < 60) return '${duration.inMinutes}m fa';
    if (duration.inHours < 24) return '${duration.inHours}h fa';
    return '${duration.inDays}g fa';
  }

  Color _getStatusColor() {
    if (!widget.isScheduled) return Colors.grey;
    if (widget.lastStatus == 'OK') return Colors.green;
    if (widget.lastStatus == 'FAIL') return Colors.red;
    return Colors.blue;
  }

  IconData _getIcon() {
    return widget.isScheduled
        ? PhosphorIcons.checkCircle(PhosphorIconsStyle.light)
        : PhosphorIcons.xCircle(PhosphorIconsStyle.light);
  }

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final cs = theme.colorScheme;
    final statusColor = _getStatusColor();

    final expandedChild = Padding(
      padding: const EdgeInsets.only(top: 8.0),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          // Scrollable details section
          ConstrainedBox(
            constraints: const BoxConstraints(maxHeight: 300),
            child: SingleChildScrollView(
              child: Column(
                children: [
                  _InfoRow(
                    icon: PhosphorIcons.timer(PhosphorIconsStyle.light),
                    label: 'Intervallo',
                    value: widget.interval,
                    color: Colors.blue,
                  ),
                  const SizedBox(height: 8),
                  _InfoRow(
                    icon: PhosphorIcons.repeat(PhosphorIconsStyle.light),
                    label: 'Esecuzioni',
                    value: widget.executionCount.toString(),
                    color: Colors.purple,
                  ),
                  const SizedBox(height: 8),
                  _InfoRow(
                    icon: PhosphorIcons.clock(PhosphorIconsStyle.light),
                    label: 'Ultima Esecuzione',
                    value: _formatDate(widget.lastExecution),
                    subtitle: _formatDuration(widget.lastExecution),
                    color: Colors.orange,
                  ),
                  const SizedBox(height: 8),
                  if (widget.isScheduled && widget.nextExecution != null) ...[
                    _InfoRow(
                      icon: PhosphorIcons.clockCountdown(
                          PhosphorIconsStyle.light),
                      label: 'Prossima (stimata)',
                      value: _formatDate(widget.nextExecution),
                      color: Colors.teal,
                    ),
                    const SizedBox(height: 8),
                  ],
                  _InfoRow(
                    icon: PhosphorIcons.sealCheck(PhosphorIconsStyle.light),
                    label: 'Ultimo Stato',
                    value: widget.lastStatus ?? 'N/D',
                    color:
                        widget.lastStatus == 'OK' ? Colors.green : Colors.red,
                  ),
                ],
              ),
            ),
          ),

          // Action buttons footer
          if (widget.onForceRun != null ||
              widget.onCancel != null ||
              widget.onTap != null) ...[
            const SizedBox(height: 16),
            Divider(color: cs.outlineVariant.withValues(alpha: 0.3), height: 1),
            const SizedBox(height: 16),
            Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                if (widget.onTap != null)
                  ControlButton(
                    label: 'Visualizza Log',
                    icon: PhosphorIcons.file(PhosphorIconsStyle.light),
                    variant: ButtonVariant.outlined,
                    onPressed: widget.onTap,
                  ),
                if (widget.onTap != null && widget.onForceRun != null)
                  const SizedBox(height: 8),
                if (widget.onForceRun != null)
                  ControlButton(
                    label: widget.isExecuting
                        ? 'Esecuzione...'
                        : 'Forza Esecuzione',
                    icon: PhosphorIcons.lightning(PhosphorIconsStyle.light),
                    variant: ButtonVariant.filled,
                    isLoading: widget.isExecuting,
                    isEnabled: !widget.isExecuting,
                    onPressed: widget.isExecuting ? null : widget.onForceRun,
                  ),
                if (widget.onForceRun != null && widget.onCancel != null)
                  const SizedBox(height: 8),
                if (widget.onCancel != null)
                  ControlButton(
                    label: 'Cancella',
                    icon: PhosphorIcons.trash(PhosphorIconsStyle.light),
                    variant: ButtonVariant.filled,
                    isDestructive: true,
                    onPressed: widget.onCancel,
                  ),
              ],
            ),
          ],
        ],
      ),
    );

    final core = CustomControl(
      label: widget.name,
      subtitle: widget.description,
      icon: _getIcon(),
      color: statusColor,
      pillText: widget.statusText,
      pillColor: statusColor,
      isEnabled: true,
      isExpanded: _isExpanded,
      onTap: _toggleExpansion,
      child: expandedChild,
    );

    final borderedCore = widget.lastStatus == 'FAIL'
        ? Container(
            decoration: BoxDecoration(
              border: Border.all(color: cs.error, width: 1.5),
              borderRadius: BorderRadius.circular(14),
            ),
            clipBehavior: Clip.antiAlias,
            child: core,
          )
        : core;

    return SwipeControl(
      onSwipeRight: widget.onForceRun != null
          ? SwipeAction(
              icon: PhosphorIcons.lightning(PhosphorIconsStyle.light),
              label: 'Forza',
              color: Colors.blue,
              onTriggered: () async => widget.onForceRun?.call(),
            )
          : null,
      onSwipeLeft: widget.onCancel != null
          ? SwipeAction(
              icon: PhosphorIcons.trash(PhosphorIconsStyle.light),
              label: 'Cancella',
              color: Colors.red,
              onTriggered: () async => widget.onCancel?.call(),
            )
          : null,
      label: widget.name,
      icon: _getIcon(),
      color: statusColor,
      child: borderedCore,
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

