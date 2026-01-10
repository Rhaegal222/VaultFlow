import 'package:dartz/dartz.dart';
import 'package:kmsmobile/core/error/failure.dart';
import 'package:kmsmobile/features/error/domain/repositories/error_repository.dart';

class RequestLocationPermissions {
  final ErrorRepository repository;

  RequestLocationPermissions(this.repository);

  Future<Either<Failure, void>> call() async {
    return await repository.requestLocationPermissions();
  }
}
