// lib/features/timestamp/data/enums/timestamp_sync_status_enum.dart

/// Enum per gli stati di sincronizzazione dei marcatempo
enum TimestampSyncStatus {
  /// Non ancora sincronizzato - solo START
  pendingStart('pending_start'),

  /// Non ancora sincronizzato - solo STOP
  pendingStop('pending_stop'),

  /// Non ancora sincronizzato - START + STOP insieme
  pendingBoth('pending_both'),

  /// Generico pending (giustificazioni, posizioni, error log)
  pending('pending'),

  /// Sincronizzato con successo
  synced('synced'),

  /// Sincronizzazione fallita
  failed('failed'),

  /// Riferimento locale di un TimestampModel sincronizzato online
  /// Serve per gestire STOP offline dopo START online riuscito
  syncedReference('synced_reference');

  const TimestampSyncStatus(this.value);

  final String value;

  /// Converte una stringa nel corrispondente enum
  static TimestampSyncStatus fromValue(String value) {
    return values.firstWhere(
      (e) => e.value == value.toLowerCase(),
      orElse: () => TimestampSyncStatus.pending,
    );
  }

  /// Verifica se è pending (qualsiasi tipo)
  bool get isPending =>
      this == TimestampSyncStatus.pending ||
      this == TimestampSyncStatus.pendingStart ||
      this == TimestampSyncStatus.pendingStop ||
      this == TimestampSyncStatus.pendingBoth;

  /// Verifica se è sincronizzato
  bool get isSynced => this == TimestampSyncStatus.synced;

  /// Verifica se è fallito
  bool get isFailed => this == TimestampSyncStatus.failed;

  /// Verifica se è un riferimento locale (synced_reference)
  bool get isSyncedReference =>
      this == TimestampSyncStatus.syncedReference;
}
