import 'package:dartz/dartz.dart';
import 'package:vaultflow_app/core/error/failure.dart';
import 'package:vaultflow_app/features/error/domain/repositories/error_repository.dart';

class RequestLocationPermissions {
  final ErrorRepository repository;

  RequestLocationPermissions(this.repository);

  Future<Either<Failure, void>> call() async {
    return await repository.requestLocationPermissions();
  }
}

