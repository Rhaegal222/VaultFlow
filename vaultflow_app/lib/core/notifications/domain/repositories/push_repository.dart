import 'package:dartz/dartz.dart';
import 'package:vaultflow_app/core/error/failure.dart';

abstract class PushRepository {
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
  });
  Future<Either<Failure, void>> unregisterToken(String deviceId);
}

