// FILE: lib/core/location/domain/usecases/check_location_permission_usecase.dart

import 'package:dartz/dartz.dart';
import 'package:vaultflow_app/core/error/failure.dart';
import 'package:vaultflow_app/core/usecases/usecase.dart';
import 'package:vaultflow_app/core/location/domain/repositories/location_repository.dart';

class CheckLocationPermissionUseCase implements UseCase<bool, NoParams> {
  final LocationRepository repository;

  CheckLocationPermissionUseCase(this.repository);

  @override
  Future<Either<Failure, bool>> call(NoParams params) async {
    return await repository.checkPermission();
  }
}

