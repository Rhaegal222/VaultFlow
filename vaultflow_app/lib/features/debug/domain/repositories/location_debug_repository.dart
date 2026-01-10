import 'package:dartz/dartz.dart';
import 'package:vaultflow_app/core/error/failure.dart';
import 'package:vaultflow_app/core/location/domain/entities/user_position.dart';
import 'package:vaultflow_app/features/debug/domain/entities/location_debug_info.dart';

abstract class LocationDebugRepository {
  /// Stream of location debug info updates
  Stream<LocationDebugInfo> get locationStream;

  /// Initialize the repository (start listening to location updates)
  Future<Either<Failure, void>> initialize();

  /// Force a refresh of the location data
  Future<Either<Failure, void>> refresh();

  /// Send the current position to the server
  Future<Either<Failure, void>> sendPosition(UserPosition position);

  /// Dispose resources
  Future<void> dispose();
}

