import 'package:dartz/dartz.dart';
import 'package:vaultflow_app/core/error/failure.dart';
import 'package:vaultflow_app/features/version_control/domain/entities/app_version_status.dart';

abstract class VersionControlRepository {
  Future<Either<Failure, AppVersionStatus>> checkAppVersion(String version);
  Future<Either<Failure, void>> updateAppVersion(
      String version, String platform);
}

