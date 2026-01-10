import 'package:dartz/dartz.dart';
import 'package:vaultflow_app/core/error/failure.dart';
import 'package:vaultflow_app/core/location/domain/entities/user_position.dart';
import 'package:vaultflow_app/features/timestamp/domain/repositories/timestamp_repository.dart';

/// Use case to save a GPS position for the active timestamp.
///
/// This is used to track the employee's location during work hours.
/// Positions are saved periodically and when starting/stopping timestamps.
class SavePosition {
  final TimestampRepository repository;

  SavePosition(this.repository);

  Future<Either<Failure, void>> call({
    required UserPosition position,
  }) async {
    return await repository.savePosition(position: position);
  }
}

