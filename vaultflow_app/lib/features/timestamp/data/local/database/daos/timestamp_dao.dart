import 'package:vaultflow_app/app/data/database/app_database.dart';

/// DAO per gestione dati Timestamp offline (Drift)
abstract class TimestampDao {
  // ========================================================================
  // Timestamp - CRUD Base
  // ========================================================================

  /// Salva un nuovo Timestamp locale
  Future<int> saveTimestamp(TimestampSyncCompanion entry);

  /// Aggiorna un Timestamp esistente (tramite ID locale)
  Future<bool> updateTimestamp(int localId, TimestampSyncCompanion entry);

  /// Elimina un Timestamp per ID locale (e i dati collegati tramite cascade)
  Future<int> deleteById(int localId);

  /// Recupera Timestamp per ID locale
  Future<TimestampData?> getById(int localId);

  /// Recupera Timestamp per server ID
  Future<TimestampData?> getByServerId(int serverId);

  /// Recupera il Timestamp attualmente attivo (senza end)
  Future<TimestampData?> getActiveTimestamp();

  /// Recupera ultimo Timestamp della giornata
  Future<TimestampData?> getLastTimestampOfDay();

  /// Recupera tutti i Timestamp in un intervallo di date
  Future<List<TimestampData>> getMarcatempiInRange({
    required DateTime start,
    required DateTime end,
  });

  // ========================================================================
  // Timestamp - Sincronizzazione
  // ========================================================================

  /// Recupera Timestamp pending (da sincronizzare)
  /// Include: pending_start, pending_stop, pending_both, failed
  Future<List<TimestampData>> getPendingMarcatempi({int limit = 50});

  /// Recupera Timestamp pending con solo START (syncStatus = 'pending_start')
  Future<List<TimestampData>> getPendingStarts({int limit = 10});

  /// Recupera Timestamp pending con solo STOP (syncStatus = 'pending_stop')
  Future<List<TimestampData>> getPendingStops({int limit = 10});

  /// Conta tutti i Timestamp pending
  Future<int> countPendingMarcatempi();

  /// Elimina Timestamp già sincronizzati più vecchi della data specificata
  Future<void> deleteSyncedMarcatempi({DateTime? olderThan});

  // Recupera Timestamp per server_id
  Future<TimestampData?> getTimestampByServerId(int serverId);

  // Elimina Timestamp dopo sync riuscita
  Future<void> deleteAfterSync(int localId);

  // Cleanup synced_reference vecchi
  Future<void> deleteSyncedReferences({DateTime? olderThan});

  // ========================================================================
  // GIUSTIFICAZIONI - CRUD Base
  // ========================================================================

  /// Salva una nuova JustificationModel locale
  Future<int> saveJustificationModel(TimestampJustificationCompanion entry);

  /// Recupera giustificazioni per un Timestamp specifico
  Future<List<TimestampJustificationData>> getGiustificazioniForTimestamp(
    int localtimestampId,
  );

  Future<List<TimestampJustificationData>> getPendingGiustificazioniByTimestamp(
    int timestampId,
  );

  // ========================================================================
  // GIUSTIFICAZIONI - Sincronizzazione
  // ========================================================================

  /// Recupera giustificazioni pending (da sincronizzare)
  Future<List<TimestampJustificationData>> getPendingGiustificazioni({
    int limit = 50,
  });

  /// Aggiorna stato sync di una JustificationModel
  Future<void> updateJustificationModelStatus(
    int localId,
    String status, {
    DateTime? syncedAt,
  });

  /// Aggiorna stato sync di più giustificazioni (batch)
  Future<void> updateJustificationModelStatusBulk(
    List<int> ids,
    String status, {
    DateTime? syncedAt,
  });

  /// Conta giustificazioni pending
  Future<int> countPendingGiustificazioni();

  /// Elimina giustificazioni già sincronizzate più vecchie della data specificata
  Future<void> deleteSyncedGiustificazioni({DateTime? olderThan});

  // ========================================================================
  // POSIZIONI - CRUD Base
  // ========================================================================

  /// Salva una nuova posizione locale
  Future<int> savePosizione(TimestampPositionCompanion entry);

  /// Recupera tutte le posizioni per un Timestamp specifico
  Future<List<TimestampPositionData>> getPosizioniForTimestamp(
    int localtimestampId, {
    String? type, // 'start' o 'end' per filtrare
  });

