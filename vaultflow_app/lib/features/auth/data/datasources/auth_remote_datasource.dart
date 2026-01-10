import 'package:dio/dio.dart';

import 'package:vaultflow_app/core/error/exception.dart';
import 'package:vaultflow_app/features/auth/data/constants/auth_endpoints.dart';
import 'package:vaultflow_app/features/auth/data/models/token_model.dart';
import 'package:vaultflow_app/features/auth/data/models/user_model.dart';

import 'package:vaultflow_app/core/logging/domain/usecases/log_message_usecase.dart';
import 'package:vaultflow_app/core/logging/domain/extensions/logger_extensions.dart';

abstract class AuthRemoteDataSource {
  Future<Map<String, dynamic>> login(
      String email, String password, String deviceName, String deviceId);
  Future<Map<String, dynamic>> loginDesktop(String qrCode);
  Future<void> authorizeDesktopLogin(String qrCode);
  Future<void> logout({String? deviceId});
  Future<UserModel> getCurrentUser({bool forceRefresh = false});
  Future<TokenModel> refreshToken(String refreshToken);

  // 2FA & Password Recovery
  Future<Map<String, dynamic>> verify2FA(
      String code, String deviceName, String token);
  Future<void> resend2FA(String token);
  Future<String> forgotPassword(String email);
  Future<String> verifyResetCode(String code, String token);
  Future<void> resetPassword(String token, String password);
}

class AuthRemoteDataSourceImpl implements AuthRemoteDataSource {
  final Dio dio;
  final LogMessageUseCase _logger;

  AuthRemoteDataSourceImpl({
    required this.dio,
    required LogMessageUseCase logger,
  }) : _logger = logger;

  @override
  Future<Map<String, dynamic>> login(
      String email, String password, String deviceName, String deviceId) async {
    try {
      final response = await dio.post(
        AuthEndpoints.login,
        data: {
          'email': email,
          'password': password,
          'device_name': deviceName,
          'device_id': deviceId,
        },
      );

      if (response.statusCode == 200 || response.statusCode == 202) {
        // Return response data with status code for processing
        return {
          ...response.data,
          'status_code': response.statusCode,
        };
      } else {
        throw ServerException('Login failed: ${response.statusCode}');
      }
    } on DioException catch (e) {
      if (e.type == DioExceptionType.connectionTimeout ||
          e.type == DioExceptionType.sendTimeout ||
          e.type == DioExceptionType.receiveTimeout ||
          e.type == DioExceptionType.connectionError) {
        throw NetworkException(e.message ?? 'Network Error');
      }
      _logger.error(
        'Login DioException: ${e.response?.statusCode} - ${e.message}',
        tag: 'AuthRemoteDataSource',
        error: e,
        loggerName: 'Auth',
      );
      final message =
          e.response?.data['message'] ?? e.message ?? 'Dio error during login';
      throw ServerException(message);
    }
  }

  @override
  Future<Map<String, dynamic>> loginDesktop(String qrCode) async {
    try {
      // Mock implementation until backend is ready
      // We'll simulate a delay and then return a success or failure
      // based on the QR code content.
      await Future.delayed(const Duration(seconds: 2));

      // For now, if QR code contains "valid", we simulate success.
      // Otherwise we throw an error or simulate failure.
      // In production this will be:
      // final response = await dio.post(AuthEndpoints.loginDesktop, data: {'qr_code': qrCode});

      if (qrCode.contains('valid') || qrCode.contains('vaultflow')) {
        return {
          'status_code': 200,
          'token': {
            'access_token':
                'mock_access_token_${DateTime.now().millisecondsSinceEpoch}',
            'refresh_token': 'mock_refresh_token',
            'expires_in': 3600,
          },
          'user': {
            'id': 1,
            'name': 'Desktop User',
            'email': 'desktop@example.com',
          }
        };
      } else {
        throw ServerException('Invalid QR Code');
      }
    } on DioException catch (e) {
      if (e.type == DioExceptionType.connectionTimeout ||
          e.type == DioExceptionType.sendTimeout ||
          e.type == DioExceptionType.receiveTimeout ||
          e.type == DioExceptionType.connectionError) {
        throw NetworkException(e.message ?? 'Network Error');
      }
      final message = e.response?.data['message'] ??
          e.message ??
          'Dio error during desktop login';
      throw ServerException(message);
    }
  }

