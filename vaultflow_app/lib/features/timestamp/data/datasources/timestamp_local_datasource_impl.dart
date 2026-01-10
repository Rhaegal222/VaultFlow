import 'package:vaultflow_app/app/data/database/app_database.dart';
import 'package:vaultflow_app/features/timestamp/data/datasources/timestamp_local_datasource.dart';
import 'package:vaultflow_app/features/timestamp/data/local/database/daos/timestamp_dao.dart';

/// Implementation of TimestampLocalDataSource using Drift
class TimestampLocalDataSourceImpl implements TimestampLocalDataSource {
  final TimestampDao dao;

  TimestampLocalDataSourceImpl({required this.dao});

  @override
  Future<TimestampData?> getActiveTimestamp() {
    return dao.getActiveTimestamp();
  }

  @override
  Future<List<TimestampData>> getMarcatempiToday() async {
    final now = DateTime.now();
    final startOfDay = DateTime(now.year, now.month, now.day);
    final endOfDay = startOfDay.add(const Duration(days: 1));

    return dao.getMarcatempiInRange(
      start: startOfDay,
      end: endOfDay,
    );
  }

  @override
  Future<List<TimestampData>> getMarcatempiInRange({
    required DateTime start,
    required DateTime end,
  }) {
    return dao.getMarcatempiInRange(start: start, end: end);
  }

  @override
  Future<TimestampData?> getTimestampByServerId(int serverId) {
    return dao.getTimestampByServerId(serverId);
  }

  @override
  Future<TimestampData?> getTimestampById(int id) {
    return dao.getById(id);
  }

  @override
  Future<int> saveTimestamp(TimestampSyncCompanion companion) {
    return dao.saveTimestamp(companion);
  }

  @override
  Future<bool> updateTimestamp(int id, TimestampSyncCompanion companion) {
    return dao.updateTimestamp(id, companion);
  }

  @override
  Future<int> deleteTimestamp(int id) {
    return dao.deleteById(id);
  }

  @override
  Future<void> savePosition(TimestampPositionCompanion companion) async {
    await dao.savePosizione(companion);
  }

  @override
  Future<List<TimestampPositionData>> getPositionsByTimestamp(
      int timestampId) {
    return dao.getPosizioniForTimestamp(timestampId);
  }

  @override
  Future<List<TimestampPositionData>> getPendingPositions() {
    return dao.getPendingPosizioni();
  }

  @override
  Future<List<TimestampPositionData>> getRecentPositions({int limit = 50}) {
    return dao.getRecentPositions(limit: limit);
  }

  @override
  Future<void> saveJustification(
      TimestampJustificationCompanion companion) async {
    await dao.saveJustificationModel(companion);
  }

  @override
  Future<List<TimestampJustificationData>> getJustificationsByTimestamp(
      int timestampId) {
    return dao.getGiustificazioniForTimestamp(timestampId);
  }

  @override
  Future<List<TimestampJustificationData>> getPendingJustifications() {
    return dao.getPendingGiustificazioni();
  }

  @override
  Future<void> saveErrorLog(TimestampErrorLogCompanion companion) async {
    await dao.saveErrorLog(companion);
  }

  @override
  Future<List<TimestampData>> getPendingMarcatempi() {
    return dao.getPendingMarcatempi();
  }

  @override
  Future<int> countPendingMarcatempi() {
    return dao.countPendingMarcatempi();
  }

  @override
  Future<int> countPendingPositions() {
    return dao.countPendingPosizioni();
  }

  @override
  Future<int> countPendingJustifications() {
    return dao.countPendingGiustificazioni();
  }

  @override
  Future<int> countPendingErrorLogs() {
    return dao.countPendingErrorLogs();
  }

  @override
  Future<TimestampData?> getLastTimestampOfDay() {
    return dao.getLastTimestampOfDay();
  }

  @override
  Future<void> updatePosizioniStatusBulk(List<int> ids, String status) async {
    await dao.updatePosizioneStatusBulk(ids, status, syncedAt: DateTime.now());
  }

  @override
  Future<void> updateJustificationStatusBulk(
      List<int> ids, String status) async {
    await dao.updateJustificationModelStatusBulk(ids, status,
        syncedAt: DateTime.now());
  }

  @override
  Future<List<TimestampErrorLogData>> getErrorLogsForTimestamp(
      int timestampId) {
    return dao.getErrorLogsForTimestamp(timestampId);
  }

  @override
  Future<void> updateServerId(int localId, int serverId) async {
    await dao.updateServerId(localId, serverId);
  }
}