  /// Recupera posizioni pending per un Timestamp specifico
  Future<List<TimestampPositionData>> getPendingPosizioniByTimestamp(
    int timestampId,
  );

  /// Recupera le posizioni recenti (per debug)
  Future<List<TimestampPositionData>> getRecentPositions({int limit = 50});

  // ========================================================================
  // POSIZIONI - Sincronizzazione
  // ========================================================================

  /// Recupera posizioni pending (da sincronizzare)
  Future<List<TimestampPositionData>> getPendingPosizioni({int limit = 100});

  /// Aggiorna stato sync di una posizione
  Future<void> updatePosizioneStatus(
    int localId,
    String status, {
    DateTime? syncedAt,
  });

  /// Aggiorna lo stato di sincronizzazione delle posizioni per un Timestamp
  Future<int> updatePosizioniStatusForTimestamp(
    int timestampId,
    String syncStatus, {
    DateTime? syncedAt,
  });

  /// Aggiorna stato sync di più posizioni (batch)
  Future<void> updatePosizioneStatusBulk(
    List<int> ids,
    String status, {
    DateTime? syncedAt,
  });

  /// Conta posizioni pending
  Future<int> countPendingPosizioni();

  /// Elimina posizioni già sincronizzate più vecchie della data specificata
  Future<void> deleteSyncedPosizioni({DateTime? olderThan});

  // ========================================================================
  // ERROR LOGS - CRUD Base
  // ========================================================================

  /// Salva un nuovo error log locale
  Future<int> saveErrorLog(TimestampErrorLogCompanion entry);

  /// Recupera l'ultimo error log per un Timestamp specifico
  Future<TimestampErrorLogData?> getErrorLogForTimestamp(
    int localtimestampId,
  );

  /// Recupera tutti gli error logs per un Timestamp specifico
  Future<List<TimestampErrorLogData>> getErrorLogsForTimestamp(
    int localtimestampId,
  );

  // ========================================================================
  // ERROR LOGS - Sincronizzazione
  // ========================================================================

  /// Recupera error logs pending (da sincronizzare)
  Future<List<TimestampErrorLogData>> getPendingErrorLogs({int limit = 50});

  /// Aggiorna stato sync di un error log
  Future<void> updateErrorLogStatus(
    int localId,
    String status, {
    DateTime? syncedAt,
  });

  /// Aggiorna lo stato di sincronizzazione degli error log per un Timestamp
  Future<int> updateErrorLogStatusForTimestamp(
    int timestampId,
    String syncStatus, {
    DateTime? syncedAt,
  });

  /// Aggiorna stato sync di più error logs (batch)
  Future<void> updateErrorLogStatusBulk(
    List<int> ids,
    String status, {
    DateTime? syncedAt,
  });

  /// Conta error logs pending
  Future<int> countPendingErrorLogs();

  /// Elimina error logs già sincronizzati più vecchie della data specificata
  Future<void> deleteSyncedErrorLogs({DateTime? olderThan});

  // ========================================================================
  // DATI STATICI (Tipi e Stati)
  // ========================================================================

  /// Salva tipi di Timestamp (lavorativo, straordinario, ecc.)
  Future<void> saveTipi(List<TimestampTypeCompanion> tipi);

  /// Salva stati di approvazione (in attesa, approvato, rifiutato, ecc.)
  Future<void> saveStati(List<TimestampStatusCompanion> stati);

  /// Cancella tutti i dati statici (tipi e stati)
  Future<void> clearStaticData();

  // ========================================================================
  // UTILITY PER BATCH SYNC
  // ========================================================================

  /// Recupera tutti i Timestamp per server ID (batch lookup)
  Future<Map<int, TimestampData>> getMarcatempiByServerIds(List<int> serverIds);

  /// Aggiorna server_id per un Timestamp locale dopo la sincronizzazione
  Future<void> updateServerId(int localId, int serverId);

  /// Marca un Timestamp come fallito nella sincronizzazione
  Future<void> markAsFailed(int localId, String reason);

  /// Recupera tutti i Timestamp che hanno bisogno di sincronizzazione
  /// (include marcatempi con posizioni/giustificazioni pending)
  Future<List<TimestampData>> getAllPendingSyncData({int limit = 50});
}

