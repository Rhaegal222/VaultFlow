import 'package:dartz/dartz.dart';
import 'package:vaultflow_app/core/error/failure.dart';
import 'package:vaultflow_app/features/auth/domain/entities/auth_result_entity.dart';
import 'package:vaultflow_app/features/auth/domain/entities/token_entity.dart';
import 'package:vaultflow_app/features/auth/domain/entities/user_entity.dart';

enum AuthStatus { unknown, authenticated, unauthenticated }

abstract class AuthRepository {
  Stream<UserEntity?> get authStateChanges;
  UserEntity? get currentUser;

  Future<Either<Failure, AuthResultEntity>> login(
      String email, String password, String deviceName, String deviceId);
  Future<Either<Failure, AuthResultEntity>> loginDesktop(String qrCode);
  Future<Either<Failure, void>> authorizeDesktopLogin(String qrCode);
  Future<Either<Failure, void>> logout(
      {bool localOnly = false, String? deviceId});
  Future<Either<Failure, UserEntity>> getCurrentUser(
      {bool forceRefresh = false});
  Future<Either<Failure, UserEntity>> checkAuthStatus();
  Future<Either<Failure, TokenEntity>> refreshToken();

  // 2FA & Password Recovery
  Future<Either<Failure, UserEntity>> verify2FA(String code, String token);
  Future<Either<Failure, void>> resend2FA(String token);
  Future<Either<Failure, String>> forgotPassword(String email);
  Future<Either<Failure, String>> verifyResetCode(String code, String token);
  Future<Either<Failure, void>> resetPassword(String token, String password);

  // Persistence
  Future<Either<Failure, String?>> getLastEmail();
  Future<Either<Failure, void>> saveLastEmail(String email);
}

