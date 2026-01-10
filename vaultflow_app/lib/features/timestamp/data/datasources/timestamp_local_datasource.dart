// Timestamp Local Data Source Interface
//
// Defines contract for local timestamp data operations using Drift

import 'package:vaultflow_app/app/data/database/app_database.dart';

/// Abstract data source for timestamp local operations
abstract class TimestampLocalDataSource {
  /// Get currently active timestamp from local DB
  /// Returns null if no active timestamp exists
  Future<TimestampData?> getActiveTimestamp();

  /// Get all timestamps for today
  Future<List<TimestampData>> getMarcatempiToday();

  /// Get timestamps in date range
  Future<List<TimestampData>> getMarcatempiInRange({
    required DateTime start,
    required DateTime end,
  });

  /// Get timestamp by server ID
  Future<TimestampData?> getTimestampByServerId(int serverId);

  /// Get timestamp by local ID
  Future<TimestampData?> getTimestampById(int id);

  /// Save new timestamp locally
  /// Returns local ID of saved timestamp
  Future<int> saveTimestamp(TimestampSyncCompanion companion);

  /// Update existing timestamp
  /// Returns true if update successful
  Future<bool> updateTimestamp(int id, TimestampSyncCompanion companion);

  /// Delete timestamp by ID
  /// Returns number of deleted rows
  Future<int> deleteTimestamp(int id);

  /// Save position linked to timestamp
  Future<void> savePosition(TimestampPositionCompanion companion);

  /// Get positions for a timestamp
  Future<List<TimestampPositionData>> getPositionsByTimestamp(int timestampId);

  /// Get pending positions (not synced)
  Future<List<TimestampPositionData>> getPendingPositions();

  /// Get recent positions (for debug)
  Future<List<TimestampPositionData>> getRecentPositions({int limit = 50});

  /// Save justification linked to timestamp
  Future<void> saveJustification(TimestampJustificationCompanion companion);

  /// Get justifications for a timestamp
  Future<List<TimestampJustificationData>> getJustificationsByTimestamp(
      int timestampId);

  /// Get pending justifications (not synced)
  Future<List<TimestampJustificationData>> getPendingJustifications();

  /// Save error log for failed operation
  Future<void> saveErrorLog(TimestampErrorLogCompanion companion);

  /// Get pending timestamps (pending_start, pending_stop, pending_both)
  Future<List<TimestampData>> getPendingMarcatempi();

  /// Count pending operations for sync status
  Future<int> countPendingMarcatempi();
  Future<int> countPendingPositions();
  Future<int> countPendingJustifications();
  Future<int> countPendingErrorLogs();

  /// Get last timestamp of the day (for reference updates)
  Future<TimestampData?> getLastTimestampOfDay();

  /// Update status for multiple positions
  Future<void> updatePosizioniStatusBulk(List<int> ids, String status);

  /// Update status for multiple justifications
  Future<void> updateJustificationStatusBulk(List<int> ids, String status);

  /// Get error logs for a timestamp
  Future<List<TimestampErrorLogData>> getErrorLogsForTimestamp(int timestampId);

  /// Update server ID for a timestamp (and mark as synced)
  Future<void> updateServerId(int localId, int serverId);
}

