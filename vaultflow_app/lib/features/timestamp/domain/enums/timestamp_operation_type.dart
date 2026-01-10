// lib/features/timestamp/data/timestamp_operazione.dart

import 'package:drift/drift.dart';

import 'package:vaultflow_app/app/data/database/app_database.dart';

/// Enum per le operazioni di TimestampModel (locale e server)
enum TimestampOperationType {
  /// Avvio marcatempo
  avvia('avvia', 'I'),

  /// Stop marcatempo
  ferma('ferma', 'O'),

  /// JustificationModel per ritardo in entrata
  justificationStart('justification_start', 'GS'),

  /// JustificationModel per uscita anticipata
  justificationEnd('justification_end', 'GE');

  const TimestampOperationType(this.valore, this.codice);

  /// Valore utilizzato nel database locale
  /// - 'avvia' | 'ferma' | 'justification_start' | 'justification_end'
  final String valore;

  /// Codice utilizzato per comunicazione con API
  /// - 'I' (Inizio) | 'O' (Outizio/Fine) | 'GS' (JustificationModel Start) | 'GE' (JustificationModel End)
  final String codice;

  /// Converte una stringa valore nel corrispondente enum
  static TimestampOperationType fromValore(String valore) {
    return values.firstWhere(
      (e) => e.valore == valore.toLowerCase(),
      orElse: () => TimestampOperationType.avvia,
    );
  }

  /// Converte un codice API nel corrispondente enum
  static TimestampOperationType fromCodice(String codice) {
    return values.firstWhere(
      (e) => e.codice == codice.toUpperCase(),
      orElse: () => TimestampOperationType.avvia,
    );
  }

  // ========================================================================
  // Helper Getters
  // ========================================================================

  /// Verifica se è un'operazione di avvio
  bool get isAvvia => this == TimestampOperationType.avvia;

  /// Verifica se è un'operazione di stop
  bool get isFerma => this == TimestampOperationType.ferma;

  /// Verifica se è un'operazione di JustificationModel (start o end)
  bool get isJustificationModel =>
      this == TimestampOperationType.justificationStart ||
      this == TimestampOperationType.justificationEnd;

  /// Verifica se è una JustificationModel per ritardo in entrata
  bool get isjustificationStart =>
      this == TimestampOperationType.justificationStart;

  /// Verifica se è una JustificationModel per uscita anticipata
  bool get isjustificationEnd =>
      this == TimestampOperationType.justificationEnd;

  /// Verifica se è un'operazione di marcatura (avvia o ferma)
  bool get isMarcatura => isAvvia || isFerma;

  // ========================================================================
  // Display Helpers
  // ========================================================================

  /// Restituisce una descrizione human-readable dell'operazione
  String get descrizione {
    switch (this) {
      case TimestampOperationType.avvia:
        return 'Avvio marcatempo';
      case TimestampOperationType.ferma:
        return 'Stop marcatempo';
      case TimestampOperationType.justificationStart:
        return 'JustificationModel ritardo';
      case TimestampOperationType.justificationEnd:
        return 'JustificationModel uscita anticipata';
    }
  }

  /// Emoji rappresentativa dell'operazione
  String get emoji {
    switch (this) {
      case TimestampOperationType.avvia:
        return '▶️';
      case TimestampOperationType.ferma:
        return '⏹️';
      case TimestampOperationType.justificationStart:
        return '⏰';
      case TimestampOperationType.justificationEnd:
        return '🚪';
    }
  }

  @override
  String toString() => valore;

  // ========================================================================
  // ERROR LOG Helper (NUOVO)
  // ========================================================================

  /// Converte l'operazione nel valore da usare per error_log.operation
  ///
  /// - `avvia` → 'avvia'
  /// - `ferma` → 'ferma'
  /// - `justificationStart` → 'justification_start'
  /// - `justificationEnd` → 'justification_end'
  String get errorLogOperation => valore;

  /// Verifica se questa operazione può generare un error log
  /// (tutte tranne le giustificazioni che non falliscono autonomamente)
  bool get canGenerateErrorLog => isMarcatura;

  /// Crea un ErrorLogCompanion per questa operazione
  TimestampErrorLogCompanion toErrorLogCompanion({
    required int marcatempoId,
    String? errorMessage,
    String? errorCode,
    String? deviceId,
    String? appVersion,
    String? buildNumber,
    int retryCount = 0,
  }) {
    return TimestampErrorLogCompanion.insert(
      timestampId: marcatempoId,
      operation: valore, // ← Usa direttamente il valore esistente
      errorMessage: Value(errorMessage),
      errorCode: Value(errorCode),
      deviceId: Value(deviceId),
      appVersion: Value(appVersion),
      buildNumber: Value(buildNumber),
      retryCount: Value(retryCount),
      timestamp: Value(DateTime.now()),
    );
  }
}