  @override
  Future<void> authorizeDesktopLogin(String qrCode) async {
    try {
      // Mock implementation until backend is ready
      await Future.delayed(const Duration(seconds: 2));

      // In production:
      // await dio.post(AuthEndpoints.authorizeDesktop, data: {'qr_code': qrCode});

      if (!qrCode.contains('valid') && !qrCode.contains('vaultflow')) {
        throw ServerException('Invalid QR Code');
      }
    } on DioException catch (e) {
      if (e.type == DioExceptionType.connectionTimeout ||
          e.type == DioExceptionType.sendTimeout ||
          e.type == DioExceptionType.receiveTimeout ||
          e.type == DioExceptionType.connectionError) {
        throw NetworkException(e.message ?? 'Network Error');
      }
      final message = e.response?.data['message'] ??
          e.message ??
          'Dio error during desktop authorization';
      throw ServerException(message);
    }
  }

  @override
  Future<void> logout({String? deviceId}) async {
    try {
      await dio.post(
        AuthEndpoints.logout,
        data: deviceId != null ? {'device_id': deviceId} : null,
      );
    } on DioException catch (e) {
      // Ignore logout errors, just clear local session
      _logger.warning(
        'Logout error: ${e.message}',
        tag: 'AuthRemoteDataSource',
        error: e,
        loggerName: 'Auth',
      );
    }
  }

  @override
  Future<UserModel> getCurrentUser({bool forceRefresh = false}) async {
    try {
      final response = await dio.get(
        AuthEndpoints.me,
        options: Options(extra: {
          'force_refresh': forceRefresh,
        }),
      );

      if (response.statusCode == 200) {
        final data = response.data;
        // Handle different API response structures if needed
        final userSource = data['data']?['user'] ?? data['user'] ?? data;
        final Map<String, dynamic> userData =
            Map<String, dynamic>.from(userSource);

        // Extract permissions from sibling node if available
        final permissions = data['data']?['permissions'] ?? data['permissions'];
        if (permissions != null) {
          userData['permissions'] = permissions;
        }

        return UserModel.fromJson(userData);
      } else {
        throw ServerException(
            'Get current user failed: ${response.statusCode}');
      }
    } on DioException catch (e) {
      if (e.type == DioExceptionType.connectionTimeout ||
          e.type == DioExceptionType.sendTimeout ||
          e.type == DioExceptionType.receiveTimeout ||
          e.type == DioExceptionType.connectionError) {
        throw NetworkException(e.message ?? 'Network Error');
      }
      throw ServerException(e.response?.data['message'] ??
          e.message ??
          'Dio error during get current user');
    }
  }

  @override
  Future<TokenModel> refreshToken(String refreshToken) async {
    try {
      // Note: Backend expects refresh token in Authorization header, not in body
      final response = await dio.post(
        AuthEndpoints.refresh,
        options: Options(
          headers: {
            'Authorization': 'Bearer $refreshToken',
          },
        ),
      );

      if (response.statusCode == 200) {
        return TokenModel.fromJson(response.data);
      } else {
        throw ServerException('Refresh token failed: ${response.statusCode}');
      }
    } on DioException catch (e) {
      if (e.type == DioExceptionType.connectionTimeout ||
          e.type == DioExceptionType.sendTimeout ||
          e.type == DioExceptionType.receiveTimeout ||
          e.type == DioExceptionType.connectionError) {
        throw NetworkException(e.message ?? 'Network Error');
      }
      throw ServerException(e.response?.data['message'] ??
          e.message ??
          'Dio error during refresh token');
    }
  }

