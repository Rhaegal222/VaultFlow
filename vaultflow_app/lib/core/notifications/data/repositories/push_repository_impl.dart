import 'package:dartz/dartz.dart';
import 'package:vaultflow_app/core/error/exception.dart';
import 'package:vaultflow_app/core/error/failure.dart';
import 'package:vaultflow_app/core/notifications/data/datasources/push_remote_datasource.dart';
import 'package:vaultflow_app/core/notifications/domain/repositories/push_repository.dart';

class PushRepositoryImpl implements PushRepository {
  final PushRemoteDataSource _remoteDataSource;

  PushRepositoryImpl({required PushRemoteDataSource remoteDataSource})
      : _remoteDataSource = remoteDataSource;

  @override
  Future<Either<Failure, void>> registerToken(
    String token, {
    required String deviceId,
    String? deviceName,
    Map<String, dynamic>? deviceInfo,
    String? brand,
    String? model,
    String? osVersion,
    String? appVersion,
    String? buildNumber,
  }) async {
    try {
      await _remoteDataSource.registerToken(
        token,
        deviceId: deviceId,
        deviceName: deviceName,
        deviceInfo: deviceInfo,
        brand: brand,
        model: model,
        osVersion: osVersion,
        appVersion: appVersion,
        buildNumber: buildNumber,
      );
      return const Right(null);
    } on ServerException catch (e) {
      return Left(ServerFailure(e.message));
    } catch (e) {
      return Left(ServerFailure(e.toString()));
    }
  }

  @override
  Future<Either<Failure, void>> unregisterToken(String deviceId) async {
    try {
      await _remoteDataSource.unregisterToken(deviceId);
      return const Right(null);
    } on ServerException catch (e) {
      return Left(ServerFailure(e.message));
    } catch (e) {
      return Left(ServerFailure(e.toString()));
    }
  }
}

