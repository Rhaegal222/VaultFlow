import 'package:dartz/dartz.dart';
import 'package:vaultflow_app/core/error/exception.dart';
import 'package:vaultflow_app/core/error/failure.dart';
import 'package:vaultflow_app/features/version_control/data/datasources/version_control_remote_datasource.dart';
import 'package:vaultflow_app/features/version_control/domain/entities/app_version_status.dart';
import 'package:vaultflow_app/features/version_control/domain/repositories/version_control_repository.dart';

class VersionControlRepositoryImpl implements VersionControlRepository {
  final VersionControlRemoteDataSource remoteDataSource;

  VersionControlRepositoryImpl({required this.remoteDataSource});

  @override
  Future<Either<Failure, AppVersionStatus>> checkAppVersion(
      String version) async {
    try {
      final result = await remoteDataSource.checkAppVersion(version);
      return Right(result);
    } on ServerException catch (e) {
      return Left(ServerFailure(e.message));
    } on NetworkException catch (e) {
      return Left(NetworkFailure(e.message));
    }
  }

  @override
  Future<Either<Failure, void>> updateAppVersion(
      String version, String platform) async {
    try {
      await remoteDataSource.updateAppVersion(version, platform);
      return const Right(null);
    } on ServerException catch (e) {
      return Left(ServerFailure(e.message));
    } on NetworkException catch (e) {
      return Left(NetworkFailure(e.message));
    }
  }
}

