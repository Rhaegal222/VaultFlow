import 'dart:async';
import 'package:dartz/dartz.dart';
import 'package:flutter/foundation.dart';
import 'package:vaultflow_app/core/error/exception.dart';
import 'package:vaultflow_app/core/error/failure.dart';
import 'package:vaultflow_app/core/notifications/ports/notification_port.dart';
import 'package:vaultflow_app/features/auth/auth_config.dart';
import 'package:vaultflow_app/features/auth/data/datasources/auth_local_datasource.dart';
import 'package:vaultflow_app/features/auth/data/datasources/auth_remote_datasource.dart';
import 'package:vaultflow_app/features/auth/data/models/token_model.dart';
import 'package:vaultflow_app/features/auth/data/models/user_model.dart';
import 'package:vaultflow_app/features/auth/domain/entities/auth_result_entity.dart';
import 'package:vaultflow_app/features/auth/domain/entities/token_entity.dart';
import 'package:vaultflow_app/features/auth/domain/entities/user_entity.dart';
import 'package:vaultflow_app/features/auth/domain/repositories/auth_repository.dart';
import 'package:vaultflow_app/app/data/database/app_database.dart';
import 'package:shared_preferences/shared_preferences.dart';

import 'package:vaultflow_app/core/logging/domain/usecases/log_message_usecase.dart';
import 'package:vaultflow_app/core/logging/domain/extensions/logger_extensions.dart';

class AuthRepositoryImpl implements AuthRepository {
  final AuthRemoteDataSource remoteDataSource;
  final AuthLocalDataSource localDataSource;
  final AuthConfig config;
  final LogMessageUseCase _logger;

  final AppDatabase _db;
  final SharedPreferences _sharedPreferences;
  final NotificationPort _notificationPort;

  final _authStateController = StreamController<UserEntity?>.broadcast();
  UserEntity? _currentUser;

  AuthRepositoryImpl({
    required this.remoteDataSource,
    required this.localDataSource,
    required this.config,
    required LogMessageUseCase logger,
    required AppDatabase db,
    required SharedPreferences sharedPreferences,
    required NotificationPort notificationPort,
  })  : _logger = logger,
        _db = db,
        _sharedPreferences = sharedPreferences,
        _notificationPort = notificationPort;

  @override
  Stream<UserEntity?> get authStateChanges => _authStateController.stream;

  @override
  UserEntity? get currentUser => _currentUser;

  @override
  Future<Either<Failure, AuthResultEntity>> login(
      String email, String password, String deviceName, String deviceId) async {
    try {
      final response =
          await remoteDataSource.login(email, password, deviceName, deviceId);

      final data = response['data'] ?? response;
      final statusCode = response['status_code'];

      // Check for 2FA requirement via status code 202
      if (statusCode == 202) {
        return Right(AuthResultEntity(
          requires2FA: true,
          message:
              response['message'] ?? 'Autenticazione a due fattori richiesta',
          tempToken:
              data['access_token'] ?? data['auth_token'] ?? data['temp_token'],
        ));
      }

      // Check for 2FA auth_token (alternative detection)
      if (data is Map && data.containsKey('auth_token')) {
        return Right(AuthResultEntity(
          requires2FA: true,
          message: response['message'],
          tempToken: data['auth_token'],
        ));
      }

      // Check for old style 2FA flag (just in case)
      if (response['two_factor_required'] == true) {
        UserModel? user;
        if (response.containsKey('user')) {
          user = UserModel.fromJson(response['user']);
        }
        return Right(AuthResultEntity(
          user: user,
          requires2FA: true,
          message: response['message'],
        ));
      }

      // Normal Login
      // Parse Token
      final tokenData = response['token'] ?? data['token'] ?? data ?? response;
      final token = TokenModel.fromJson(tokenData);
      await localDataSource.saveToken(token);

      // Parse User (if returned in login) or fetch it
      UserModel user;
      if (response.containsKey('user')) {
        user = UserModel.fromJson(response['user']);
      } else {
        user = await remoteDataSource.getCurrentUser();
      }

      await localDataSource.saveUser(user);
      _currentUser = user;
      _authStateController.add(user);

      return Right(AuthResultEntity(user: user, requires2FA: false));
    } on ServerException catch (e) {
      return Left(ServerFailure(e.message));
    } catch (e, stackTrace) {
      if (kDebugMode) {
        return Left(ServerFailure("$e\n$stackTrace"));
      }
      return const Left(ServerFailure(
          "Si è verificato un errore imprevisto. Riprova più tardi o contatta l'assistenza."));
    }
  }

