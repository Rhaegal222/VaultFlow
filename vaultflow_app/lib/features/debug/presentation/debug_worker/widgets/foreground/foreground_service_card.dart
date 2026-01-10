import 'package:flutter/material.dart';
import 'package:phosphor_flutter/phosphor_flutter.dart';
import 'package:vaultflow_app/common/widgets/controls/custom_control.dart';
import 'package:vaultflow_app/common/widgets/controls/actions/button_control.dart';
import 'package:vaultflow_app/features/debug/domain/entities/foreground_service_debug_info.dart';
import 'package:vaultflow_app/core/localization/l10n_extensions.dart';
import 'package:intl/intl.dart';

class ForegroundServiceCard extends StatefulWidget {
  final ForegroundServiceDebugInfo info;
  final VoidCallback? onStart;
  final VoidCallback? onStop;
  final VoidCallback? onForceGps;
  final bool isExecutingGps;

  const ForegroundServiceCard({
    super.key,
    required this.info,
    this.onStart,
    this.onStop,
    this.onForceGps,
    this.isExecutingGps = false,
  });

  @override
  State<ForegroundServiceCard> createState() => _ForegroundServiceCardState();
}

class _ForegroundServiceCardState extends State<ForegroundServiceCard> {
  bool _isExpanded = false;

  void _toggleExpansion() => setState(() => _isExpanded = !_isExpanded);

  String _formatDate(BuildContext context, String? dateStr) {
    if (dateStr == null) return context.l10n.debug_foreground_never;
    final date = DateTime.tryParse(dateStr);
    if (date == null) return context.l10n.debug_foreground_never;
    return DateFormat('dd/MM HH:mm:ss').format(date);
  }

  String _formatDuration(BuildContext context, String? dateStr) {
    if (dateStr == null) return '';
    final date = DateTime.tryParse(dateStr);
    if (date == null) return '';

    final duration = DateTime.now().difference(date);
    if (duration.inSeconds < 60) {
      return context.l10n.debug_foreground_secondsAgo(duration.inSeconds);
    }
    if (duration.inMinutes < 60) {
      return context.l10n.debug_foreground_minutesAgo(duration.inMinutes);
    }
    if (duration.inHours < 24) {
      return context.l10n.debug_foreground_hoursAgo(duration.inHours);
    }
    return context.l10n.debug_foreground_daysAgo(duration.inDays);
  }

  Color _getStatusColor() {
    return widget.info.isRunning ? Colors.green : Colors.grey;
  }

  IconData _getIcon() {
    return widget.info.isRunning
        ? PhosphorIcons.broadcast(PhosphorIconsStyle.fill)
        : PhosphorIcons.power(PhosphorIconsStyle.light);
  }

  String _getIntervalText(BuildContext context) {
    final interval = widget.info.gpsInterval;
    if (interval.inMinutes < 60) {
      return context.l10n.debug_foreground_intervalMinutes(interval.inMinutes);
    }
    return context.l10n.debug_foreground_intervalHours(interval.inHours);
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
                    label: context.l10n.debug_foreground_gpsInterval,
                    value: _getIntervalText(context),
                    color: Colors.blue,
                  ),
                  const SizedBox(height: 8),
                  _InfoRow(
                    icon: PhosphorIcons.mapPin(PhosphorIconsStyle.light),
                    label: context.l10n.debug_foreground_gpsSent,
                    value: widget.info.gpsExecutionCount.toString(),
                    color: Colors.purple,
                  ),
                  const SizedBox(height: 8),
                  _InfoRow(
                    icon: PhosphorIcons.clock(PhosphorIconsStyle.light),
                    label: context.l10n.debug_foreground_lastGps,
                    value: _formatDate(context, widget.info.lastGpsExecution),
                    subtitle:
                        _formatDuration(context, widget.info.lastGpsExecution),
                    color: Colors.orange,
                  ),
                  if (widget.info.lastGpsStatus != null) ...[
                    const SizedBox(height: 8),
                    _InfoRow(
                      icon: PhosphorIcons.sealCheck(PhosphorIconsStyle.light),
                      label: context.l10n.debug_foreground_lastStatus,
                      value: widget.info.lastGpsStatus!,
                      color: widget.info.lastGpsStatus == 'OK'
                          ? Colors.green
                          : Colors.red,
                    ),
                  ],
                ],
              ),
            ),
          ),

          // Action buttons footer
          const SizedBox(height: 16),
          Divider(color: cs.outlineVariant.withValues(alpha: 0.3), height: 1),
          const SizedBox(height: 16),
          Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              ControlButton(
                label: widget.info.isRunning
                    ? context.l10n.debug_foreground_stopService
                    : context.l10n.debug_foreground_startService,
                icon: widget.info.isRunning
                    ? PhosphorIcons.stop(PhosphorIconsStyle.light)
                    : PhosphorIcons.play(PhosphorIconsStyle.light),
                variant: widget.info.isRunning
                    ? ButtonVariant.outlined
                    : ButtonVariant.filled,
                onPressed:
                    widget.info.isRunning ? widget.onStop : widget.onStart,
              ),
              const SizedBox(height: 8),
              ControlButton(
                label: widget.isExecutingGps
                    ? context.l10n.debug_foreground_sendingGps
                    : context.l10n.debug_foreground_forceGps,
                icon: PhosphorIcons.mapPinLine(PhosphorIconsStyle.light),
                variant: ButtonVariant.filled,
                isLoading: widget.isExecutingGps,
                isEnabled: !widget.isExecutingGps,
                onPressed: widget.isExecutingGps ? null : widget.onForceGps,
              ),
            ],
          ),
        ],
      ),
    );

    return CustomControl(
      label: context.l10n.debug_foreground_title,
      subtitle: context.l10n.debug_foreground_subtitle,
      icon: _getIcon(),
      color: statusColor,
      pillText: widget.info.isRunning
          ? context.l10n.debug_foreground_statusRunning
          : context.l10n.debug_foreground_statusStopped,
      pillColor: statusColor,
      isEnabled: true,
      isExpanded: _isExpanded,
      onTap: _toggleExpansion,
      child: expandedChild,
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

