import 'package:dartz/dartz.dart';
import 'package:equatable/equatable.dart';
import 'package:vaultflow_app/core/error/failure.dart';
import 'package:vaultflow_app/core/usecases/usecase.dart';
import 'package:vaultflow_app/features/version_control/domain/repositories/version_control_repository.dart';

class UpdateAppVersionUseCase implements UseCase<void, UpdateAppVersionParams> {
  final VersionControlRepository repository;

  UpdateAppVersionUseCase(this.repository);

  @override
  Future<Either<Failure, void>> call(UpdateAppVersionParams params) async {
    return await repository.updateAppVersion(params.version, params.platform);
  }
}

class UpdateAppVersionParams extends Equatable {
  final String version;
  final String platform;

  const UpdateAppVersionParams({required this.version, required this.platform});

  @override
  List<Object?> get props => [version, platform];
}

