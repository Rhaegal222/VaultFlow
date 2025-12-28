import 'package:dartz/dartz.dart';
import 'package:vaultflow/core/error/failure.dart';
import 'package:vaultflow/core/location/domain/entities/user_position.dart';
import 'package:vaultflow/core/location/domain/repositories/location_repository.dart';

class ListenLocationUpdatesUseCase {
  final LocationRepository repository;

  ListenLocationUpdatesUseCase(this.repository);

  Stream<Either<Failure, UserPosition>> call() {
    return repository.listenLocationUpdates();
  }
}
