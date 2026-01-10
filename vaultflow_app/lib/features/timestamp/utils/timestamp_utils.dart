import 'package:vaultflow_app/features/timestamp/data/models/work_schedule_model.dart';
import 'package:vaultflow_app/features/timestamp/domain/enums/timestamp_type.dart';
import 'package:vaultflow_app/features/timestamp/domain/enums/timestamp_status.dart';
import 'package:vaultflow_app/core/utils/date/date_time_utils.dart';

/// Utility class per operazioni comuni sui Timestamp
class TimestampUtils {
  /// Durata minima accettabile per un Timestamp (in minuti)
  static const int durataMinimaMinuti = 15;

  /// Verifica se un Timestamp è valido (durata >= 15 minuti)
  static bool isTimestampValido(DateTime start, DateTime end) {
    final differenzaMinuti = end.difference(start).inMinutes;
    return differenzaMinuti >= durataMinimaMinuti;
  }

  /// Calcola la differenza in minuti tra due timestamp
  static int getDifferenzaMinuti(DateTime start, DateTime end) {
    return end.difference(start).inMinutes;
  }

  /// Determina il tipo di Timestamp in base a orari e attività pianificate
  /// 1 = Lavorativo, 2 = Straordinario, 3 = Reperibilità, 4 = Trasferta
  static TimestampType getTipoTimestamp({
    required DateTime start,
    required List<WorkScheduleModel> orari,
    bool hasReperibilitaPianificata = false,
    bool hasStraordinarioPianificato = false,
    bool hasTrasfertaPianificata = false,
  }) {
    // 1. Se c'è reperibilità pianificata
    if (hasReperibilitaPianificata) {
      return TimestampType.reperibilita;
    }

    // 2. Se c'è straordinario non lavorativo pianificato
    if (hasStraordinarioPianificato) {
      return TimestampType.straordinario;
    }

    // 3. Se non ci sono orari lavorativi definiti → straordinario
    if (orari.isEmpty) {
      return TimestampType.straordinario;
    }

    // 4. Se c'è trasferta pianificata durante orario lavorativo
    if (hasTrasfertaPianificata) {
      return TimestampType.trasferta;
    }

    // 5. Default: lavorativo
    return TimestampType.lavorativo;
  }

  /// Determina lo stato iniziale in base al tipo
  /// Lavorativo e Trasferta → Approvato (3)
  /// Straordinario e Reperibilità → In Attesa (1)
  static TimestampStatus getStatoTimestamp(TimestampType tipo) {
    switch (tipo) {
      case TimestampType.lavorativo:
      case TimestampType.trasferta:
        return TimestampStatus.approvatoDaAmministratore;
      case TimestampType.straordinario:
      case TimestampType.reperibilita:
        return TimestampStatus.inAttesa;
    }
  }

  /// Verifica se è richiesta una JustificationModel per un ingresso in ritardo
  static bool isjustificationStartRichiesta({
    required DateTime start,
    required List<WorkScheduleModel> orari,
    bool hasPermessoAttivo = false,
  }) {
    // 1. Se non ci sono orari di lavoro previsti, non serve JustificationModel
    if (orari.isEmpty) {
      return false;
    }

    // 2. Prendi la prima fascia oraria
    final primaFascia = orari.first;
    final inizioPrevisto = _createTimeOnDate(start, primaFascia.start);

    // 3. Se non è in ritardo, non serve JustificationModel
    if (start.isBefore(inizioPrevisto) ||
        start.isAtSameMomentAs(inizioPrevisto)) {
      return false;
    }

    // 4. Se è in ritardo ma c'è un permesso attivo che lo copre, non serve JustificationModel
    if (hasPermessoAttivo) {
      return false;
    }

    // 5. È in ritardo e non c'è permesso → serve JustificationModel
    return true;
  }

  /// Verifica se è richiesta una JustificationModel per un'uscita anticipata
  static bool isJustificationModelStopRichiesta({
    required DateTime stop,
    required List<WorkScheduleModel> orari,
    bool hasPermessoAttivo = false,
  }) {
    // 1. Se non ci sono orari di lavoro previsti, lancia eccezione
    if (orari.isEmpty) {
      throw Exception(
          'Orari di lavoro mancanti per la verifica della JustificationModel');
    }

    // 2. Prendi la prima fascia oraria
    final primaFascia = orari.first;
    final finePrevista = _createTimeOnDate(stop, primaFascia.end);

    // 3. Se l'uscita non è anticipata, non serve JustificationModel
    if (stop.isAfter(finePrevista) || stop.isAtSameMomentAs(finePrevista)) {
      return false;
    }

    // 4. Se l'uscita è anticipata ma c'è un permesso che la copre, non serve JustificationModel
    if (hasPermessoAttivo) {
      return false;
    }

    // 5. È uscita anticipata e non c'è permesso → serve JustificationModel
    return true;
  }

