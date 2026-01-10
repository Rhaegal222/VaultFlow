import 'package:dartz/dartz.dart';
import 'package:vaultflow_app/core/error/failure.dart';

abstract class PushTokenPort {
  Future<Either<Failure, String?>> getDeviceToken();
  Stream<String> get onTokenRefresh;
  Future<Either<Failure, void>> deleteToken();
}

