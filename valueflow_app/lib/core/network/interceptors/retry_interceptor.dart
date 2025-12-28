import 'dart:math';

import 'package:dio/dio.dart';
import 'package:flutter/foundation.dart';

/// Interceptor that retries failed requests with exponential backoff.
///
/// It retries only on:
/// - 5xx Server Errors
/// - Network Errors (connection timeout, etc.)
///
/// It respects the [maxAttempts] and [baseDelay] configuration.
class RetryInterceptor extends Interceptor {
  final Dio dio;
  final int maxAttempts;
  final Duration baseDelay;

  RetryInterceptor({
    required this.dio,
    this.maxAttempts = 3,
    this.baseDelay = const Duration(milliseconds: 500),
  });

  @override
  Future<void> onError(
      DioException err, ErrorInterceptorHandler handler) async {
    // Check if we should retry
    if (_shouldRetry(err)) {
      final attempt = (err.requestOptions.extra['retry_attempt'] as int?) ?? 0;

      if (attempt < maxAttempts) {
        final nextAttempt = attempt + 1;
        final delay = _calculateDelay(nextAttempt);

        debugPrint(
            '🔄 [Retry] Attempt $nextAttempt/$maxAttempts for ${err.requestOptions.path} in ${delay.inMilliseconds}ms');

        await Future.delayed(delay);

        try {
          // Update request options with attempt count
          final options = err.requestOptions;
          options.extra['retry_attempt'] = nextAttempt;

          // Retry the request
          final response = await dio.fetch(options);
          return handler.resolve(response);
        } catch (e) {
          // If retry fails, continue error handling or retry again if loop passes
          if (e is DioException) {
            // Let the recursive call or next step handle it,
            // but here we are basically just calling fetch again which might trigger interceptors again?
            // No, dio.fetch will trigger interceptors.
            // So if it fails again, it will come back here.
            // We return to avoid double handling if dio.fetch throws.
            return super.onError(e, handler);
          }
        }
      }
    }

    super.onError(err, handler);
  }

  bool _shouldRetry(DioException err) {
    // Retry on 5xx
    if (err.response != null) {
      final statusCode = err.response?.statusCode;
      // CRITICAL: Do NOT retry on 4xx (Client Errors), especially 422 (Business Logic)
      if (statusCode != null && statusCode >= 400 && statusCode < 500) {
        return false;
      }
      if (statusCode != null && statusCode >= 500 && statusCode < 600) {
        return true;
      }
    }

    // Retry on Network Errors
    if (err.type == DioExceptionType.connectionTimeout ||
        err.type == DioExceptionType.sendTimeout ||
        err.type == DioExceptionType.receiveTimeout ||
        err.type == DioExceptionType.connectionError ||
        err.type == DioExceptionType.unknown) {
      // Often DNS/Network issues show as unknown
      return true;
    }

    return false;
  }

  Duration _calculateDelay(int attempt) {
    // Exponential backoff: base * 2^(attempt-1)
    // plus some jitter could be added here
    final backoff = baseDelay.inMilliseconds * pow(2, attempt - 1);
    return Duration(milliseconds: backoff.toInt());
  }
}
