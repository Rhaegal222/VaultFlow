import 'package:dartz/dartz.dart';
import 'package:vaultflow_app/app/config/feature_flags.dart';
import 'package:vaultflow_app/core/error/failure.dart';
import 'package:vaultflow_app/core/usecases/usecase.dart';
import 'package:vaultflow_app/core/location/domain/repositories/location_repository.dart';

class CheckLocationPermissionUseCase implements UseCase<bool, NoParams> {
  final LocationRepository repository;

  CheckLocationPermissionUseCase(this.repository);

  @override
  Future<Either<Failure, bool>> call(NoParams params) async {
    if (!FeatureFlags.requireLocationPermission) {
      // Feature flag disabled: act as if permission is granted
      return const Right(true);
    }
    return await repository.checkPermission();
  }
}
