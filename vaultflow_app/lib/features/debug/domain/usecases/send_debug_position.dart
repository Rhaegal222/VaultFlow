import 'package:dartz/dartz.dart';
import 'package:vaultflow_app/core/error/failure.dart';
import 'package:vaultflow_app/core/location/domain/entities/user_position.dart';
import 'package:vaultflow_app/features/debug/domain/repositories/location_debug_repository.dart';

class SendDebugPosition {
  final LocationDebugRepository repository;

  SendDebugPosition(this.repository);

  Future<Either<Failure, void>> call(UserPosition position) {
    return repository.sendPosition(position);
  }
}