  @override
  Future<Either<Failure, AuthResultEntity>> loginDesktop(String qrCode) async {
    try {
      final response = await remoteDataSource.loginDesktop(qrCode);

      // Parse Token
      final tokenData = response['token'] ?? response;
      final token = TokenModel.fromJson(tokenData);
      await localDataSource.saveToken(token);

      // Parse User
      UserModel user;
      if (response.containsKey('user')) {
        user = UserModel.fromJson(response['user']);
      } else {
        user = await remoteDataSource.getCurrentUser();
      }

      await localDataSource.saveUser(user);
      _currentUser = user;
      _authStateController.add(user);

      return Right(AuthResultEntity(user: user, requires2FA: false));
    } on ServerException catch (e) {
      return Left(ServerFailure(e.message));
    } catch (e, stackTrace) {
      if (kDebugMode) {
        return Left(ServerFailure("$e\n$stackTrace"));
      }
      return const Left(ServerFailure(
          "Si è verificato un errore imprevisto. Riprova più tardi o contatta l'assistenza."));
    }
  }

  @override
  Future<Either<Failure, void>> authorizeDesktopLogin(String qrCode) async {
    try {
      await remoteDataSource.authorizeDesktopLogin(qrCode);
      return const Right(null);
    } on ServerException catch (e) {
      return Left(ServerFailure(e.message));
    } catch (e, stackTrace) {
      if (kDebugMode) {
        return Left(ServerFailure("$e\n$stackTrace"));
      }
      return const Left(ServerFailure(
          "Si è verificato un errore imprevisto. Riprova più tardi o contatta l'assistenza."));
    }
  }

  @override
  Future<Either<Failure, void>> logout(
      {bool localOnly = false, String? deviceId}) async {
    try {
      if (!localOnly) {
        await remoteDataSource.logout(deviceId: deviceId);
      }
    } catch (e) {
      // Ignore server logout errors
    } finally {
      await localDataSource.deleteToken();
      await localDataSource.deleteUser();
      await _db.deleteAllData();
      await _sharedPreferences.clear();
      await _notificationPort.cancelAllNotifications();
      _currentUser = null;
      _authStateController.add(null);
    }
    return const Right(null);
  }

  @override
  Future<Either<Failure, UserEntity>> getCurrentUser(
      {bool forceRefresh = false}) async {
    try {
      final user =
          await remoteDataSource.getCurrentUser(forceRefresh: forceRefresh);
      await localDataSource.saveUser(user);
      _currentUser = user;
      _authStateController.add(user);
      return Right(user);
    } on ServerException catch (e) {
      return Left(ServerFailure(e.message));
    } catch (e, stackTrace) {
      if (kDebugMode) {
        return Left(ServerFailure("$e\n$stackTrace"));
      }
      return const Left(ServerFailure(
          "Si è verificato un errore imprevisto. Riprova più tardi o contatta l'assistenza."));
    }
  }

