import 'package:drift/drift.dart';
import 'package:vaultflow_app/app/data/database/app_database.dart';
import 'package:vaultflow_app/features/timestamp/data/local/database/tables/timestamp_sync_table.dart';
import 'package:vaultflow_app/features/timestamp/domain/enums/timestamp_sync_status.dart';
import 'package:vaultflow_app/features/timestamp/data/local/database/tables/timestamp_position_table.dart';
import 'package:vaultflow_app/features/timestamp/data/local/database/tables/timestamp_justification_table.dart';
import 'package:vaultflow_app/features/timestamp/data/local/database/tables/timestamp_error_log_table.dart';
import 'package:vaultflow_app/features/timestamp/data/local/database/tables/timestamp_type_table.dart';
import 'package:vaultflow_app/features/timestamp/data/local/database/tables/timestamp_status_table.dart';
import 'timestamp_dao.dart';

part 'timestamp_dao_impl.g.dart';

@DriftAccessor(tables: [
  TimestampSync,
  TimestampPosition,
  TimestampJustification,
  TimestampErrorLog,
  TimestampType,
  TimestampStatus
])
class TimestampDaoImpl extends DatabaseAccessor<AppDatabase>
    with _$TimestampDaoImplMixin
    implements TimestampDao {
  TimestampDaoImpl(super.db);

  /* ========================================================================== */
  /*                           Timestamp (Entità)                              */
  /* ========================================================================== */

  @override
  Future<int> saveTimestamp(TimestampSyncCompanion entry) async {
    return await into(timestampSync).insert(entry);
  }

  @override
  Future<bool> updateTimestamp(
      int localId, TimestampSyncCompanion entry) async {
    final count = await (update(timestampSync)
          ..where((t) => t.id.equals(localId)))
        .write(entry);
    return count > 0;
  }

  @override
  Future<int> deleteById(int id) {
    return (delete(timestampSync)..where((t) => t.id.equals(id))).go();
  }

  @override
  Future<TimestampData?> getById(int localId) async {
    return await (select(timestampSync)..where((t) => t.id.equals(localId)))
        .getSingleOrNull();
  }

  @override
  Future<TimestampData?> getByServerId(int serverId) async {
    return await (select(timestampSync)
          ..where((t) => t.serverId.equals(serverId)))
        .getSingleOrNull();
  }

  @override
  Future<TimestampData?> getActiveTimestamp() async {
    // A timestamp is "active" if:
    // 1. end is null (locally created, not yet synced)
    // 2. end == start (server representation of an active/open timestamp)
    return await (select(timestampSync)
          ..where((t) => t.end.isNull() | t.end.equalsExp(t.start))
          ..orderBy([
            (t) => OrderingTerm(expression: t.start, mode: OrderingMode.desc)
          ])
          ..limit(1))
        .getSingleOrNull();
  }

  @override
  Future<TimestampData?> getLastTimestampOfDay() async {
    final now = DateTime.now();
    final startOfDay = DateTime(now.year, now.month, now.day);
    final endOfDay = startOfDay.add(const Duration(days: 1));

    return await (select(timestampSync)
          ..where((t) => t.start.isBetweenValues(startOfDay, endOfDay))
          ..orderBy([
            (t) => OrderingTerm(expression: t.start, mode: OrderingMode.desc)
          ])
          ..limit(1))
        .getSingleOrNull();
  }

  @override
  Future<List<TimestampData>> getMarcatempiInRange({
    required DateTime start,
    required DateTime end,
  }) async {
    return await (select(timestampSync)
          ..where((t) => t.start.isBetweenValues(start, end))
          ..orderBy([
            (t) => OrderingTerm(expression: t.start, mode: OrderingMode.desc)
          ]))
        .get();
  }

  /* ========================================================================== */
  /*                           Timestamp (Sync)                                */
  /* ========================================================================== */

  @override
  Future<List<TimestampData>> getPendingMarcatempi({int limit = 50}) async {
    return await (select(timestampSync)
          ..where((t) => t.syncStatus.isIn([
                TimestampSyncStatus.pendingStart.value,
                TimestampSyncStatus.pendingStop.value,
                TimestampSyncStatus.pendingBoth.value,
                TimestampSyncStatus.failed.value,
              ]))
          ..orderBy([
            (t) => OrderingTerm(expression: t.start, mode: OrderingMode.asc)
          ])
          ..limit(limit))
        .get();
  }

  @override
  Future<List<TimestampPositionData>> getRecentPositions(
      {int limit = 50}) async {
    return await (select(timestampPosition)
          ..orderBy([
            (t) =>
                OrderingTerm(expression: t.timestamp, mode: OrderingMode.desc)
          ])
          ..limit(limit))
        .get();
  }

  @override
  Future<List<TimestampData>> getPendingStarts({int limit = 10}) async {
    return await (select(timestampSync)
          ..where((t) =>
              t.syncStatus.equals(TimestampSyncStatus.pendingStart.value))
          ..limit(limit))
        .get();
  }

  @override
  Future<List<TimestampData>> getPendingStops({int limit = 10}) async {
    return await (select(timestampSync)
          ..where(
              (t) => t.syncStatus.equals(TimestampSyncStatus.pendingStop.value))
          ..limit(limit))
        .get();
  }

  @override
  Future<int> countPendingMarcatempi() async {
    final count = timestampSync.id.count();
    final query = selectOnly(timestampSync)
      ..addColumns([count])
      ..where(timestampSync.syncStatus.isIn([
        TimestampSyncStatus.pendingStart.value,
        TimestampSyncStatus.pendingStop.value,
        TimestampSyncStatus.pendingBoth.value,
        TimestampSyncStatus.failed.value,
      ]));

    return await query.map((row) => row.read(count)).getSingle() ?? 0;
  }

  @override
  Future<void> deleteSyncedMarcatempi({DateTime? olderThan}) async {
    final query = delete(timestampSync)
      ..where((t) => t.syncStatus.equals(TimestampSyncStatus.synced.value));

    if (olderThan != null) {
      query.where((t) => t.start.isSmallerThanValue(olderThan));
    }

    await query.go();
  }

  @override
  Future<TimestampData?> getTimestampByServerId(int serverId) async {
    return await (select(timestampSync)
          ..where((t) => t.serverId.equals(serverId)))
        .getSingleOrNull();
  }

  @override
  Future<void> deleteAfterSync(int localId) async {
    await (delete(timestampSync)..where((t) => t.id.equals(localId))).go();
  }

  @override
  Future<void> deleteSyncedReferences({DateTime? olderThan}) async {
    // Implementazione opzionale se necessaria per pulizia tabelle correlate
  }

  /* ========================================================================== */
  /*                           GIUSTIFICAZIONI                                  */
  /* ========================================================================== */

  @override
  Future<int> saveJustificationModel(
      TimestampJustificationCompanion entry) async {
    return await into(timestampJustification).insert(entry);
  }

  @override
  Future<List<TimestampJustificationData>> getGiustificazioniForTimestamp(
    int localtimestampId,
  ) async {
    return await (select(timestampJustification)
          ..where((t) => t.fkTimestamp.equals(localtimestampId)))
        .get();
  }

  @override
  Future<List<TimestampJustificationData>> getPendingGiustificazioniByTimestamp(
    int timestampId,
  ) async {
    return await (select(timestampJustification)
          ..where((t) => t.fkTimestamp.equals(timestampId))
          ..where((t) => t.syncStatus.equals('pending')))
        .get();
  }

  @override
  Future<List<TimestampJustificationData>> getPendingGiustificazioni({
    int limit = 50,
  }) async {
    return await (select(timestampJustification)
          ..where((t) => t.syncStatus.equals('pending'))
          ..limit(limit))
        .get();
  }

  @override
  Future<void> updateJustificationModelStatus(
    int localId,
    String status, {
    DateTime? syncedAt,
  }) async {
    await (update(timestampJustification)..where((t) => t.id.equals(localId)))
        .write(TimestampJustificationCompanion(
      syncStatus: Value(status),
      syncedAt: Value(syncedAt),
    ));
  }

  @override
  Future<void> updateJustificationModelStatusBulk(
    List<int> ids,
    String status, {
    DateTime? syncedAt,
  }) async {
    await (update(timestampJustification)..where((t) => t.id.isIn(ids)))
        .write(TimestampJustificationCompanion(
      syncStatus: Value(status),
      syncedAt: Value(syncedAt),
    ));
  }

  @override
  Future<int> countPendingGiustificazioni() async {
    final count = timestampJustification.id.count();
    final query = selectOnly(timestampJustification)
      ..addColumns([count])
      ..where(timestampJustification.syncStatus.equals('pending'));

    return await query.map((row) => row.read(count)).getSingle() ?? 0;
  }

  @override
  Future<void> deleteSyncedGiustificazioni({DateTime? olderThan}) async {
    final query = delete(timestampJustification)
      ..where((t) => t.syncStatus.equals('synced'));
    await query.go();
  }

  /* ========================================================================== */
  /*                           POSIZIONI                                        */
  /* ========================================================================== */

  @override
  Future<int> savePosizione(TimestampPositionCompanion entry) async {
    return await into(timestampPosition).insert(entry);
  }

  @override
  Future<List<TimestampPositionData>> getPosizioniForTimestamp(
    int localtimestampId, {
    String? type,
  }) async {
    final query = select(timestampPosition)
      ..where((t) => t.timestampId.equals(localtimestampId));

    if (type != null) {
      // Filtro opzionale
    }

    return await query.get();
  }

  @override
  Future<List<TimestampPositionData>> getPendingPosizioniByTimestamp(
    int timestampId,
  ) async {
    return await (select(timestampPosition)
          ..where((t) => t.timestampId.equals(timestampId))
          ..where((t) => t.syncStatus.equals('pending')))
        .get();
  }

  @override
  Future<List<TimestampPositionData>> getPendingPosizioni(
      {int limit = 100}) async {
    return await (select(timestampPosition)
          ..where((t) => t.syncStatus.equals('pending'))
          ..limit(limit))
        .get();
  }

  @override
  Future<void> updatePosizioneStatus(
    int localId,
    String status, {
    DateTime? syncedAt,
  }) async {
    await (update(timestampPosition)..where((t) => t.id.equals(localId)))
        .write(TimestampPositionCompanion(
      syncStatus: Value(status),
      syncedAt: Value(syncedAt),
    ));
  }

  @override
  Future<int> updatePosizioniStatusForTimestamp(
    int timestampId,
    String syncStatus, {
    DateTime? syncedAt,
  }) async {
    final count = await (update(timestampPosition)
          ..where((t) => t.timestampId.equals(timestampId)))
        .write(TimestampPositionCompanion(
      syncStatus: Value(syncStatus),
      syncedAt: Value(syncedAt),
    ));
    return count;
  }

  @override
  Future<void> updatePosizioneStatusBulk(
    List<int> ids,
    String status, {
    DateTime? syncedAt,
  }) async {
    await (update(timestampPosition)..where((t) => t.id.isIn(ids)))
        .write(TimestampPositionCompanion(
      syncStatus: Value(status),
      syncedAt: Value(syncedAt),
    ));
  }

  @override
  Future<int> countPendingPosizioni() async {
    final count = timestampPosition.id.count();
    final query = selectOnly(timestampPosition)
      ..addColumns([count])
      ..where(timestampPosition.syncStatus.equals('pending'));

    return await query.map((row) => row.read(count)).getSingle() ?? 0;
  }

  @override
  Future<void> deleteSyncedPosizioni({DateTime? olderThan}) async {
    final query = delete(timestampPosition)
      ..where((t) => t.syncStatus.equals('synced'));
    await query.go();
  }

  /* ========================================================================== */
  /*                           ERROR LOGS                                       */
  /* ========================================================================== */

  @override
  Future<int> saveErrorLog(TimestampErrorLogCompanion entry) async {
    return await into(timestampErrorLog).insert(entry);
  }

  @override
  Future<TimestampErrorLogData?> getErrorLogForTimestamp(
    int localtimestampId,
  ) async {
    return await (select(timestampErrorLog)
          ..where((t) => t.timestampId.equals(localtimestampId))
          ..orderBy([
            (t) =>
                OrderingTerm(expression: t.timestamp, mode: OrderingMode.desc)
          ])
          ..limit(1))
        .getSingleOrNull();
  }

  @override
  Future<List<TimestampErrorLogData>> getErrorLogsForTimestamp(
    int localtimestampId,
  ) async {
    return await (select(timestampErrorLog)
          ..where((t) => t.timestampId.equals(localtimestampId)))
        .get();
  }

  @override
  Future<List<TimestampErrorLogData>> getPendingErrorLogs(
      {int limit = 50}) async {
    return await (select(timestampErrorLog)
          ..where((t) => t.syncStatus.equals('pending'))
          ..limit(limit))
        .get();
  }

  @override
  Future<void> updateErrorLogStatus(
    int localId,
    String status, {
    DateTime? syncedAt,
  }) async {
    await (update(timestampErrorLog)..where((t) => t.id.equals(localId)))
        .write(TimestampErrorLogCompanion(
      syncStatus: Value(status),
      syncedAt: Value(syncedAt),
    ));
  }

  @override
  Future<int> updateErrorLogStatusForTimestamp(
    int timestampId,
    String syncStatus, {
    DateTime? syncedAt,
  }) async {
    final count = await (update(timestampErrorLog)
          ..where((t) => t.timestampId.equals(timestampId)))
        .write(TimestampErrorLogCompanion(
      syncStatus: Value(syncStatus),
      syncedAt: Value(syncedAt),
    ));
    return count;
  }

  @override
  Future<void> updateErrorLogStatusBulk(
    List<int> ids,
    String status, {
    DateTime? syncedAt,
  }) async {
    await (update(timestampErrorLog)..where((t) => t.id.isIn(ids)))
        .write(TimestampErrorLogCompanion(
      syncStatus: Value(status),
      syncedAt: Value(syncedAt),
    ));
  }

  @override
  Future<int> countPendingErrorLogs() async {
    final count = timestampErrorLog.id.count();
    final query = selectOnly(timestampErrorLog)
      ..addColumns([count])
      ..where(timestampErrorLog.syncStatus.equals('pending'));

    return await query.map((row) => row.read(count)).getSingle() ?? 0;
  }

  @override
  Future<void> deleteSyncedErrorLogs({DateTime? olderThan}) async {
    final query = delete(timestampErrorLog)
      ..where((t) => t.syncStatus.equals('synced'));
    await query.go();
  }

  /* ========================================================================== */
  /*                           DATI STATICI                                     */
  /* ========================================================================== */

  @override
  Future<void> saveTipi(List<TimestampTypeCompanion> tipi) async {
    await batch((batch) {
      batch.insertAllOnConflictUpdate(timestampType, tipi);
    });
  }

  @override
  Future<void> saveStati(List<TimestampStatusCompanion> stati) async {
    await batch((batch) {
      batch.insertAllOnConflictUpdate(timestampStatus, stati);
    });
  }

  @override
  Future<void> clearStaticData() async {
    await delete(timestampType).go();
    await delete(timestampStatus).go();
  }

  /* ========================================================================== */
  /*                           UTILITY                                          */
  /* ========================================================================== */

  @override
  Future<Map<int, TimestampData>> getMarcatempiByServerIds(
      List<int> serverIds) async {
    final rows = await (select(timestampSync)
          ..where((t) => t.serverId.isIn(serverIds)))
        .get();
    return {for (var row in rows) row.serverId!: row};
  }

  @override
  Future<void> updateServerId(int localId, int serverId) async {
    await (update(timestampSync)..where((t) => t.id.equals(localId))).write(
      TimestampSyncCompanion(
        serverId: Value(serverId),
        syncStatus: Value(TimestampSyncStatus.synced.value),
        syncedAt: Value(DateTime.now()),
      ),
    );
  }

  @override
  Future<void> markAsFailed(int localId, String reason) async {
    await (update(timestampSync)..where((t) => t.id.equals(localId))).write(
      TimestampSyncCompanion(
        syncStatus: Value(TimestampSyncStatus.failed.value),
      ),
    );

    await into(timestampErrorLog).insert(TimestampErrorLogCompanion(
      timestampId: Value(localId),
      errorMessage: Value(reason),
      operation: const Value('sync_failed'),
      syncStatus: const Value('pending'),
    ));
  }

  @override
  Future<List<TimestampData>> getAllPendingSyncData({int limit = 50}) async {
    return getPendingMarcatempi(limit: limit);
  }
}

