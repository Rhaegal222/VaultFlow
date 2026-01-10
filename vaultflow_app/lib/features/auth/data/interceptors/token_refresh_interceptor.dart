import 'dart:async';
import 'package:dio/dio.dart';
import 'package:flutter/foundation.dart';
import 'package:get_it/get_it.dart';
import 'package:vaultflow_app/features/auth/data/datasources/auth_local_datasource.dart';
import 'package:vaultflow_app/features/auth/data/models/token_model.dart';
import 'package:vaultflow_app/features/auth/data/constants/auth_endpoints.dart';

import 'package:vaultflow_app/core/logging/domain/usecases/log_message_usecase.dart';
import 'package:vaultflow_app/core/logging/domain/extensions/logger_extensions.dart';

import 'package:vaultflow_app/features/time/data/interceptors/mock_time_interceptor.dart';

class TokenRefreshInterceptor extends Interceptor {
  final AuthLocalDataSource localDataSource;
  final String baseUrl; // To create a separate Dio for refresh
  final VoidCallback? onSessionExpired;
  final LogMessageUseCase _logger;
  final MockTimeInterceptor _mockTimeInterceptor;

  TokenRefreshInterceptor({
    required this.localDataSource,
    required this.baseUrl,
    required LogMessageUseCase logger,
    required MockTimeInterceptor mockTimeInterceptor,
    this.onSessionExpired,
  })  : _logger = logger,
        _mockTimeInterceptor = mockTimeInterceptor;

  bool _isRefreshing = false;
  Completer<void>? _refreshCompleter;

  @override
  Future<void> onError(
      DioException err, ErrorInterceptorHandler handler) async {
    if (err.response?.statusCode == 401) {
      _logger.debug(
        'TokenRefreshInterceptor 401 on path: ${err.requestOptions.path}',
        tag: 'TokenRefreshInterceptor',
        loggerName: 'Auth',
      );
    }
    if (err.response?.statusCode == 401 &&
        !err.requestOptions.path.contains('logout') &&
        !err.requestOptions.path.contains('login') &&
        !err.requestOptions.uri.toString().contains('logout')) {
      // If already refreshing, wait for it to complete
      if (_isRefreshing) {
        try {
          await _refreshCompleter?.future;
          // Retry the request with new token
          final response = await _retry(err.requestOptions);
          handler.resolve(response);
        } catch (e) {
          handler.next(err); // If refresh failed, propagate original error
        }
        return;
      }

      _isRefreshing = true;
      _refreshCompleter = Completer<void>();
      // Prevent unhandled error if nobody awaits this future
      _refreshCompleter?.future.catchError((_) {});

      try {
        final token = await localDataSource.getToken();
        if (token?.refreshToken == null) {
          _isRefreshing = false;
          _refreshCompleter?.completeError('No refresh token');
          _handleSessionExpiry();
          handler.next(err);
          return;
        }

        _logger.debug(
          'Attempting refresh with token: ${token!.refreshToken}',
          tag: 'TokenRefreshInterceptor',
          loggerName: 'Auth',
        );
        // Normalize base URL to ensure it points to /api/mobile/
        String normalizedBase = baseUrl.replaceAll(RegExp(r'/+$'), '');
        if (!normalizedBase.endsWith('/api/mobile')) {
          if (normalizedBase.endsWith('/api')) {
            normalizedBase = '$normalizedBase/mobile';
          } else if (!normalizedBase.endsWith('/mobile')) {
            normalizedBase = '$normalizedBase/api/mobile';
          }
        }
        if (!normalizedBase.endsWith('/')) {
          normalizedBase = '$normalizedBase/';
        }

        _logger.debug(
          'Refreshing with normalized base URL: $normalizedBase',
          tag: 'TokenRefreshInterceptor',
          loggerName: 'Auth',
        );
        final refreshDio = Dio(BaseOptions(baseUrl: normalizedBase));

        // Add shared interceptors
        refreshDio.interceptors.add(_mockTimeInterceptor);

        _logger.debug(
          '🔄 REFRESH REQUEST:\n  URL: $normalizedBase${AuthEndpoints.refresh}\n  Refresh Token: ${token.refreshToken}',
          tag: 'TokenRefreshInterceptor',
          loggerName: 'Auth',
        );

        final response = await refreshDio.post(
          AuthEndpoints.refresh,
          options: Options(
            headers: {
              'Authorization': 'Bearer ${token.refreshToken}',
            },
          ),
        );
        _logger.debug(
          'Refresh response status: ${response.statusCode}',
          tag: 'TokenRefreshInterceptor',
          loggerName: 'Auth',
        );

        if (response.statusCode == 200) {
          final data = response.data['data'] ?? response.data;
          final newToken = TokenModel.fromJson(data);
          await localDataSource.saveToken(newToken);

          _isRefreshing = false;
          _refreshCompleter?.complete();

          // Retry the original request
          final retryResponse = await _retry(err.requestOptions);
          handler.resolve(retryResponse);
        } else {
          throw DioException(
              requestOptions: err.requestOptions, error: 'Refresh failed');
        }
      } catch (e) {
        _logger.error(
          'Refresh failed with error: $e',
          tag: 'TokenRefreshInterceptor',
          error: e,
          loggerName: 'Auth',
        );
        _isRefreshing = false;
        _refreshCompleter?.completeError(e);
        // Clear session on fatal refresh error
        await localDataSource.deleteToken();
        await localDataSource.deleteUser();
        _handleSessionExpiry();
        handler.next(err);
      }
    } else {
      handler.next(err);
    }
  }

  void _handleSessionExpiry() {
    if (onSessionExpired != null) {
      onSessionExpired!();
    }
  }

  Future<Response<dynamic>> _retry(RequestOptions requestOptions) async {
    final token = await localDataSource.getToken();
    final options = Options(
      method: requestOptions.method,
      headers: {
        ...requestOptions.headers,
        'Authorization': 'Bearer ${token?.accessToken}',
      },
    );

    // Use GetIt to get the main Dio instance lazily
    final dio = GetIt.instance<Dio>();

    return dio.request<dynamic>(
      requestOptions.path,
      data: requestOptions.data,
      queryParameters: requestOptions.queryParameters,
      options: options,
    );
  }
}