  @override
  Future<Either<Failure, UserEntity>> checkAuthStatus() async {
    try {
      final token = await localDataSource.getToken();

      if (token == null) {
        _currentUser = null;
        _authStateController.add(null);
        return const Left(CacheFailure('No token found'));
      }

      if (token.isExpired) {
        // Try refresh if we have a refresh token
        if (token.refreshToken != null) {
          try {
            final newToken =
                await remoteDataSource.refreshToken(token.refreshToken!);
            await localDataSource.saveToken(newToken);
            // Continue to fetch user
          } on NetworkException catch (e) {
            if (config.enableOfflineAccess) {
              _logger.warning(
                  'Network error during refresh, falling back to offline mode: ${e.message}');
              // Proceed to local user check below
            } else {
              rethrow;
            }
          } on ServerException catch (e) {
            // Invalid refresh token -> Logout
            _logger.warning(
                'Server error during refresh, logging out: ${e.message}');
            await logout(localOnly: true);
            return const Left(ServerFailure('Session expired'));
          } catch (e) {
            // Other error -> Logout
            _logger.warning('Unexpected error during refresh, logging out: $e');
            await logout(localOnly: true);
            return const Left(ServerFailure('Session expired'));
          }
        } else {
          await logout(localOnly: true);
          return const Left(ServerFailure('Session expired'));
        }
      }

      // Token is valid (or refreshed)
      // If offline access is enabled, try local user first
      if (config.enableOfflineAccess) {
        final localUser = await localDataSource.getUser();
        if (localUser != null) {
          _currentUser = localUser;
          _authStateController.add(localUser);
          // Background sync could happen here
          return Right(localUser);
        }
      }

      // Fetch from API
      final user = await remoteDataSource.getCurrentUser();
      await localDataSource.saveUser(user);
      _currentUser = user;
      _authStateController.add(user);
      return Right(user);
    } catch (e) {
      // If offline and we have a user, return it even if API failed
      if (config.enableOfflineAccess) {
        final localUser = await localDataSource.getUser();
        if (localUser != null) {
          _currentUser = localUser;
          _authStateController.add(localUser);
          return Right(localUser);
        }
      }

      _currentUser = null;
      _authStateController.add(null);
      if (kDebugMode) {
        return Left(CacheFailure(e.toString()));
      }
      return const Left(CacheFailure(
          "Si è verificato un errore durante la verifica della sessione."));
    }
  }

  @override
  Future<Either<Failure, TokenEntity>> refreshToken() async {
    try {
      final currentToken = await localDataSource.getToken();
      if (currentToken?.refreshToken == null) {
        return const Left(CacheFailure('No refresh token available'));
      }

      debugPrint(
          '🔑 REFRESH: Using refresh_token: ${currentToken!.refreshToken!.substring(0, 20)}...');
      final newToken =
          await remoteDataSource.refreshToken(currentToken.refreshToken!);
      debugPrint('🔑 REFRESH: Got new tokens:');
      debugPrint('  access_token: ${newToken.accessToken.substring(0, 20)}...');
      debugPrint(
          '  refresh_token: ${newToken.refreshToken?.substring(0, 20) ?? "NULL"}...');
      await localDataSource.saveToken(newToken);
      return Right(newToken);
    } on ServerException catch (e) {
      return Left(ServerFailure(e.message));
    } catch (e, s) {
      if (kDebugMode) {
        return Left(ServerFailure("$e\n$s"));
      }
      return const Left(ServerFailure(
          "Si è verificato un errore imprevisto. Riprova più tardi o contatta l'assistenza."));
    }
  }