  @override
  Future<Map<String, dynamic>> verify2FA(
      String code, String deviceName, String token) async {
    try {
      final response = await dio.post(
        AuthEndpoints.verify2fa,
        data: {
          'code': code,
          'device_name': deviceName,
        },
        options: Options(
          headers: {
            'Authorization': 'Bearer $token',
          },
        ),
      );

      if (response.statusCode == 200) {
        return response.data;
      } else {
        throw ServerException(
            '2FA verification failed: ${response.statusCode}');
      }
    } on DioException catch (e) {
      if (e.type == DioExceptionType.connectionTimeout ||
          e.type == DioExceptionType.sendTimeout ||
          e.type == DioExceptionType.receiveTimeout ||
          e.type == DioExceptionType.connectionError) {
        throw NetworkException(e.message ?? 'Network Error');
      }
      throw ServerException(e.response?.data['message'] ??
          e.message ??
          'Dio error during 2FA verification');
    }
  }

  @override
  Future<void> resend2FA(String token) async {
    try {
      final response = await dio.post(
        AuthEndpoints.resend2fa,
        options: Options(
          headers: {
            'Authorization': 'Bearer $token',
          },
        ),
      );

      if (response.statusCode != 200) {
        throw ServerException(
          response.data['message'] ?? 'Failed to resend 2FA code',
        );
      }
    } on DioException catch (e) {
      if (e.type == DioExceptionType.connectionTimeout ||
          e.type == DioExceptionType.sendTimeout ||
          e.type == DioExceptionType.receiveTimeout ||
          e.type == DioExceptionType.connectionError) {
        throw NetworkException(e.message ?? 'Network Error');
      }
      throw ServerException(
        e.response?.data['message'] ?? 'Failed to resend 2FA code',
      );
    } catch (e) {
      throw ServerException(e.toString());
    }
  }

  @override
  Future<String> forgotPassword(String email) async {
    try {
      final response = await dio.post(
        AuthEndpoints.forgotPassword,
        data: {'email': email},
      );

      if (response.statusCode != 200) {
        throw ServerException(
            'Failed to send reset code: ${response.statusCode}');
      }

      final data = response.data['data'];
      return data['token'];
    } on DioException catch (e) {
      if (e.type == DioExceptionType.connectionTimeout ||
          e.type == DioExceptionType.sendTimeout ||
          e.type == DioExceptionType.receiveTimeout ||
          e.type == DioExceptionType.connectionError) {
        throw NetworkException(e.message ?? 'Network Error');
      }
      throw ServerException(e.response?.data['message'] ??
          e.message ??
          'Dio error during forgot password');
    }
  }

  @override
  Future<String> verifyResetCode(String code, String token) async {
    try {
      final response = await dio.post(
        AuthEndpoints.verifyResetCode,
        data: {
          'code': code,
        },
        options: Options(
          headers: {
            'Authorization': 'Bearer $token',
          },
        ),
      );

      if (response.statusCode != 200) {
        throw ServerException('Verification failed: ${response.statusCode}');
      }

      final data = response.data['data'];
      return data['token'];
    } on DioException catch (e) {
      if (e.type == DioExceptionType.connectionTimeout ||
          e.type == DioExceptionType.sendTimeout ||
          e.type == DioExceptionType.receiveTimeout ||
          e.type == DioExceptionType.connectionError) {
        throw NetworkException(e.message ?? 'Network Error');
      }
      throw ServerException(e.response?.data['message'] ??
          e.message ??
          'Dio error during verification');
    }
  }

  @override
  Future<void> resetPassword(String token, String password) async {
    try {
      final response = await dio.post(
        AuthEndpoints.resetPassword,
        data: {
          'password': password,
          'password_confirmation': password,
        },
        options: Options(
          headers: {
            'Authorization': 'Bearer $token',
          },
        ),
      );

      if (response.statusCode != 200) {
        throw ServerException('Password reset failed: ${response.statusCode}');
      }
    } on DioException catch (e) {
      if (e.type == DioExceptionType.connectionTimeout ||
          e.type == DioExceptionType.sendTimeout ||
          e.type == DioExceptionType.receiveTimeout ||
          e.type == DioExceptionType.connectionError) {
        throw NetworkException(e.message ?? 'Network Error');
      }
      throw ServerException(e.response?.data['message'] ??
          e.message ??
          'Dio error during password reset');
    }
  }
}
