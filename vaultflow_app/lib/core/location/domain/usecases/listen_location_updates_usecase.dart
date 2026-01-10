import 'package:dartz/dartz.dart';
import 'package:vaultflow_app/core/error/failure.dart';
import 'package:vaultflow_app/core/location/domain/entities/user_position.dart';
import 'package:vaultflow_app/core/location/domain/repositories/location_repository.dart';

class ListenLocationUpdatesUseCase {
  final LocationRepository repository;

  ListenLocationUpdatesUseCase(this.repository);

  Stream<Either<Failure, UserPosition>> call() {
    return repository.listenLocationUpdates();
  }
}

