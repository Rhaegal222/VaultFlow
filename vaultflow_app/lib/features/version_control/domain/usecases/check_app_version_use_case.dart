import 'package:dartz/dartz.dart';
import 'package:equatable/equatable.dart';
import 'package:vaultflow_app/core/error/failure.dart';
import 'package:vaultflow_app/core/usecases/usecase.dart';
import 'package:vaultflow_app/features/version_control/domain/entities/app_version_status.dart';
import 'package:vaultflow_app/features/version_control/domain/repositories/version_control_repository.dart';

class CheckAppVersionUseCase
    implements UseCase<AppVersionStatus, CheckAppVersionParams> {
  final VersionControlRepository repository;

  CheckAppVersionUseCase(this.repository);

  @override
  Future<Either<Failure, AppVersionStatus>> call(
      CheckAppVersionParams params) async {
    return await repository.checkAppVersion(params.version);
  }
}

class CheckAppVersionParams extends Equatable {
  final String version;

  const CheckAppVersionParams({required this.version});

  @override
  List<Object?> get props => [version];
}

