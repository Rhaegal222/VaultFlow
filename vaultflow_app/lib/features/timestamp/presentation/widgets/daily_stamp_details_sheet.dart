import 'package:flutter/material.dart';
import 'package:phosphor_flutter/phosphor_flutter.dart';
import 'package:vaultflow_app/common/widgets/controls/inputs/control_sheet.dart';
import 'package:vaultflow_app/core/localization/l10n_extensions.dart';
import 'package:vaultflow_app/features/timestamp/domain/entities/work_schedule.dart';
import 'package:vaultflow_app/features/timestamp/presentation/widgets/daily_stamp_card.dart'; // For SlotInfo
import 'package:vaultflow_app/features/timestamp/domain/entities/timestamp.dart';

class DailyStampDetailsSheet extends StatefulWidget {
  final List<SlotInfo> slots;
  final List<WorkSchedule>? workSchedules;
  final bool isOffline;

  const DailyStampDetailsSheet({
    super.key,
    required this.slots,
    this.workSchedules,
    this.isOffline = false,
  });

  static Future<void> show(
    BuildContext context,
    List<SlotInfo> slots, {
    List<WorkSchedule>? workSchedules,
    bool isOffline = false,
  }) async {
    await SheetScaffold.showSheet(
      context: context,
      builder: (context) => DailyStampDetailsSheet(
        slots: slots,
        workSchedules: workSchedules,
        isOffline: isOffline,
      ),
    );
  }

  @override
  State<DailyStampDetailsSheet> createState() => _DailyStampDetailsSheetState();
}

class _DailyStampDetailsSheetState extends State<DailyStampDetailsSheet> {
  // Logic from DailyStampsCard
  int _toMins(String hhmm) {
    final p = hhmm.split(':').map(int.parse).toList();
    return p[0] * 60 + p[1];
  }

  WorkSchedule? _findMatchingFascia(SlotInfo slot) {
    final list = widget.workSchedules;
    if (list == null) return null;

    final t = TimeOfDay.fromDateTime(slot.startDateTime);
    WorkSchedule? closest;
    var bestDiff = 24 * 60;

    for (final o in list) {
      final sp = o.start.split(':').map(int.parse).toList();
      final ep = o.end.split(':').map(int.parse).toList();
      final s = TimeOfDay(hour: sp[0], minute: sp[1]);
      final e = TimeOfDay(hour: ep[0], minute: ep[1]);

      if (_inRange(t, s, e)) return o;

      final diff = (t.hour * 60 + t.minute - (s.hour * 60 + s.minute)).abs();
      if (diff < bestDiff) {
        bestDiff = diff;
        closest = o;
      }
    }
    return closest;
  }

  bool _inRange(TimeOfDay t, TimeOfDay s, TimeOfDay e) {
    final tm = t.hour * 60 + t.minute;
    final sm = s.hour * 60 + s.minute;
    final em = e.hour * 60 + e.minute;
    if (sm <= em) return tm >= sm && tm <= em;
    return tm >= sm || tm <= em;
  }

  double _getSlotProgress(SlotInfo slot) {
    if (!_isCurrent(slot)) return 1.0;

    final now = TimeOfDay.now();
    final nowMins = now.hour * 60 + now.minute;

    final match = _findMatchingFascia(slot);
    if (match != null) {
      final startMins = _toMins(match.start);
      final endMins = _toMins(match.end);
      if (endMins <= startMins) return 0.0;
      return ((nowMins - startMins) / (endMins - startMins)).clamp(0.0, 1.0);
    }

    final inMins = _toMins(slot.inTime);
    // Fallback: 8 hours
    return ((nowMins - inMins) / (8 * 60)).clamp(0.0, 1.0);
  }

  bool _shouldShowProgress(SlotInfo slot) {
    // Only show progress for standard work shifts
    return slot.type == TimestampType.work;
  }

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final cs = theme.colorScheme;
    final tt = theme.textTheme;