  @override
  Future<Either<Failure, UserModel>> verify2FA(
      String code, String token) async {
    try {
      final result =
          await remoteDataSource.verify2FA(code, 'mobile_app', token);

      // Response structure: { message: "...", data: { user: {}, token: "...", permissions: [] } }
      final data = result['data'] as Map<String, dynamic>? ?? result;

      debugPrint('Verify2FA Response Data: $data');

      // Parse Token (handle string or object)
      String accessToken = '';
      if (data['access_token'] is String) {
        accessToken = data['access_token'];
      } else if (data['token'] is String) {
        accessToken = data['token'];
      } else if (data['token'] is Map) {
        accessToken = data['token']['access_token'] ?? '';
      }

      // Fallback: use the restricted token if no new token is returned (defensive)
      if (accessToken.isEmpty) {
        accessToken = token;
      }

      final tokenModel = TokenModel(
        accessToken: accessToken,
        refreshToken: data['refresh_token'],
        expiry: data['expires_in'] != null
            ? DateTime.now().add(Duration(seconds: data['expires_in']))
            : null,
      );

      await localDataSource.saveToken(tokenModel);

      // Parse User and inject permissions if present in root data
      UserModel user;
      if (data.containsKey('user')) {
        final userMap = Map<String, dynamic>.from(data['user']);
        if (data.containsKey('permissions')) {
          userMap['permissions'] = data['permissions'];
        }
        user = UserModel.fromJson(userMap);
      } else {
        user = await remoteDataSource.getCurrentUser();
      }

      await localDataSource.saveUser(user);
      _currentUser = user;
      _authStateController.add(user);

      return Right(user);
    } on ServerException catch (e) {
      return Left(ServerFailure(e.message));
    } catch (e, s) {
      if (kDebugMode) {
        return Left(ServerFailure("$e\n$s"));
      }
      return const Left(ServerFailure(
          "Si è verificato un errore imprevisto. Riprova più tardi o contatta l'assistenza."));
    }
  }

  @override
  Future<Either<Failure, void>> resend2FA(String token) async {
    try {
      await remoteDataSource.resend2FA(token);
      return const Right(null);
    } on ServerException catch (e) {
      return Left(ServerFailure(e.message));
    } catch (e, s) {
      if (kDebugMode) {
        return Left(ServerFailure("$e\n$s"));
      }
      return const Left(ServerFailure(
          "Si è verificato un errore imprevisto. Riprova più tardi o contatta l'assistenza."));
    }
  }

  @override
  Future<Either<Failure, String>> forgotPassword(String email) async {
    try {
      final token = await remoteDataSource.forgotPassword(email);
      return Right(token);
    } on ServerException catch (e) {
      return Left(ServerFailure(e.message));
    } catch (e, s) {
      if (kDebugMode) {
        return Left(ServerFailure("$e\n$s"));
      }
      return const Left(ServerFailure(
          "Si è verificato un errore imprevisto. Riprova più tardi o contatta l'assistenza."));
    }
  }

  @override
  Future<Either<Failure, String>> verifyResetCode(
      String code, String token) async {
    try {
      final newToken = await remoteDataSource.verifyResetCode(code, token);
      return Right(newToken);
    } on ServerException catch (e) {
      return Left(ServerFailure(e.message));
    } catch (e, s) {
      if (kDebugMode) {
        return Left(ServerFailure("$e\n$s"));
      }
      return const Left(ServerFailure(
          "Si è verificato un errore imprevisto. Riprova più tardi o contatta l'assistenza."));
    }
  }

  @override
  Future<Either<Failure, void>> resetPassword(
      String token, String password) async {
    try {
      await remoteDataSource.resetPassword(token, password);
      return const Right(null);
    } on ServerException catch (e) {
      return Left(ServerFailure(e.message));
    } catch (e, s) {
      if (kDebugMode) {
        return Left(ServerFailure("$e\n$s"));
      }
      return const Left(ServerFailure(
          "Si è verificato un errore imprevisto. Riprova più tardi o contatta l'assistenza."));
    }
  }

  @override
  Future<Either<Failure, String?>> getLastEmail() async {
    try {
      final email = await localDataSource.getLastEmail();
      return Right(email);
    } catch (e) {
      return Left(CacheFailure(e.toString()));
    }
  }

  @override
  Future<Either<Failure, void>> saveLastEmail(String email) async {
    try {
      await localDataSource.saveLastEmail(email);
      return const Right(null);
    } catch (e) {
      return Left(CacheFailure(e.toString()));
    }
  }
}

