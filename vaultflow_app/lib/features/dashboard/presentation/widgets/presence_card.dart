import 'package:flutter/material.dart';
import 'package:phosphor_flutter/phosphor_flutter.dart';
import 'package:intl/intl.dart';
import 'package:vaultflow_app/core/localization/l10n_extensions.dart';
import 'package:vaultflow_app/features/dashboard/presentation/widgets/presence_details_sheet.dart';
import 'package:vaultflow_app/common/widgets/controls/display/bento_card.dart';

class TimeSlot {
  final TimeOfDay start;
  final TimeOfDay end;

  const TimeSlot({required this.start, required this.end});

  /// Costruttore factory per creare un TimeSlot da stringhe "HH:mm".
  factory TimeSlot.fromHHmm(String startStr, String endStr) {
    TimeOfDay parseTime(String timeStr) {
      final parts = timeStr.split(':').map(int.parse).toList();
      return TimeOfDay(hour: parts[0], minute: parts[1]);
    }

    return TimeSlot(start: parseTime(startStr), end: parseTime(endStr));
  }

  /// Calcola la durata della fascia oraria.
  Duration get duration {
    final startTimeInMinutes = start.hour * 60 + start.minute;
    final endTimeInMinutes = end.hour * 60 + end.minute;
    return Duration(minutes: endTimeInMinutes - startTimeInMinutes);
  }

  /// Formatta la durata in un formato leggibile (es. "4h 30m" o "8h").
  String get formattedDuration {
    final hours = duration.inHours;
    final minutes = duration.inMinutes % 60;
    if (minutes == 0) return '${hours}h';
    return '${hours}h ${minutes}m';
  }

  /// Formattatore per gli orari.
  static final _timeFormat = DateFormat('HH:mm');

  /// Restituisce l'orario di inizio formattato.
  String get formattedStart =>
      _timeFormat.format(DateTime(2024, 1, 1, start.hour, start.minute));

  /// Restituisce l'orario di fine formattato.
  String get formattedEnd =>
      _timeFormat.format(DateTime(2024, 1, 1, end.hour, end.minute));
}

/// Una card riassuntiva che mostra il totale delle ore e dei turni.
/// Al click apre uno sheet con i dettagli completi.
class PresenceCard extends StatelessWidget {
  final List<TimeSlot> slots;
  final String? weekSchedule;

  const PresenceCard({
    super.key,
    required this.slots,
    this.weekSchedule,
  });

  /// Costruttore per compatibilità con il vecchio formato dati.
  factory PresenceCard.fromRaw({
    Key? key,
    required List<List<String>> rawSlots,
    String? weekSchedule,
  }) {
    final slots = rawSlots.map((s) => TimeSlot.fromHHmm(s[0], s[1])).toList();
    return PresenceCard(
      key: key,
      slots: slots,
      weekSchedule: weekSchedule,
    );
  }

  @override
  Widget build(BuildContext context) {
    return BentoCard(
      title: context.l10n.dashboard_scheduleTitle,
      subtitle: _getScheduleSummary(context),
      icon: PhosphorIcons.calendarBlank(PhosphorIconsStyle.light),
      colorGroup: 'orange',
      onTap: () => PresenceDetailsSheet.show(context, slots),
    );
  }

  String _getScheduleSummary(BuildContext context) {
    if (slots.isEmpty) return context.l10n.dashboard_noSchedule;
    return '${slots.length} ${slots.length == 1 ? context.l10n.dashboard_shift : context.l10n.dashboard_shifts}';
  }
}