    return SheetScaffold(
      title: context.l10n.timestamp_yourDay,
      children: [
        if (widget.slots.isEmpty)
          Padding(
            padding: const EdgeInsets.symmetric(vertical: 32),
            child: Center(
              child: Text(
                widget.isOffline
                    ? context.l10n.timestamp_waitingSync
                    : context.l10n.timestamp_noActivity,
                style: tt.bodyLarge?.copyWith(
                  color: cs.onSurfaceVariant,
                ),
              ),
            ),
          )
        else
          ...List<Widget>.generate(widget.slots.length, (i) {
            final slot = widget.slots[i];
            final curr = _isCurrent(slot);
            final lineColor = cs.onSurfaceVariant.withValues(alpha: 0.3);
            final dot = curr ? cs.primary : lineColor;

            return IntrinsicHeight(
              child: Row(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  // timeline
                  Container(
                    width: 24,
                    alignment: Alignment.topCenter,
                    child: Column(
                      children: [
                        Container(
                          width: 12,
                          height: 12,
                          decoration: BoxDecoration(
                            color: dot,
                            shape: BoxShape.circle,
                          ),
                        ),
                        if (i < widget.slots.length - 1)
                          Expanded(
                            child: Container(
                              width: 2,
                              color: cs.onSurfaceVariant.withValues(alpha: 0.3),
                            ),
                          ),
                      ],
                    ),
                  ),
                  const SizedBox(width: 12),
                  // scheda slot
                  Expanded(
                    child: Container(
                      margin: const EdgeInsets.only(bottom: 16),
                      padding: const EdgeInsets.all(12),
                      decoration: curr
                          ? BoxDecoration(
                              color: cs.primary.withValues(alpha: 0.08),
                              borderRadius: BorderRadius.circular(12),
                              border: Border.all(color: cs.primary, width: 1.5),
                            )
                          : BoxDecoration(
                              color: cs.surfaceContainerLow,
                              borderRadius: BorderRadius.circular(12),
                              border: Border.all(
                                color: cs.outlineVariant.withValues(alpha: 0.5),
                                width: 1,
                              ),
                            ),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Row(
                            children: [
                              Icon(_iconOf(slot), color: dot, size: 20),
                              const SizedBox(width: 8),
                              Expanded(
                                child: Text(
                                  slot.label,
                                  maxLines: 1,
                                  overflow: TextOverflow.ellipsis,
                                  style: tt.bodyMedium?.copyWith(
                                    fontWeight: curr
                                        ? FontWeight.w600
                                        : FontWeight.w500,
                                    color:
                                        curr ? cs.primary : cs.onSurfaceVariant,
                                  ),
                                ),
                              ),
                              if (curr) ...[
                                const SizedBox(width: 8),
                                Container(
                                  padding: const EdgeInsets.symmetric(
                                    horizontal: 6,
                                    vertical: 2,
                                  ),
                                  decoration: BoxDecoration(
                                    color: cs.primary,
                                    borderRadius: BorderRadius.circular(8),
                                  ),
                                  child: Text(
                                    widget.isOffline ? 'OFFLINE' : 'IN CORSO',
                                    style: TextStyle(
                                      color: cs.onPrimary,
                                      fontSize: 10,
                                      fontWeight: FontWeight.bold,
                                    ),
                                  ),
                                ),
                              ],
                            ],
                          ),
                          const SizedBox(height: 8),
                          Row(
                            mainAxisAlignment: MainAxisAlignment.center,
                            children: [
                              _timeCol(context, 'Entrata', slot.inTime),
                              const SizedBox(width: 72),
                              _timeCol(context, 'Uscita', slot.outTime),
                            ],
                          ),
                          if (curr &&
                              !widget.isOffline &&
                              _shouldShowProgress(slot)) ...[
                            const SizedBox(height: 12),
                            _buildProgressBar(context, slot),
                          ],
                        ],
                      ),
                    ),
                  ),
                ],
              ),
            );
          }),
      ],
    );
  }

  Widget _buildProgressBar(BuildContext context, SlotInfo slot) {
    final progress = _getSlotProgress(slot);
    final percentage = (progress * 100).toInt();
    final cs = Theme.of(context).colorScheme;
    final tt = Theme.of(context).textTheme;

    return Column(
      children: [
        Row(
          mainAxisAlignment: MainAxisAlignment.spaceBetween,
          children: [
            Text(
              'Progresso',
              style: tt.labelMedium?.copyWith(color: cs.primary),
            ),
            Text(
              '$percentage%',
              style: tt.labelMedium?.copyWith(
                color: cs.primary,
                fontWeight: FontWeight.bold,
              ),
            ),
          ],
        ),
        const SizedBox(height: 6),
        LinearProgressIndicator(
          value: progress,
          backgroundColor: cs.surfaceContainerHighest,
          color: cs.primary,
          borderRadius: BorderRadius.circular(4),
          minHeight: 6,
        ),
      ],
    );
  }

  bool _isCurrent(SlotInfo s) => s.outTime == '--:--';

  IconData _iconOf(SlotInfo s) => s.isTravel
      ? PhosphorIcons.mapPinArea(PhosphorIconsStyle.light)
      : PhosphorIcons.timer(PhosphorIconsStyle.light);

  Widget _timeCol(BuildContext c, String t, String v) {
    final cs = Theme.of(c).colorScheme;
    final tt = Theme.of(c).textTheme;

    return Column(
      crossAxisAlignment: CrossAxisAlignment.center,
      children: [
        Text(
          t,
          textAlign: TextAlign.center,
          style: tt.bodySmall?.copyWith(color: cs.onSurfaceVariant),
        ),
        const SizedBox(height: 4),
        Text(
          v,
          textAlign: TextAlign.center,
          style: tt.bodyMedium?.copyWith(fontWeight: FontWeight.w600),
        ),
      ],
    );
  }
}