  /// Calcola i minuti lavorativi totali previsti per la giornata
  static int getMinutiLavorativiGiorno(List<WorkScheduleModel> orari) {
    if (orari.isEmpty) {
      return 0;
    }

    int minuti = 0;
    for (final orario in orari) {
      final start = _parseTime(orario.start);
      final end = _parseTime(orario.end);
      final startDt = DateTime(2000, 1, 1, start.$1, start.$2);
      final endDt = DateTime(2000, 1, 1, end.$1, end.$2);
      minuti += endDt.difference(startDt).inMinutes;
    }

    return minuti;
  }

  /// Calcola la fine prevista del Timestamp considerando pause e orari
  static ({DateTime fineTimestamp, DateTime? fineWorkScheduleModel})
      getFineTimestamp({
    required DateTime stop,
    required DateTime inizioTurno,
    required List<WorkScheduleModel> orari,
    required TimestampType tipo,
  }) {
    DateTime fineTimestamp = stop;
    DateTime? fineWorkScheduleModel;

    // Per straordinario e reperibilità, ritorna direttamente lo stop
    if (tipo == TimestampType.straordinario ||
        tipo == TimestampType.reperibilita) {
      return (
        fineTimestamp: fineTimestamp,
        fineWorkScheduleModel: fineWorkScheduleModel,
      );
    }

    // Se non ci sono orari, ritorna lo stop
    if (orari.isEmpty) {
      return (
        fineTimestamp: fineTimestamp,
        fineWorkScheduleModel: fineWorkScheduleModel,
      );
    }

    // Calcola fine orario lavorativo dalla prima fascia
    final primaFascia = orari.first;
    fineWorkScheduleModel = _createTimeOnDate(inizioTurno, primaFascia.end);

    // Se c'è una seconda fascia, calcola l'inizio della pausa
    DateTime inizioPausa;
    if (orari.length > 1) {
      final secondaFascia = orari[1];
      inizioPausa = _createTimeOnDate(inizioTurno, secondaFascia.start);
    } else {
      inizioPausa = DateTime(
        inizioTurno.year,
        inizioTurno.month,
        inizioTurno.day,
        23,
        59,
        59,
      );
    }

    // Se lo stop è oltre l'inizio della pausa, tronca alla fine del primo turno
    if (fineTimestamp.isAfter(inizioPausa)) {
      fineTimestamp = fineWorkScheduleModel;
    }

    return (
      fineTimestamp: fineTimestamp,
      fineWorkScheduleModel: fineWorkScheduleModel,
    );
  }

  /// Calcola la percentuale di anomalie (giustificazioni/timbrature totali)
  static int calcolaAnomaliaPercentuale({
    required int numeroMarcatempi,
    required int numeroGiustificazioni,
  }) {
    if (numeroMarcatempi == 0) {
      return 0;
    }

    final totTimbratureAttese = numeroMarcatempi * 2; // start + stop
    final anomalia = (numeroGiustificazioni / totTimbratureAttese) * 100;

    return anomalia.round();
  }

  /// Crea un DateTime combinando la data di reference con l'orario specificato
  /// timeStr formato: "HH:mm" o "HH:mm:ss"
  static DateTime _createTimeOnDate(DateTime reference, String timeStr) {
    final parts = _parseTime(timeStr);
    return DateTime(
      reference.year,
      reference.month,
      reference.day,
      parts.$1, // hour
      parts.$2, // minute
      parts.$3, // second
    );
  }

  /// Parse stringa orario "HH:mm[:ss]" → (hour, minute, second)
  static (int, int, int) _parseTime(String timeStr) {
    final parts = timeStr.split(':');
    final hour = int.parse(parts[0]);
    final minute = int.parse(parts[1]);
    final second = parts.length > 2 ? int.parse(parts[2]) : 0;
    return (hour, minute, second);
  }

  /// Formatta DateTime per la visualizzazione completa (dd/MM/yyyy HH:mm)
  static String formatDateTime(DateTime dt) => DateTimeUtils.formatDateTime(dt);

  /// Formatta DateTime per la visualizzazione solo orario (HH:mm)
  static String formatTimeShort(DateTime dt) {
    final timestamp = DateTimeUtils.datetimeToString(dt);
    return DateTimeUtils.getTimeFromTimeStamp(timestamp);
  }

  /// Formatta durata in minuti → "Xh Ym"
  static String formatDuration(int minuti) {
    if (minuti < 0) return '0m';
    final ore = minuti ~/ 60;
    final minutiRimanenti = minuti % 60;

    if (ore > 0 && minutiRimanenti > 0) {
      return '${ore}h ${minutiRimanenti}m';
    } else if (ore > 0) {
      return '${ore}h';
    } else {
      return '${minutiRimanenti}m';
    }
  }

  /// Verifica se due intervalli temporali si sovrappongono
  static bool intervalsOverlap({
    required DateTime start1,
    required DateTime end1,
    required DateTime start2,
    required DateTime end2,
  }) {
    return start1.isBefore(end2) && start2.isBefore(end1);
  }

  /// Verifica se un timestamp è contenuto in un intervallo
  static bool isTimestampInRange({
    required DateTime timestamp,
    required DateTime start,
    required DateTime end,
  }) {
    return (timestamp.isAfter(start) || timestamp.isAtSameMomentAs(start)) &&
        (timestamp.isBefore(end) || timestamp.isAtSameMomentAs(end));
  }
}

