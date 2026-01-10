import 'package:intl/intl.dart';

/// Pure date/time utilities for the application.
///
/// NOTE: Date formats and relative date strings assume Italian locale.
/// For multi-locale support, consider using Flutter's intl localization.
class DateTimeUtils {
  // ========================================================================
  // FORMATTAZIONE BASE
  // ========================================================================

  static String formatDateTime(DateTime dt) =>
      DateFormat('dd/MM/yyyy HH:mm').format(dt);

  static String getFormattedTime(String timeString) {
    final format = DateFormat("HH:mm:ss");
    final time = format.parse(timeString);
    return DateFormat("HH:mm").format(time);
  }

  static String getTimeFromTimeStamp(String timestamp) {
    final format = DateFormat("yyyy-MM-dd HH:mm:ss");
    final time = format.parse(timestamp);
    return DateFormat("HH:mm").format(time);
  }

  static String getDateFromTimeStamp(String timestamp) {
    final format = DateFormat("yyyy-MM-dd HH:mm:ss");
    final date = format.parse(timestamp);
    return DateFormat("dd/MM/yyyy").format(date);
  }

  static String getDateTimeFromTimeStamp(String timestamp) {
    final format = DateFormat("yyyy-MM-dd HH:mm:ss");
    final dateTime = format.parse(timestamp);
    return DateFormat("dd/MM/yyyy HH:mm").format(dateTime);
  }

  static String datetimeToString(DateTime datetime) {
    return DateFormat("yyyy-MM-dd HH:mm:ss").format(datetime);
  }

  // ========================================================================
  // DATE RELATIVE (NUOVE FUNZIONI)
  // ========================================================================

  /// Restituisce la data di una settimana fa (7 giorni)
  static DateTime weekAgo({DateTime? from}) {
    final reference = from ?? DateTime.now();
    return reference.subtract(const Duration(days: 7));
  }

  /// Restituisce la data di N giorni fa
  static DateTime daysAgo(int days, {DateTime? from}) {
    final reference = from ?? DateTime.now();
    return reference.subtract(Duration(days: days));
  }

  /// Restituisce la data di un mese fa (30 giorni)
  static DateTime monthAgo({DateTime? from}) {
    final reference = from ?? DateTime.now();
    return reference.subtract(const Duration(days: 30));
  }

  /// Restituisce la data di N mesi fa (calcolo esatto)
  static DateTime monthsAgo(int months, {DateTime? from}) {
    final reference = from ?? DateTime.now();
    return DateTime(
      reference.year,
      reference.month - months,
      reference.day,
      reference.hour,
      reference.minute,
      reference.second,
      reference.millisecond,
      reference.microsecond,
    );
  }

  /// Restituisce l'inizio della settimana corrente (lunedì alle 00:00)
  static DateTime startOfWeek({DateTime? from}) {
    final reference = from ?? DateTime.now();
    final daysFromMonday = reference.weekday - DateTime.monday;
    final monday = reference.subtract(Duration(days: daysFromMonday));
    return DateTime(monday.year, monday.month, monday.day);
  }

  /// Restituisce l'inizio del mese corrente (primo giorno alle 00:00)
  static DateTime startOfMonth({DateTime? from}) {
    final reference = from ?? DateTime.now();
    return DateTime(reference.year, reference.month, 1);
  }

  /// Restituisce l'inizio dell'anno corrente (1° gennaio alle 00:00)
  static DateTime startOfYear({DateTime? from}) {
    final reference = from ?? DateTime.now();
    return DateTime(reference.year, 1, 1);
  }

  /// Restituisce l'inizio della giornata (00:00:00)
  static DateTime startOfDay({DateTime? from}) {
    final reference = from ?? DateTime.now();
    return DateTime(reference.year, reference.month, reference.day);
  }

  /// Restituisce la fine della giornata (23:59:59)
  static DateTime endOfDay({DateTime? from}) {
    final reference = from ?? DateTime.now();
    return DateTime(
      reference.year,
      reference.month,
      reference.day,
      23,
      59,
      59,
      999,
      999,
    );
  }

  // ========================================================================
  // UTILITY AGGIUNTIVE
  // ========================================================================

  /// Verifica se una data è oggi
  static bool isToday(DateTime date) {
    final now = DateTime.now();
    return date.year == now.year &&
        date.month == now.month &&
        date.day == now.day;
  }

  /// Verifica se una data è ieri
  static bool isYesterday(DateTime date) {
    final yesterday = DateTime.now().subtract(const Duration(days: 1));
    return date.year == yesterday.year &&
        date.month == yesterday.month &&
        date.day == yesterday.day;
  }

  /// Restituisce una descrizione relativa della data (es. "Oggi", "Ieri", "5 giorni fa")
  static String getRelativeDate(DateTime date) {
    final now = DateTime.now();
    final today = DateTime(now.year, now.month, now.day);
    final dateOnly = DateTime(date.year, date.month, date.day);
    final difference = today.difference(dateOnly).inDays;

    if (difference == 0) return 'Oggi';
    if (difference == 1) return 'Ieri';
    if (difference < 7) return '$difference giorni fa';
    if (difference < 30) {
      final weeks = (difference / 7).floor();
      return weeks == 1 ? '1 settimana fa' : '$weeks settimane fa';
    }
    if (difference < 365) {
      final months = (difference / 30).floor();
      return months == 1 ? '1 mese fa' : '$months mesi fa';
    }

    final years = (difference / 365).floor();
    return years == 1 ? '1 anno fa' : '$years anni fa';
  }

  /// Calcola la differenza in giorni lavorativi (esclusi sabato e domenica)
  static int workdaysBetween(DateTime start, DateTime end) {
    int count = 0;
    DateTime current = start;

    while (current.isBefore(end) || current.isAtSameMomentAs(end)) {
      if (current.weekday != DateTime.saturday &&
          current.weekday != DateTime.sunday) {
        count++;
      }
      current = current.add(const Duration(days: 1));
    }

    return count;
  }
}
