import 'package:dartz/dartz.dart';
import 'package:firebase_messaging/firebase_messaging.dart';
import 'package:vaultflow_app/core/error/failure.dart';
import 'package:vaultflow_app/core/notifications/ports/push_token_port.dart';

class PushTokenDataSource implements PushTokenPort {
  final FirebaseMessaging _firebaseMessaging;

  PushTokenDataSource({FirebaseMessaging? firebaseMessaging})
      : _firebaseMessaging = firebaseMessaging ?? FirebaseMessaging.instance;

  @override
  Future<Either<Failure, String?>> getDeviceToken() async {
    try {
      final token = await _firebaseMessaging.getToken();
      return Right(token);
    } catch (e) {
      return Left(ServerFailure('Failed to get push token: $e'));
    }
  }

  @override
  Stream<String> get onTokenRefresh => _firebaseMessaging.onTokenRefresh;

  @override
  Future<Either<Failure, void>> deleteToken() async {
    try {
      await _firebaseMessaging.deleteToken();
      return const Right(null);
    } catch (e) {
      return Left(ServerFailure('Failed to delete push token: $e'));
    }
  }
}

