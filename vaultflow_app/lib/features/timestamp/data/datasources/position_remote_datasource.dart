// Position Remote Data Source Interface
//
// Defines contract for remote position data operations

import 'package:vaultflow_app/features/timestamp/data/models/position_model.dart';

/// Abstract data source for position remote operations
abstract class PositionRemoteDataSource {
  /// Save GPS position during active timestamp
  ///
  /// Endpoint: POST Timestamp/posizione
  /// Links position to currently active timestamp
  /// Throws ServerException if:
  /// - No active timestamp found
  /// - Position is mocked/invalid
  /// - GPS accuracy is too low
  Future<PositionModel> savePosition(PositionModel position);
}

