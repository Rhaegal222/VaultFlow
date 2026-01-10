import 'package:dartz/dartz.dart';
import 'package:kmsmobile/core/error/failure.dart';
import 'package:kmsmobile/core/location/domain/entities/user_position.dart';
import 'package:kmsmobile/core/location/domain/repositories/location_repository.dart';

class ListenLocationUpdatesUseCase {
  final LocationRepository repository;

  ListenLocationUpdatesUseCase(this.repository);

  Stream<Either<Failure, UserPosition>> call() {
    return repository.listenLocationUpdates();
  }
}
