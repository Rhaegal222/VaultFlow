// lib/features/dashboard/widgets/cards/daily_stamp_card.dart
import 'dart:async';
import 'package:flutter/material.dart';
import 'package:phosphor_flutter/phosphor_flutter.dart';
import 'package:vaultflow_app/core/extensions/string_extension.dart';
import 'package:vaultflow_app/core/localization/l10n_extensions.dart';
import 'package:vaultflow_app/features/timestamp/domain/entities/work_schedule.dart';
import 'package:vaultflow_app/features/timestamp/presentation/widgets/daily_stamp_details_sheet.dart';
import 'package:vaultflow_app/common/widgets/controls/display/bento_card.dart';
import 'package:vaultflow_app/features/timestamp/domain/entities/timestamp.dart';

class SlotInfo {
  final String label;
  final String inTime;
  final String outTime;
  final String? overtime;
  final bool isTravel;
  final DateTime startDateTime;
  final DateTime? endDateTime;
  final TimestampType type;

  const SlotInfo({
    required this.label,
    required this.inTime,
    required this.outTime,
    required this.startDateTime,
    this.endDateTime,
    this.overtime,
    this.isTravel = false,
    required this.type,
  });
}

class DailyStampsCard extends StatefulWidget {
  final List<SlotInfo> slots;
  final List<WorkSchedule>? workSchedules;
  final bool isOffline;

  const DailyStampsCard({
    super.key,
    required this.slots,
    this.workSchedules,
    this.isOffline = false,
  });

  @override
  State<DailyStampsCard> createState() => _DailyStampsCardState();
}

class _DailyStampsCardState extends State<DailyStampsCard> {
  Timer? _ticker;

  // Helpers copied from original
  bool _isCurrent(SlotInfo s) => s.outTime == '--:--';

  Color get cardColor => widget.isOffline
      ? Theme.of(context).colorScheme.onTertiary
      : Theme.of(context).colorScheme.primary;

  @override
  void initState() {
    super.initState();
    // Ticker needed for progress updates if active
    if (widget.slots.any(_isCurrent)) {
      _ticker = Timer.periodic(const Duration(minutes: 1), (_) {
        if (!mounted) return;
        setState(() {});
      });
    }
  }

  @override
  void dispose() {
    _ticker?.cancel();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final cs = theme.colorScheme;

    final colorGroup = widget.isOffline ? 'grey' : 'green';

    return BentoCard(
      title: context.l10n.timestamp_yourDay,
      subtitle: _getCurrentSlotInfo(),
      icon: PhosphorIcons.clockCountdown(PhosphorIconsStyle.light),
      colorGroup: colorGroup,
      // Only enable tap and show arrow if there are activities
      onTap: widget.slots.isEmpty
          ? null
          : () => DailyStampDetailsSheet.show(
                context,
                widget.slots,
                workSchedules: widget.workSchedules,
                isOffline: widget.isOffline,
              ),
      footer: _shouldShowProgress() ? _buildLinearProgress(cs) : null,
    );
  }

  Widget _buildLinearProgress(ColorScheme cs) {
    final progress = _getCurrentProgress();

    return ClipRRect(
      borderRadius: BorderRadius.circular(4),
      child: LinearProgressIndicator(
        value: progress,
        minHeight: 6,
        backgroundColor: Colors.white.withValues(alpha: 0.3),
        valueColor: const AlwaysStoppedAnimation<Color>(Colors.white),
      ),
    );
  }

  // --- Logic from original ---

  /// Determines if progress bar should be shown.
  /// Only for WORK type (LAVORATIVO).
  bool _shouldShowProgress() {
    final current = widget.slots.where(_isCurrent).toList();
    if (current.isEmpty) return false;

    final slot = current.first;
    // Only show progress for standard work shifts
    return slot.type == TimestampType.work;
  }

  int _toMins(String hhmm) {
    final p = hhmm.split(':').map(int.parse).toList();
    return p[0] * 60 + p[1];
  }

  String _getSmartLabel(SlotInfo slot, int idx) {
    // Use the label already calculated by DailyStampsBuilder._getShiftLabel()
    // which correctly handles: Mattina, Pomeriggio, Straordinario, Trasferta, Reperibilità
    return slot.label;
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

  double _getCurrentProgress() {
    SlotInfo? currentSlot;
    for (final s in widget.slots) {
      if (_isCurrent(s)) {
        currentSlot = s;
        break;
      }
    }
    if (currentSlot == null) return 0.0;

    final now = TimeOfDay.now();
    final nowMins = now.hour * 60 + now.minute;

    final match = _findMatchingFascia(currentSlot);
    if (match != null) {
      final startMins = _toMins(match.start);
      final endMins = _toMins(match.end);
      if (endMins <= startMins) return 0.0;
      return ((nowMins - startMins) / (endMins - startMins)).clamp(0.0, 1.0);
    }

    final inMins = _toMins(currentSlot.inTime);
    return ((nowMins - inMins) / (8 * 60)).clamp(0.0, 1.0);
  }

  String _getCurrentSlotInfo() {
    if (widget.slots.isEmpty) {
      return widget.isOffline
          ? context.l10n.timestamp_waitingSync
          : context.l10n.timestamp_noActivity;
    }

    final current = widget.slots.where(_isCurrent).toList();
    final completed = widget.slots.where((s) => !_isCurrent(s)).toList();

    if (current.isNotEmpty) {
      final slot = current.first;
      final label =
          _getSmartLabel(slot, widget.slots.indexOf(slot)).capitalize();

      if (widget.isOffline) {
        return '$label • Dati locali non sincronizzati';
      }

      return '$label';
    }

    if (completed.isNotEmpty) {
      final count = completed.length;
      return count == 1
          ? context.l10n.timestamp_dayCompletedOne
          : context.l10n.timestamp_dayCompletedMultiple(count);
    }

    // Fallback usually not reached if slots is not empty
    final count = widget.slots.length;
    return count == 1
        ? context.l10n.timestamp_dayCompletedOne
        : context.l10n.timestamp_dayCompletedMultiple(count);
  }
}

