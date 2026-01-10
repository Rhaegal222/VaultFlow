// Timestamp Remote Data Source Interface
//
// Defines contract for remote timestamp data operations

import 'package:vaultflow_app/features/timestamp/data/models/position_model.dart';
import 'package:vaultflow_app/features/timestamp/data/models/timestamp_state_model.dart';

/// Abstract data source for timestamp remote operations
abstract class TimestampRemoteDataSource {
  /// Fetch current timestamp state from server
  ///
  /// Endpoint: GET Timestamp/get-state
  /// Returns combined state including active timestamp, daily timestamps, and anomaly percentage
  Future<TimestampStateModel> getState({bool forceRefresh = false});

  /// Start a new timestamp (clock-in)
  ///
  /// Endpoint: POST Timestamp/avvia-Timestamp
  /// Requires GPS position for validation
  /// Throws ServerException if:
  /// - User already has active timestamp
  /// - Justification required for previous timestamp
  /// - Position is mocked/invalid
  Future<TimestampStateModel> startTimestamp(PositionModel position);

  /// Stop active timestamp (clock-out)
  ///
  /// Endpoint: POST Timestamp/ferma-Timestamp
  /// Requires GPS position for validation
  /// Throws ServerException if:
  /// - No active timestamp found
  /// - Duration < 15 minutes (will auto-delete)
  /// - Position is mocked/invalid
  Future<TimestampStateModel> stopTimestamp(PositionModel position,
      {String? justification});

  /// Save justification for timestamp requiring it
  ///
  /// Endpoint: POST Timestamp/JustificationModel
  /// Required when:
  /// - Late arrival (justificationStart)
  /// - Early departure (justificationEnd)
  Future<TimestampStateModel> saveJustification(String reason);

  /// Sync batch of timestamps
  ///
  /// Endpoint: POST mobile/sync/marcatempo
  Future<Map<String, dynamic>> syncMarcatempi(
      List<Map<String, dynamic>> marcatempi);

  /// Sync batch of justifications
  ///
  /// Endpoint: POST mobile/sync/giustificazioni
  Future<Map<String, dynamic>> syncGiustificazioni(
      List<Map<String, dynamic>> giustificazioni);

  /// Sync batch of positions
  ///
  /// Endpoint: POST mobile/sync/posizioni
  Future<Map<String, dynamic>> syncPosizioni(
      List<Map<String, dynamic>> posizioni);
}

