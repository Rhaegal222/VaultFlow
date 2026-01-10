import 'dart:async';
import 'package:dartz/dartz.dart';
import 'package:vaultflow_app/core/error/failure.dart';
import 'package:vaultflow_app/core/notifications/ports/push_token_port.dart';

class MockPushTokenPort implements PushTokenPort {
  String? tokenToReturn;
  Failure? failureToReturn;
  final _tokenRefreshController = StreamController<String>.broadcast();
  bool tokenDeleted = false;

  @override
  Future<Either<Failure, String?>> getDeviceToken() async {
    if (failureToReturn != null) {
      return Left(failureToReturn!);
    }
    return Right(tokenToReturn);
  }

  @override
  Stream<String> get onTokenRefresh => _tokenRefreshController.stream;

  void simulateTokenRefresh(String newToken) {
    _tokenRefreshController.add(newToken);
  }

  @override
  Future<Either<Failure, void>> deleteToken() async {
    if (failureToReturn != null) {
      return Left(failureToReturn!);
    }
    tokenDeleted = true;
    return const Right(null);
  }

  void dispose() {
    _tokenRefreshController.close();
  }
}

